<?php

use App\Http\Controllers\SellerProfileController;
use App\Livewire\EditSellerProfile;
use Illuminate\Support\Facades\Route;

// La portada es pública; las áreas de cuenta exigen correo verificado y estado operativo.
Route::view('/', 'home')->name('home');
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/cuenta', 'dashboard')->name('dashboard');
    Route::post('/cuenta/perfil-vendedor', [SellerProfileController::class, 'store'])->name('seller-profile.store');
    Route::get('/cuenta/perfiles/{sellerProfile}/editar', EditSellerProfile::class)->name('seller-profile.edit');
    Route::view('/cuenta/seguridad', 'auth.security')->middleware('password.confirm')->name('security');
    Route::view('/administracion', 'staff.dashboard')->middleware(['can:staff.access', 'staff.two-factor'])->name('staff.dashboard');
});
