<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\TokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'password' => $request->string('password')->toString(),
            'is_admin' => false,
        ]);

        $token = $user->createToken(
            $request->string('device_name', 'api-client')->toString(),
            ['orders:read', 'orders:write'],
        );

        return response()->json([
            'data' => [
                'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                'token' => $token->plainTextToken,
            ],
        ], 201);
    }

    public function token(TokenRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $request->string('email')->lower()->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw new ApiException('INVALID_CREDENTIALS', 'The supplied credentials are invalid.', 422);
        }

        $abilities = ['orders:read', 'orders:write'];
        if ($user->is_admin) {
            $abilities[] = 'operations';
        }

        $token = $user->createToken($request->string('device_name')->toString(), $abilities);

        return response()->json([
            'data' => [
                'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                'token' => $token->plainTextToken,
            ],
        ]);
    }

    public function revoke(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(status: 204);
    }
}
