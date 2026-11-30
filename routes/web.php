<?php

use Illuminate\Support\Facades\Route;

// La interfaz es una SPA en Vue; todas las rutas web cargan la misma vista.
Route::view('/{any?}', 'app')->where('any', '^(?!api|up).*$');
