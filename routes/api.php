<?php

use App\Http\Controllers\Api\PublicDatasetController;
use Illuminate\Support\Facades\Route;

Route::get('/datasets', [PublicDatasetController::class, 'index'])
    ->name('api.datasets.index');
Route::get('/datasets/{dataMaster}', [PublicDatasetController::class, 'show'])
    ->whereNumber('dataMaster')
    ->name('api.datasets.show');
Route::get('/datasets/{dataMaster}/download', [PublicDatasetController::class, 'download'])
    ->whereNumber('dataMaster')
    ->name('api.datasets.download');
