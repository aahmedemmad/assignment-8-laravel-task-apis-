<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * Register a new user and return a Sanctum token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
            // max:255 also caps bcrypt work (DoS via a huge password).
            'password' => 'required|string|min:8|max:255',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            // Never store a plain-text password.
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success'    => true,
            'message'    => 'User registered successfully.',
            'data'       => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * POST /api/login
     * Log in an existing user and return a Sanctum token.
     *
     * SECURITY FIX: the old version used Auth::attempt(), which also
     * starts a stateful web session — wrong for a stateless token API
     * (and it can set a session cookie). Credentials are now checked
     * directly with Hash::check() and no session is ever created.
     * The error message stays generic on purpose: it never reveals
     * whether the email exists or only the password was wrong.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => 'required|string|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            // AUDIT FIX: a failed login is an authentication failure,
            // not a validation error — it must be 401, not 422.
            // Message stays generic: never reveal if the email exists.
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials are incorrect.',
                'data'    => null,
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success'    => true,
            'message'    => 'Logged in successfully.',
            'data'       => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * GET /api/user  (also /api/profile)
     * Return the authenticated user's profile.
     * Protected by auth:sanctum.
     */
    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'User profile retrieved successfully.',
            'data'    => $request->user(),
        ]);
    }

    /**
     * POST /api/logout
     * Revoke the token used for this request.
     * Protected by auth:sanctum.
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke only the current token (other devices stay logged in).
        // The null-safe call guards against a token-less auth state,
        // which used to throw a 500 instead of logging out cleanly.
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
            'data'    => null,
        ]);
    }
}
