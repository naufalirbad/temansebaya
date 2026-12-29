<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    private function ensureUserColumns(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'prodi')) {
                    $table->string('prodi')->nullable();
                }
                if (!Schema::hasColumn('users', 'gender')) {
                    $table->string('gender')->default('Perempuan');
                }
                if (!Schema::hasColumn('users', 'energy_level')) {
                    $table->integer('energy_level')->default(0);
                }
            });
        }
    }

    public function register(Request $request)
    {
        $this->ensureUserColumns();

        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email',
            'password' => 'required|string|min:4',
            'prodi'    => 'nullable|string|max:100',
            'gender'   => 'nullable|string|max:30',
        ]);

        // Jika email sudah terdaftar di SQLite, langsung update/login agar mudah saat demo
        $existing = User::where('email', $data['email'])->first();
        if ($existing) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Email ini sudah terdaftar. Silakan gunakan menu Masuk Akun.',
            ], 422);
        }

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        if (Schema::hasColumn('users', 'prodi')) {
            $user->prodi = $data['prodi'] ?? 'Mahasiswa';
        }
        if (Schema::hasColumn('users', 'gender')) {
            $user->gender = $data['gender'] ?? 'Perempuan';
        }
        if (Schema::hasColumn('users', 'energy_level')) {
            $user->energy_level = 0;
        }
        $user->save();

        Auth::login($user);

        return response()->json([
            'status' => 'ok',
            'user'   => [
                'id'           => $user->id,
                'name'         => explode(' ', trim($user->name))[0],
                'fullName'     => $user->name,
                'email'        => $user->email,
                'prodi'        => $user->prodi ?? 'Mahasiswa',
                'gender'       => $user->gender ?? 'Perempuan',
                'energy_level' => (int) ($user->energy_level ?? 0),
            ],
            'tickets' => [],
        ]);
    }

    public function login(Request $request)
    {
        $this->ensureUserColumns();

        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();

            $curhats = \App\Http\Controllers\CurhatController::getFormattedTicketsForUser($user->id);

            return response()->json([
                'status' => 'ok',
                'user'   => [
                    'id'           => $user->id,
                    'name'         => explode(' ', trim($user->name))[0],
                    'fullName'     => $user->name,
                    'email'        => $user->email,
                    'prodi'        => $user->prodi ?? 'Mahasiswa',
                    'gender'       => $user->gender ?? 'Perempuan',
                    'energy_level' => (int) ($user->energy_level ?? 0),
                ],
                'tickets' => $curhats,
            ]);
        }

        return response()->json([
            'status'  => 'error',
            'message' => 'Email atau kata sandi tidak sesuai. Pastikan kamu sudah membuat akun.',
        ], 401);
    }

    public function updateProfile(Request $request)
    {
        $this->ensureUserColumns();

        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $data = $request->validate([
            'fullName'     => 'required|string|max:100',
            'email'        => 'required|email|max:120',
            'gender'       => 'nullable|string|max:30',
            'energy_level' => 'nullable|integer|min:0|max:100',
        ]);

        $user->name = $data['fullName'];
        $user->email = $data['email'];
        if (isset($data['gender']) && Schema::hasColumn('users', 'gender')) {
            $user->gender = $data['gender'];
        }
        if (isset($data['energy_level']) && Schema::hasColumn('users', 'energy_level')) {
            $user->energy_level = $data['energy_level'];
        }
        $user->save();

        return response()->json([
            'status' => 'ok',
            'user'   => [
                'id'           => $user->id,
                'name'         => explode(' ', trim($user->name))[0],
                'fullName'     => $user->name,
                'email'        => $user->email,
                'prodi'        => $user->prodi ?? 'Mahasiswa',
                'gender'       => $user->gender ?? 'Perempuan',
                'energy_level' => (int) ($user->energy_level ?? 0),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok']);
        }
        return redirect()->route('curhat.index');
    }
}
