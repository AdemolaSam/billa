<?php

namespace App\Http\Controllers\V1;

use App\Http\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function register(Request $request)
    {
        // $validated = $request->validate();
        $validator = Validator::make($request->all(), [
            'business_name' => ['required', 'string', 'max:255'],
            'user_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            //
            Log::info('Registration fail');
            throw new ValidationException($validator);
        }

        $result = $this->authService->register($validator->$validated());

        return response()->json([
            'message' => 'Tenant Registration Successful.',
            'tenant' => $result['tenant'],
            'user' => $result['user'],
        ], 201);
    }

    public function login(Request $request)
    {

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->authService->login($validated);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email']),
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
