<?php

namespace App\Http\Controllers;

use App\Models\Curhat;
use App\Models\CurhatMessage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class CurhatController extends Controller
{
    public static function callN8nWebhook(array $payload): ?string
    {
        $urls = array_unique(array_filter([
            'http://127.0.0.1:5678/webhook-test/temansebaya-curhat',
            'http://localhost:5678/webhook-test/temansebaya-curhat',
            env('N8N_WEBHOOK_URL'),
            'http://127.0.0.1:5678/webhook/temansebaya-curhat',
            'http://localhost:5678/webhook/temansebaya-curhat',
        ]));

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(35)->post($url, $payload);
                if ($response->successful()) {
                    $json = $response->json();
                    if (!empty($json['hermes_reply'])) {
                        return $json['hermes_reply'];
                    }
                    if (!empty($json['reply'])) {
                        return $json['reply'];
                    }
                }
            } catch (\Exception $e) {
                // Coba URL webhook berikutnya
            }
        }

        return null;
    }

    public static function ensureSqliteSchema(): void
    {
        if (Schema::hasTable('curhats') && !Schema::hasColumn('curhats', 'user_id')) {
            Schema::table('curhats', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable();
            });
        }

        if (!Schema::hasTable('curhat_messages')) {
            Schema::create('curhat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('curhat_id')->constrained('curhats')->cascadeOnDelete();
                $table->string('sender_role');
                $table->string('sender_name');
                $table->text('message');
                $table->timestamps();
            });
        }
    }

    public static function getFormattedTicketsForUser($userId): array
    {
        self::ensureSqliteSchema();

        if (!$userId) {
            return [];
        }

        $rows = Curhat::with('messages')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return $rows->map(function (Curhat $c) {
            return [
                'id'         => $c->id,
                'nama'       => $c->nama_tampil,
                'isAnonim'   => (bool) $c->is_anonim,
                'kategori'   => $c->kategori,
                'mood'       => $c->mood,
                'konselor'   => $c->konselor_pilihan,
                'judul'      => $c->judul,
                'isi'        => $c->isi_curhat,
                'harapan'    => $c->harapan_tanggapan,
                'waktu'      => $c->created_at ? $c->created_at->format('d M Y, H:i') . ' WIB' : 'Baru saja',
                'createdAt'  => $c->created_at ? $c->created_at->toIso8601String() : now()->toIso8601String(),
                'status'     => $c->status,
                'aiResponse' => $c->balasan_ai_hermes ?: "Halo {$c->nama_tampil}, terima kasih sudah mempercayakan ceritamu terkait {$c->kategori}. Kami mencatat saat ini kamu sedang merasa {$c->mood}. Tarik napas pelan-pelan ya, ceritamu sudah diterima konselor sebaya.",
                'messages'   => $c->messages->map(function ($m) {
                    return [
                        'id'     => $m->id,
                        'sender' => $m->sender_name,
                        'role'   => $m->sender_role,
                        'time'   => $m->created_at ? $m->created_at->format('H:i') . ' WIB' : 'Baru saja',
                        'text'   => $m->message,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }

    public function index()
    {
        self::ensureSqliteSchema();
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Exception $e) {}

        $user = Auth::user();
        $initialUser = null;
        $initialTickets = [];

        if ($user) {
            $initialUser = [
                'id'           => $user->id,
                'name'         => explode(' ', trim($user->name))[0],
                'fullName'     => $user->name,
                'email'        => $user->email,
                'prodi'        => $user->prodi ?? 'Mahasiswa',
                'gender'       => $user->gender ?? 'Perempuan',
                'energy_level' => (int) ($user->energy_level ?? 0),
                'isLoggedIn'   => true,
            ];
            $initialTickets = self::getFormattedTicketsForUser($user->id);
        }

        return view('curhat.index', compact('initialUser', 'initialTickets'));
    }

    public function store(Request $request)
    {
        self::ensureSqliteSchema();

        $validated = $request->validate([
            'nama_tampil'       => 'required|string|max:100',
            'is_anonim'         => 'required|boolean',
            'kontak_notifikasi' => 'nullable|string|max:120',
            'kategori'          => 'required|string|max:100',
            'mood'              => 'required|string|max:50',
            'konselor_pilihan'  => 'required|string|max:100',
            'judul'             => 'required|string|max:200',
            'isi_curhat'        => 'required|string',
            'harapan_tanggapan' => 'required|string|max:150',
        ]);

        $aiReply = "Halo " . $validated['nama_tampil'] . ", terima kasih sudah mempercayakan ceritamu terkait " . $validated['kategori'] . ". Kami mencatat saat ini kamu sedang merasa " . $validated['mood'] . ". Tarik napas pelan-pelan ya—ceritamu sudah masuk ke antrean " . $validated['konselor_pilihan'] . " dengan harapan: " . $validated['harapan_tanggapan'] . ".";

        $curhat = Curhat::create([
            'user_id'           => Auth::id(),
            'nama_tampil'       => $validated['nama_tampil'],
            'is_anonim'         => $validated['is_anonim'],
            'kontak_notifikasi' => $validated['kontak_notifikasi'] ?? null,
            'kategori'          => $validated['kategori'],
            'mood'              => $validated['mood'],
            'konselor_pilihan'  => $validated['konselor_pilihan'],
            'judul'             => $validated['judul'],
            'isi_curhat'        => $validated['isi_curhat'],
            'harapan_tanggapan' => $validated['harapan_tanggapan'],
            'status'            => 'Menunggu Konselor',
            'balasan_ai_hermes' => $aiReply,
        ]);

        // Jembatan Otomatis ke n8n (Mendukung Mode Live Canvas Test & Mode Published)
        $n8nReply = self::callN8nWebhook([
            'curhat_id' => $curhat->id,
            'nama'      => $curhat->nama_tampil,
            'kategori'  => $curhat->kategori,
            'mood'      => $curhat->mood,
            'konselor'  => $curhat->konselor_pilihan,
            'judul'     => $curhat->judul,
            'isi'       => $curhat->isi_curhat,
            'harapan'   => $curhat->harapan_tanggapan,
        ]);
        if ($n8nReply) {
            $curhat->update([
                'balasan_ai_hermes' => $n8nReply
            ]);
        }

        if ($request->wantsJson()) {
            $tickets = self::getFormattedTicketsForUser(Auth::id());
            return response()->json([
                'status'    => 'ok',
                'newTicket' => collect($tickets)->firstWhere('id', $curhat->id),
                'tickets'   => $tickets,
            ]);
        }

        return redirect()->route('curhat.index')
            ->with('success', 'Curhatanmu berhasil disimpan ke database SQLite!');
    }

    public function sendMessage(Request $request, Curhat $curhat)
    {
        self::ensureSqliteSchema();

        $data = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $studentMsg = CurhatMessage::create([
            'curhat_id'   => $curhat->id,
            'sender_role' => 'student',
            'sender_name' => $curhat->nama_tampil . ' (Kamu)',
            'message'     => $data['message'],
        ]);

        $lower = strtolower($data['message']);
        $replyText = "Aku mendengarkan ceritamu, {$curhat->nama_tampil}. Tidak apa-apa kalau kamu merasa seperti itu sekarang. Kalau kita urai pelan-pelan, hal apa yang paling ingin kamu selesaikan lebih dulu hari ini?";

        if (str_contains($lower, 'tugas') || str_contains($lower, 'skripsi') || str_contains($lower, 'kuliah')) {
            $replyText = "Soal beban kuliah dan tugas memang sering membuat pikiran penuh. Coba kita pecah jadi bagian kecil dulu: tugas mana yang tenggat waktunya paling dekat minggu ini? Kita fokus satu itu dulu selama 20 menit.";
        } elseif (str_contains($lower, 'cemas') || str_contains($lower, 'takut') || str_contains($lower, 'pikiran')) {
            $replyText = "Saat rasa cemas muncul, pikiran kita sering melompat terlalu jauh ke depan. Coba tarik napas 4 detik, tahan sebentar, lalu hembuskan perlahan. Kamu aman di sini, dan kita bisa bahas kekhawatiranmu satu per satu.";
        } elseif (str_contains($lower, 'capek') || str_contains($lower, 'lelah') || str_contains($lower, 'tidur')) {
            $replyText = "Tubuh dan pikiranmu sudah bekerja keras belakangan ini. Istirahat sejenak bukan berarti kamu malas, melainkan agar energimu pulih kembali. Malam ini coba kurangi layar gawai 30 menit sebelum tidur ya.";
        }

        $historyLines = [];
        foreach ($curhat->messages()->orderBy('id', 'asc')->get() as $m) {
            $roleLabel = $m->sender === 'user' ? $curhat->nama_tampil : 'Hermes AI';
            $historyLines[] = "{$roleLabel}: {$m->message}";
        }
        $fullContextMessage = "Cerita Awal Mahasiswa (Judul: {$curhat->judul}): \"{$curhat->isi_curhat}\"\n"
            . "Tanggapan Awal Hermes AI: \"{$curhat->balasan_ai_hermes}\"\n"
            . "Riwayat Diskusi Lanjutan:\n" . implode("\n", $historyLines) . "\n\n"
            . "Pesan Terbaru dari {$curhat->nama_tampil}: \"{$data['message']}\"";

        $n8nChatReply = self::callN8nWebhook([
            'session_id' => $curhat->id,
            'nama'       => $curhat->nama_tampil,
            'kategori'   => $curhat->kategori,
            'mood'       => $curhat->mood,
            'konselor'   => $curhat->konselor_pilihan,
            'message'    => $fullContextMessage,
            'raw_message'=> $data['message'],
        ]);
        if ($n8nChatReply) {
            $replyText = $n8nChatReply;
        }

        $aiMsg = CurhatMessage::create([
            'curhat_id'   => $curhat->id,
            'sender_role' => 'counselor',
            'sender_name' => 'Hermes AI • Pendamping ' . $curhat->konselor_pilihan,
            'message'     => $replyText,
        ]);

        $curhat->update(['status' => 'Dibalas Konselor']);

        return response()->json([
            'status'  => 'ok',
            'tickets' => self::getFormattedTicketsForUser(Auth::id() ?: $curhat->user_id),
        ]);
    }

    public function destroy(Request $request, Curhat $curhat)
    {
        self::ensureSqliteSchema();
        $userId = Auth::id() ?: $curhat->user_id;
        $curhat->delete();

        return response()->json([
            'status'  => 'ok',
            'tickets' => self::getFormattedTicketsForUser($userId),
        ]);
    }
}