<?php

use Illuminate\Support\Facades\Route;
use Modules\Collector\Http\Controllers\API\CollectorDocumentAPIController;

Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::get('document-list', [CollectorDocumentAPIController::class, 'documentList']);
    Route::get('document-type-list', [CollectorDocumentAPIController::class, 'documentTypeList']);
    Route::post('document-save', [CollectorDocumentAPIController::class, 'documentSave']);
    Route::post('document-delete/{id}', [CollectorDocumentAPIController::class, 'documentDelete']);
});
