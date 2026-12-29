<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CurhatController;
use App\Http\Controllers\AuthController;

// 1. Route Halaman Utama & CRUD Sesi Curhat (Tersimpan di SQLite)
Route::get('/', [CurhatController::class, 'index'])->name('curhat.index');
Route::post('/curhat', [CurhatController::class, 'store'])->name('curhat.store');
Route::post('/curhat/{curhat}/message', [CurhatController::class, 'sendMessage'])->name('curhat.message');
Route::delete('/curhat/{curhat}', [CurhatController::class, 'destroy'])->name('curhat.destroy');

// 2. Route Autentikasi & Profil Mahasiswa (Tersimpan di SQLite)
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/profile/update', [AuthController::class, 'updateProfile'])->name('profile.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
