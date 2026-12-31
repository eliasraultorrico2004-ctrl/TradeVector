<?php

use App\Http\Controllers\AccountOperationsController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingImageController;
use App\Http\Controllers\ListingReviewController;
use App\Http\Controllers\MessagingController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PilotMetricsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportReviewController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\SupportReviewController;
use App\Livewire\ConversationThread;
use App\Livewire\EditSellerProfile;
use App\Livewire\MessageInbox;
use Illuminate\Support\Facades\Route;

// La portada es pública; las áreas de cuenta exigen correo verificado y estado operativo.
Route::view('/', 'home')->name('home');
Route::view('/normas-de-publicacion', 'publication-rules')->name('publication-rules');
Route::get('/explorar', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/anuncios/{listing}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/vendedores/{sellerProfile}', [CatalogController::class, 'seller'])->name('catalog.seller');
// La pertenencia foto/revisión se comprueba explícitamente en el controlador, también para casos históricos autorizados.
Route::get('/anuncios/{listing}/fotos/{asset:public_id}', [ListingImageController::class, 'show'])->withoutScopedBindings()->name('listing-images.show');
// Canal público independiente de una cuenta: referencia y credencial por POST, sin archivos ni acceso al marketplace privado.
Route::prefix('soporte')->name('support.')->group(function (): void {
    Route::get('/', [SupportController::class, 'index'])->name('index');
    Route::post('/', [SupportController::class, 'store'])->middleware('throttle:5,60')->name('store');
    Route::post('/acceder', [SupportController::class, 'access'])->middleware('throttle:10,1')->name('access');
    Route::get('/consultas/{ticket}', [SupportController::class, 'show'])->name('show');
    Route::post('/consultas/{ticket}', [SupportController::class, 'reply'])->middleware('throttle:10,1')->name('reply');
});
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/anuncios/{listing}/contactar', [MessagingController::class, 'compose'])->name('messages.compose');
    Route::post('/anuncios/{listing}/contactar', [MessagingController::class, 'start'])->middleware('throttle:30,1')->name('messages.start');
    Route::get('/cuenta/mensajes', MessageInbox::class)->name('messages.index');
    Route::get('/cuenta/mensajes/{conversation}', ConversationThread::class)->name('messages.show');
    Route::get('/cuenta/reportes', [ReportController::class, 'mine'])->name('reports.mine');
    Route::get('/mensajes/{message:public_id}/reportar', [ReportController::class, 'messageForm'])->name('reports.message-form');
    Route::post('/mensajes/{message:public_id}/reportar', [ReportController::class, 'messageStore'])->middleware('throttle:10,1')->name('reports.message-store');
    Route::get('/anuncios/{listing}/reportar', [ReportController::class, 'listingForm'])->name('reports.listing-form');
    Route::post('/anuncios/{listing}/reportar', [ReportController::class, 'listingStore'])->middleware('throttle:10,1')->name('reports.listing-store');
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
    Route::middleware(['can:reports.review', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/reportes', [ReportReviewController::class, 'index'])->name('report-reviews.index');
        Route::post('/administracion/reportes/{report}/tomar', [ReportReviewController::class, 'claim'])->name('report-reviews.claim');
        Route::get('/administracion/reportes/{report}', [ReportReviewController::class, 'show'])->name('report-reviews.show');
        Route::post('/administracion/reportes/{report}', [ReportReviewController::class, 'decide'])->name('report-reviews.decide');
        Route::get('/administracion/reportes/{report}/fotos/{asset:public_id}', [ReportReviewController::class, 'image'])->withoutScopedBindings()->name('report-reviews.image');
    });
    Route::middleware(['can:accounts.suspend', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/cuentas', [AccountOperationsController::class, 'index'])->name('accounts.index');
        Route::post('/administracion/cuentas/buscar', [AccountOperationsController::class, 'lookup'])->name('accounts.lookup');
        Route::get('/administracion/cuentas/{user}', [AccountOperationsController::class, 'show'])->name('accounts.show');
        Route::post('/administracion/cuentas/{user}', [AccountOperationsController::class, 'apply'])->name('accounts.apply');
        Route::post('/administracion/reportes/{report}/suspender-cuenta', [AccountOperationsController::class, 'suspendReport'])->name('accounts.suspend-report');
    });
    Route::middleware(['can:support.manage', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/soporte', [SupportReviewController::class, 'index'])->name('support-review.index');
        Route::post('/administracion/soporte/{ticket}/tomar', [SupportReviewController::class, 'claim'])->name('support-review.claim');
        Route::get('/administracion/soporte/{ticket}', [SupportReviewController::class, 'show'])->name('support-review.show');
        Route::post('/administracion/soporte/{ticket}', [SupportReviewController::class, 'decide'])->name('support-review.decide');
    });
    Route::middleware(['can:operations.manage', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/operacion', [OperationsController::class, 'index'])->name('operations.index');
        Route::post('/administracion/operacion/incidencias', [OperationsController::class, 'open'])->name('operations.open');
        Route::post('/administracion/operacion/admision', [OperationsController::class, 'pause'])->name('operations.pause');
        Route::get('/administracion/operacion/incidencias/{incident}', [OperationsController::class, 'show'])->name('operations.show');
        Route::post('/administracion/operacion/incidencias/{incident}', [OperationsController::class, 'change'])->name('operations.change');
    });
    Route::middleware(['can:metrics.view', 'staff.two-factor'])->group(function (): void {
        Route::get('/administracion/metricas', [PilotMetricsController::class, 'index'])->name('metrics.index');
        Route::post('/administracion/metricas/capturas', [PilotMetricsController::class, 'store'])->name('metrics.store');
        Route::get('/administracion/metricas/capturas/{snapshot}', [PilotMetricsController::class, 'snapshot'])->name('metrics.snapshot');
    });
});
