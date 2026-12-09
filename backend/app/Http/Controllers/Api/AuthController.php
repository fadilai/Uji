<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'username' => ['nullable', 'string', 'required_without:email'],
            'email' => ['nullable', 'email', 'required_without:username'],
            'password' => ['required', 'string'],
        ])->validate();

        $identityField = filled($validated['username'] ?? null) ? 'username' : 'email';
        $identity = $validated[$identityField] ?? null;
        $user = User::query()->where($identityField, $identity)->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('Username/email atau password tidak valid.', 401);
        }

        $user->load('perangkatDaerah');

        return ApiResponse::success('Login berhasil.', [
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => UserResource::make($user)->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success('Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('perangkatDaerah');

        return ApiResponse::success('Data pengguna berhasil diambil.', UserResource::make($user)->resolve($request));
    }
}
