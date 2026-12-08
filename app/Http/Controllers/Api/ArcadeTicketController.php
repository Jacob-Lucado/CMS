<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\ArcadeSignIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Game Night Arcade's hotel button: trades the Arcade's one-time code for a game client ticket.
 */
class ArcadeTicketController extends Controller
{
    public function __invoke(Request $request, ArcadeSignIn $signIn): JsonResponse
    {
        try {
            $ticket = $signIn->ticketFor((string) $request->input('code', ''), $request->ip() ?: 'unknown');
        } catch (ValidationException) {
            return response()->json(['message' => __('We could not make a hotel account for you right now.')], 422);
        }

        if ($ticket === null) {
            return response()->json(['message' => __('That sign-in expired. Try again.')], 403);
        }

        return response()->json($ticket);
    }
}
