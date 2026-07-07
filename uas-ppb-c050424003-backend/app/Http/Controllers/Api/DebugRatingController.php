<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Penilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DebugRatingController extends Controller
{
    public function test(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'user_id' => optional($request->user())->id,
            'user_role' => optional($request->user())->role,
            'received' => $request->all(),
        ]);
    }
}

