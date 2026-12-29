<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurhatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'curhat_id',
        'sender_role',
        'sender_name',
        'message',
    ];

    public function curhat()
    {
        return $this->belongsTo(Curhat::class, 'curhat_id');
    }
}
