<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends ApiController
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        $token = Auth::login($user);

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], 'User registered successfully.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = Auth::attempt($request->only('email', 'password'));

        if (!$token) {
            return $this->error('Invalid credentials.', 401);
        }

        return $this->success([
            'user' => new UserResource(Auth::user()),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], 'Login successful.');
    }

    public function logout(): JsonResponse
    {
        Auth::logout();

        return $this->success(null, 'Successfully logged out.');
    }

    public function refresh(): JsonResponse
    {
        $token = Auth::refresh();

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], 'Token refreshed successfully.');
    }

    public function me(): JsonResponse
    {
        return $this->success(new UserResource(Auth::user()));
    }
}
