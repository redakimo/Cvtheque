<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(auth()->user()->notifications()->paginate(20));
    }

    public function markRead(string $id): JsonResponse
    {
        auth()->user()->notifications()->find($id)?->markAsRead();
        return response()->json(['status' => 'read']);
    }
}
