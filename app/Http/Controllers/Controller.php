<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** @param  array<string, mixed>  $args */
    public function jsonResponse(array $args, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => in_array($status, [200, 201]),
            ...$args,
        ], $status);
    }

    /** The signed-in player, for routes behind the auth middleware. */
    protected function player(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
