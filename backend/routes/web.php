<?php

use Illuminate\Support\Facades\Route;

// O MOVY é API First: a interface é o app React em ../frontend.
Route::get('/', fn () => response()->json(['sistema' => 'MOVY ERP', 'api' => '/api']));
