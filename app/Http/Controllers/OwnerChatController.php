<?php

namespace App\Http\Controllers;

use App\Models\StoreChatConversation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OwnerChatController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:new,reviewed',
        ]);
        $term = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $conversations = StoreChatConversation::query()->withCount('turns')
            ->when($status === 'new', fn (Builder $query) => $query->whereNull('reviewed_at'))
            ->when($status === 'reviewed', fn (Builder $query) => $query->whereNotNull('reviewed_at'));
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $conversations->where(fn (Builder $query) => $query
                ->whereRaw("subject LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('turns', fn (Builder $turn) => $turn->whereRaw("customer_message LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("assistant_reply LIKE ? ESCAPE '!'", [$pattern])));
        }
        $conversations = $conversations->latest('updated_at')->latest('id')->paginate(20)->withQueryString();

        return view('owner.chats.index', compact('conversations', 'status', 'term'));
    }

    public function show(StoreChatConversation $conversation)
    {
        $turns = $conversation->turns()->orderBy('id')->paginate(30);

        return view('owner.chats.show', compact('conversation', 'turns'));
    }

    public function review(Request $request, StoreChatConversation $conversation)
    {
        $validated = $request->validate(['reviewed' => 'required|boolean']);
        $conversation->timestamps = false;
        $conversation->update(['reviewed_at' => $validated['reviewed'] ? now() : null]);

        return back()->with('status', $validated['reviewed'] ? 'Chat marked reviewed.' : 'Chat moved back to new.');
    }
}
