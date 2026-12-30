<?php

use App\Http\Controllers\ProgramCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/programs', ProgramCatalogController::class);
