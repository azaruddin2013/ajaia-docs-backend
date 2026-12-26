<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\DocumentShareController;
use App\Http\Controllers\Api\DocumentAttachmentController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Documents
    Route::apiResource('documents', DocumentController::class);

//document share apis 
Route::get('/documents/{document}/shares', [DocumentShareController::class, 'index']);

Route::post('/documents/{document}/shares', [DocumentShareController::class, 'store']);

Route::put('/documents/{document}/shares/{share}', [DocumentShareController::class, 'update']);

Route::delete('/documents/{document}/shares/{share}', [DocumentShareController::class, 'destroy']);


//document attachment routes - 
Route::get(
    '/documents/{document}/attachments',
    [DocumentAttachmentController::class, 'index']
);

Route::post(
    '/documents/{document}/attachments',
    [DocumentAttachmentController::class, 'store']
);

Route::get(
    '/documents/{document}/attachments/{attachment}/download',
    [DocumentAttachmentController::class, 'download']
);

Route::delete(
    '/documents/{document}/attachments/{attachment}',
    [DocumentAttachmentController::class, 'destroy']
);
});
