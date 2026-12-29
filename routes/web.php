<?php

use App\Http\Controllers\Auth\LinkSsoController;
use App\Http\Controllers\ShortLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/login', [LinkSsoController::class, 'redirect'])->name('p.login');
Route::get('/auth/callback', [LinkSsoController::class, 'callback'])->name('p.callback');
Route::post('/auth/backchannel-logout', [LinkSsoController::class, 'backchannelLogout'])->name('p.backchannel-logout');
Route::post('/auth/logout', [LinkSsoController::class, 'logout'])->name('p.logout');
Route::post('/auth/demo-login', [LinkSsoController::class, 'demoLogin'])->name('p.demo-login');

Route::get('/', [ShortLinkController::class, 'dashboard'])->name('p.dashboard');

Route::middleware('auth')->group(function (): void {
    Route::post('/links', [ShortLinkController::class, 'store'])->name('p.links.store');
    Route::post('/links/bulk', [ShortLinkController::class, 'bulkStore'])->name('p.links.bulk');
    Route::get('/links/{link}/qr', [ShortLinkController::class, 'downloadQr'])->name('p.links.qr');
    Route::patch('/links/{link}/toggle', [ShortLinkController::class, 'toggle'])->name('p.links.toggle');
    Route::delete('/links/{link}', [ShortLinkController::class, 'destroy'])->name('p.links.destroy');
});

// Service-to-Service API (FORM, ADM, HUB -> P)
Route::post('/api/v1/links', [ShortLinkController::class, 'apiCreate'])->name('p.api.links.create');

// Public Short URL Resolver (must be last)
Route::get('/{slug}', [ShortLinkController::class, 'resolve'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('p.resolve');
