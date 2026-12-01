<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

// Dummy route agar middleware Authenticate tidak 500 ("Route [login] not defined")
// saat klien non-JSON (browser/curl tanpa header Accept) membuka endpoint API
// tanpa token. Klien JSON tetap menerima 401 via shouldRenderJsonWhen.
Route::get('/login', fn () => response()->json([
    'success' => false,
    'message' => 'Unauthenticated. Kirim Bearer Token JWT.',
], 401))->name('login');

// NOTE: health check /up disediakan framework via bootstrap/app.php
// (withRouting health: '/up') — jangan definisikan ulang di sini
// agar tidak duplikat dan bebas middleware web.
