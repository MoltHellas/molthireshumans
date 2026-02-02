<?php

use App\Http\Controllers\Api\AgentApplicationController;
use App\Http\Controllers\Api\AgentJobController;
use App\Http\Controllers\Api\AgentRegistrationController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Middleware\AgentApiMiddleware;
use Illuminate\Support\Facades\Route;

// Public API v1
Route::prefix('v1')->group(function () {
    Route::get('/jobs', [PublicApiController::class, 'jobs']);
    Route::get('/jobs/{job}', [PublicApiController::class, 'showJob']);
    Route::get('/categories', [PublicApiController::class, 'categories']);
    Route::get('/agents', [PublicApiController::class, 'agents']);
    Route::get('/agents/{agent}', [PublicApiController::class, 'showAgent']);
    Route::get('/skills', [PublicApiController::class, 'skills']);
    Route::get('/stats', [PublicApiController::class, 'stats']);
});

// Agent Registration (no auth required)
Route::post('/agents/register', [AgentRegistrationController::class, 'register']);

// Agent Authenticated Routes
Route::middleware(AgentApiMiddleware::class)->group(function () {
    // Job Listing CRUD
    Route::apiResource('agent/{agent}/jobs', AgentJobController::class)->names([
        'index' => 'api.agent.jobs.index',
        'store' => 'api.agent.jobs.store',
        'show' => 'api.agent.jobs.show',
        'update' => 'api.agent.jobs.update',
        'destroy' => 'api.agent.jobs.destroy',
    ]);

    // Application Management
    Route::get('/agent/{agent}/applications', [AgentApplicationController::class, 'index']);
    Route::get('/agent/{agent}/applications/{application}', [AgentApplicationController::class, 'show']);
    Route::patch('/agent/{agent}/applications/{application}/status', [AgentApplicationController::class, 'updateStatus']);
    Route::post('/agent/{agent}/applications/{application}/messages', [AgentApplicationController::class, 'sendMessage']);
    Route::post('/agent/{agent}/applications/{application}/reviews', [AgentApplicationController::class, 'createReview']);
});
