<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ─── API v1 ───────────────────────────────────────────────────────────────────
Route::prefix('v1')->name('api.v1.')->group(function () {

    // Skill « Saw Recruitment » (Agensi) : jeton personnel avec la capacité skill:use
    Route::prefix('skill')->name('skill.')
        ->middleware(['auth:sanctum', 'abilities:skill:use', 'throttle:skill-api'])
        ->controller(\App\Http\Controllers\Api\V1\SkillApiController::class)
        ->group(function () {
            Route::get('/jobs', 'jobs')->name('jobs');
            Route::get('/jobs/{id}', 'job')->whereNumber('id')->name('job');
            Route::post('/match', 'match')->name('match');
            Route::post('/skills/normalize', 'normalizeSkills')->name('skills.normalize');
        });

    // Jobs public
    Route::get('/jobs', [\App\Http\Controllers\Api\V1\JobOfferController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{jobOffer:slug}', [\App\Http\Controllers\Api\V1\JobOfferController::class, 'show'])->name('jobs.show');
    Route::get('/search/jobs', [\App\Http\Controllers\Api\V1\SearchController::class, 'jobs'])->name('search.jobs');
    Route::get('/search/candidates', [\App\Http\Controllers\Api\V1\SearchController::class, 'candidates'])->name('search.candidates')->middleware('auth:sanctum');

    Route::middleware('auth:sanctum')->group(function () {
        // Candidat
        Route::get('/candidate/profile', [\App\Http\Controllers\Api\V1\CandidateController::class, 'profile']);
        Route::put('/candidate/profile', [\App\Http\Controllers\Api\V1\CandidateController::class, 'updateProfile']);
        Route::get('/candidate/applications', [\App\Http\Controllers\Api\V1\ApplicationController::class, 'index']);
        Route::post('/jobs/{jobOffer}/apply', [\App\Http\Controllers\Api\V1\ApplicationController::class, 'apply']);

        // Matching
        Route::get('/matching/recommendations', [\App\Http\Controllers\Api\V1\MatchingController::class, 'recommendations']);
        Route::get('/matching/job/{jobOffer}', [\App\Http\Controllers\Api\V1\MatchingController::class, 'scoreForJob']);

        // Messaging
        Route::get('/conversations', [\App\Http\Controllers\Api\V1\ConversationController::class, 'index']);
        Route::post('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\V1\ConversationController::class, 'sendMessage']);

        // Notifications
        Route::get('/notifications', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markRead']);
    });
});
