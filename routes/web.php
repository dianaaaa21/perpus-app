<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController; // baris baru: memanggil MemberController
use App\Http\Controllers\LoanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;

Route::get('/', [HomeController::class, 'index']);
Route::get('/tentang', [HomeController::class, 'tentang']);
Route::get('/kontak', [HomeController::class, 'kontak']);

Route::middleware(['auth'])->group(function () {
    // Rute Modul Buku
    // Route AJAX (JSON) HARUS ditulis DI ATAS Route::resource (lihat E.5)
    Route::get('books/search', [BookController::class, 'search'])
        ->name('books.search');
    Route::get('members/search', [MemberController::class, 'search'])
        ->name('members.search');
    Route::get('members/cek-nis', [MemberController::class, 'cekNis'])
        ->name('members.cek-nis');
    Route::resource('books', BookController::class);
    Route::resource('members', MemberController::class); // baris baru: 7 alamat CRUD untuk anggota
    Route::resource('loans', LoanController::class)->only(['index', 'create', 'store']);
    Route::patch('loans/{loan}/kembalikan', [LoanController::class, 'kembalikan'])
        ->name('loans.kembalikan');
    
    // Rute Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    // Rute Profil Bawaan Breeze (jika belum ada di auth.php)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';