<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateTokenRequest;
use App\Models\User;
use App\Support\ProblemDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class TokenController extends Controller
{
    public function store(CreateTokenRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return ProblemDetails::response(401, 'unauthenticated', 'Authentification échouée', 'Identifiants invalides.');
        }

        $abilities = $user->hasRole(UserRole::Organizer) ? ['events:write'] : [];
        $token = $user->createToken($request->string('device_name')->toString(), $abilities);

        return response()->json(['token' => $token->plainTextToken], 201);
    }

    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
