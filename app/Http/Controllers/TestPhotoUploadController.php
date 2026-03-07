<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestPhotoUploadController extends Controller
{
    /**
     * Validate and acknowledge a photo upload.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        return response()->json(['message' => 'Photo validated successfully']);
    }
}
