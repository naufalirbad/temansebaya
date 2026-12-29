<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Curhat extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_tampil',
        'is_anonim',
        'kontak_notifikasi',
        'kategori',
        'mood',
        'konselor_pilihan',
        'judul',
        'isi_curhat',
        'harapan_tanggapan',
        'status',
        'balasan_ai_hermes',
        'balasan_konselor',
    ];

    public function messages()
    {
        return $this->hasMany(CurhatMessage::class, 'curhat_id');
    }
}
