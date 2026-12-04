<?php

use Illuminate\Support\Facades\Route;

// Las rutas que no son de la API las resuelve la SPA de React.
Route::view('/{path?}', 'spa')->where('path', '^(?!api/|up$).*$');
