<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingImageController;
use App\Http\Controllers\ListingReviewController;
use App\Http\Controllers\SellerProfileController;
use App\Livewire\EditSellerProfile;
use Illuminate\Support\Facades\Route;

// La portada es pública; las áreas de cuenta exigen correo verificado y estado operativo.
Route::view('/', 'home')->name('home');
Route::view('/normas-de-publicacion', 'publication-rules')->name('publication-rules');
Route::get('/explorar', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/anuncios/{listing}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/vendedores/{sellerProfile}', [CatalogController::class, 'seller'])->name('catalog.seller');
// La pertenencia foto/revisión se comprueba explícitamente en el controlador, también para casos históricos autorizados.
Route::get('/anuncios/{listing}/fotos/{asset:public_id}', [ListingImageController::class, 'show'])->withoutScopedBindings()->name('listing-images.show');
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/cuenta', 'dashboard')->name('dashboard');
    Route::post('/cuenta/perfil-vendedor', [SellerProfileController::class, 'store'])->name('seller-profile.store');
    Route::get('/cuenta/perfiles/{sellerProfile}/editar', EditSellerProfile::class)->name('seller-profile.edit');
    Route::view('/cuenta/seguridad', 'auth.security')->middleware('password.confirm')->name('security');
    Route::view('/administracion', 'staff.dashboard')->middleware(['can:staff.access', 'staff.two-factor'])->name('staff.dashboard');
    Route::get('/cuenta/anuncios', [ListingController::class, 'index'])->name('listings.index');
    Route::get('/cuenta/anuncios/nuevo', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/cuenta/anuncios', [ListingController::class, 'store'])->middleware('throttle:30,1')->name('listings.store');
    Route::get('/cuenta/anuncios/{listing}/editar', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/cuenta/anuncios/{listing}', [ListingController::class, 'update'])->middleware('throttle:30,1')->name('listings.update');
    Route::post('/cuenta/anuncios/{listing}/estado', [ListingController::class, 'transition'])->name('listings.transition');
    Route::delete('/cuenta/anuncios/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::middleware(['can:listings.review', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/revisiones', [ListingReviewController::class, 'index'])->name('reviews.index');
        Route::get('/administracion/revisiones/{reviewRequest}', [ListingReviewController::class, 'show'])->name('reviews.show');
        Route::post('/administracion/revisiones/{reviewRequest}', [ListingReviewController::class, 'decide'])->name('reviews.decide');
        Route::get('/administracion/anuncios/{listing}', [ListingReviewController::class, 'measure'])->name('reviews.measure');
        Route::post('/administracion/anuncios/{listing}', [ListingReviewController::class, 'moderate'])->name('reviews.moderate');
    });
});
