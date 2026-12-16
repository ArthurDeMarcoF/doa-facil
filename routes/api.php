<?php

use App\Http\Controllers\Api\V1\CampaignController;
use App\Http\Controllers\Api\V1\InstitutionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:public-api')->group(function (): void {
    Route::get('/campanhas', [CampaignController::class, 'index']);
    Route::get('/campanhas/{id}', [CampaignController::class, 'show'])->whereNumber('id');
    Route::get('/instituicoes', [InstitutionController::class, 'index']);
    Route::get('/instituicoes/{id}', [InstitutionController::class, 'show'])->whereNumber('id');
});
