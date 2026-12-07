<?php

namespace App\Http\Controllers;

use App\Models\StoreChatConversation;
use App\Models\StoreChatTurn;
use App\Services\StoreChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreChatController
{
    private const SESSION_KEY = 'shopping_assistant_conversation';

    public function history(Request $request, StoreChat $chat): JsonResponse
    {
        abort_unless($chat->enabled(), 404);
        $turns = $this->conversation($request)?->turns()->latest('id')->limit(30)->get()->reverse()->values()
            ->map(fn (StoreChatTurn $turn) => ['message' => $turn->customer_message, ...$turn->answer()]) ?? [];

        return $this->json(['turns' => $turns]);
    }

    public function newConversation(Request $request, StoreChat $chat): JsonResponse
    {
        abort_unless($chat->enabled(), 404);
        $request->session()->forget(self::SESSION_KEY);

        return $this->json(['turns' => []]);
    }

    public function __invoke(Request $request, StoreChat $chat): JsonResponse
    {
        abort_unless($chat->enabled(), 404);
        $input = $request->validate([
            'message' => 'required|string|max:600',
            'request_id' => 'sometimes|uuid',
            'history' => 'sometimes|array|list|max:4',
            'history.*' => 'required|array:role,message',
            'history.*.role' => 'required|in:user,assistant',
            'history.*.message' => 'required|string|max:400',
        ]);
        $message = $input['message'];
        if (StoreChat::containsPrivateDetails($message)) {
            throw ValidationException::withMessages(['message' => 'Remove contact, order, or payment details. Use the contact page for private support.']);
        }

        $conversation = $this->conversation($request);
        if (! $conversation) {
            $conversation = StoreChatConversation::create(['subject' => Str::limit($message, 110)]);
            $request->session()->put(self::SESSION_KEY, $conversation->id);
        }
        $requestId = $input['request_id'] ?? (string) Str::uuid();
        $turn = $conversation->turns()->where('request_id', $requestId)->first();
        if ($turn && $turn->customer_message !== $message) {
            return $this->json(['message' => 'Please resend this as a new message.'], 409);
        }
        if ($turn?->assistant_reply !== null) {
            return $this->responseFor($turn);
        }

        $history = $conversation->turns()->whereNotNull('assistant_reply')->latest('id')->limit(4)->get()->reverse()
            ->flatMap(fn (StoreChatTurn $row) => [
                ['role' => 'user', 'message' => $row->customer_message],
                ['role' => 'assistant', 'message' => $row->assistant_reply],
            ])->values()->all();
        if (! $turn) {
            $turn = DB::transaction(function () use ($conversation, $requestId, $message) {
                $turn = $conversation->turns()->create(['request_id' => $requestId, 'customer_message' => $message]);
                $conversation->forceFill(['reviewed_at' => null, 'updated_at' => now()])->save();

                return $turn;
            }, 3);
        }

        $withinQuota = RateLimiter::hit('public-store-chat:daily', 86400) <= max(1, (int) config('store_chat.daily_limit'));
        $answer = $chat->answer($message, $history, $withinQuota);
        $turn->update([
            'assistant_reply' => $answer['reply'],
            'products' => $answer['products'],
            'actions' => $answer['actions'],
            'status' => $answer['source'],
            'response_code' => $answer['code'],
        ]);

        return $this->responseFor($turn);
    }

    private function conversation(Request $request): ?StoreChatConversation
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return $id ? StoreChatConversation::find($id) : null;
    }

    private function responseFor(StoreChatTurn $turn): JsonResponse
    {
        return $this->json([
            ...$turn->answer(),
            ...($turn->response_code >= 400 ? ['message' => $turn->assistant_reply] : []),
        ], $turn->response_code);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store');
    }
}
