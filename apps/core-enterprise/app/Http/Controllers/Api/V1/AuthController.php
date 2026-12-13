<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken($credentials['device_name'])->plainTextToken;

        AuditService::log('auth.mobile_login', null, User::class, $user->id, [
            'device' => $credentials['device_name'],
        ]);

        return response()->json([
            'token' => $token,
            'user' => $this->formatUserProfile($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUserProfile($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    private function formatUserProfile(User $user): array
    {
        $user->loadMissing(['employee.primaryEntity', 'entityRoles.entity']);

        $entities = Entity::whereIn('id', $user->accessibleEntityIds())
            ->get(['id', 'code', 'name']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_group_admin' => $user->isGroupAdmin(),
            'employee' => $user->employee,
            'roles' => $user->entityRoles,
            'accessible_entities' => $entities,
        ];
    }
}
