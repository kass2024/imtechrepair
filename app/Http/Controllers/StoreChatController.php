<?php

namespace App\Http\Controllers;

use App\Services\StoreChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class StoreChatController
{
    public function __invoke(Request $request, StoreChat $chat): JsonResponse
    {
        abort_unless($chat->enabled(), 404);
        $input = $request->validate([
            'message' => 'required|string|max:600',
            'history' => 'sometimes|array|list|max:4',
            'history.*' => 'required|array:role,message',
            'history.*.role' => 'required|in:user,assistant',
            'history.*.message' => 'required|string|max:400',
        ]);
        $dialogue = $input['history'] ?? [];
        foreach ([$input['message'], ...array_column($dialogue, 'message')] as $text) {
            if (preg_match('/\b[^\s@]+@[^\s@]+\.[^\s@]+\b|\b(?:IT|BK)-[A-Z0-9]{12}\b|(?<!\d)\+?\d(?:[ ().-]*\d){9,}(?!\d)/i', $text)) {
                throw ValidationException::withMessages(['message' => 'Please remove contact, order, or payment details. Use the contact page for private support.']);
            }
        }

        if (RateLimiter::hit('public-store-chat:daily', 86400) > max(1, (int) config('store_chat.daily_limit'))) {
            return response()->json(['message' => 'The chat has reached its message limit. Please use the contact page for help.'], 429)->header('Cache-Control', 'no-store');
        }
        $answer = $chat->answer($input['message'], $dialogue) ?? [];
        if ($answer === []) {
            return response()->json(['message' => 'The shopping assistant is temporarily unavailable. You can still contact the store.'], 503)->header('Cache-Control', 'no-store');
        }

        return response()->json($answer)->header('Cache-Control', 'no-store');
    }
}
