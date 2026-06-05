<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'role' => ['nullable', 'in:student,doctor'],
        ]);

        $roleSlug = $validated['role'] ?? 'student';
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'department_id' => $validated['department_id'] ?? null,
            'role_id' => $role->id,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;
        return response()->json(['user' => new UserResource($user->load('role', 'department')), 'token' => $token], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $login = $validated['login'];
        $user = User::where('email', $login)
            ->orWhere('name', $login)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        $tokenName = !empty($validated['remember']) ? 'remember-token' : 'api-token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json(['user' => new UserResource($user->load('role', 'department')), 'token' => $token]);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user()->load('role', 'department'));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }
}
