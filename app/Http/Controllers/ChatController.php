<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Matching;
use App\Models\Message;
use App\Support\GiphyUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * List all chat conversations for the authenticated user.
     * Only matched (STATUS_ACCEPTED) users can chat.
     */
    public function index(): View
    {
        $userId = Auth::id();

        $matchings = Matching::where('status', Matching::STATUS_ACCEPTED)
            ->where(function ($q) use ($userId) {
                $q->where('user_id_1', $userId)
                  ->orWhere('user_id_2', $userId);
            })
            ->with(['requester.profile', 'recipient.profile'])
            ->orderByDesc('matched_at')
            ->get();

        $conversations = $matchings->map(function (Matching $matching) use ($userId) {
            $conv = Conversation::firstOrCreate(['matching_id' => $matching->id]);
            $conv->setRelation('matching', $matching);

            $otherUser = $matching->user_id_1 === $userId
                ? $matching->recipient
                : $matching->requester;

            $lastMessage = Message::where('conversation_id', $conv->id)
                ->orderByDesc('created_at')
                ->first();

            $unread = Message::where('conversation_id', $conv->id)
                ->where('sender_id', '!=', $userId)
                ->whereNull('read_at')
                ->count();

            return [
                'conversation' => $conv,
                'matching'     => $matching,
                'other_user'   => $otherUser,
                'unread'       => $unread,
                'last_message' => $lastMessage,
            ];
        })->sortByDesc(fn ($item) => optional($item['last_message'])->created_at ?? $item['matching']->matched_at)
          ->values();

        return view('chat.index', compact('conversations'));
    }

    /**
     * Show a single conversation for the given matching.
     */
    public function show(Matching $matching): View|RedirectResponse
    {
        $userId = Auth::id();

        if ($matching->user_id_1 !== $userId && $matching->user_id_2 !== $userId) {
            abort(403);
        }

        if ($matching->status !== Matching::STATUS_ACCEPTED) {
            return redirect()->route('hub.chat.index')
                ->with('error', 'This conversation is no longer available.');
        }

        $conversation = Conversation::firstOrCreate(['matching_id' => $matching->id]);

        $messages = Message::where('conversation_id', $conversation->id)
            ->with('sender.profile')
            ->orderBy('created_at')
            ->get();

        // Mark unread messages from the other user as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $otherUser = $matching->user_id_1 === $userId
            ? $matching->recipient
            : $matching->requester;

        $otherUser?->load('profile');

        return view('chat.show', compact(
            'matching',
            'conversation',
            'messages',
            'otherUser'
        ));
    }

    /**
     * Send a message in a conversation.
     */
    public function store(Request $request, Matching $matching): RedirectResponse|JsonResponse
    {
        $userId = Auth::id();

        if ($matching->user_id_1 !== $userId && $matching->user_id_2 !== $userId) {
            abort(403);
        }

        if ($matching->status !== Matching::STATUS_ACCEPTED) {
            abort(403, 'Cannot message non-accepted matches.');
        }

        $request->validate([
            'body'    => 'nullable|string|max:5000',
            'gif_url' => [
                'nullable',
                'url',
                'max:512',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value) || GiphyUrl::isAllowed($value)) {
                        return;
                    }

                    $fail('The selected GIF must come from GIPHY.');
                },
            ],
        ]);

        if (empty(trim($request->body ?? '')) && empty($request->gif_url)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Message cannot be empty.',
                    'errors' => ['body' => ['Message cannot be empty.']],
                ], 422);
            }

            return back()->withErrors(['body' => 'Message cannot be empty.']);
        }

        $conversation = Conversation::firstOrCreate(['matching_id' => $matching->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $userId,
            'body'            => $request->filled('body') ? $request->body : null,
            'gif_url'         => $request->filled('gif_url') ? $request->gif_url : null,
        ]);

        if ($request->expectsJson()) {
            $message->load('sender.profile');
            $profile = $message->sender?->profile;
            $initial = strtoupper(substr($profile?->display_name ?? Auth::user()?->fname ?? '?', 0, 1));

            return response()->json([
                'message' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'gif_url' => $message->gif_url,
                    'gif_proxy_url' => $this->proxiedGifUrl($message),
                    'created_time' => $message->created_at->format('g:i A'),
                    'sender_initial' => $initial,
                    'is_me' => true,
                ],
            ]);
        }

        return redirect()->route('hub.chat.show', $matching->id)
            ->with('scrollToBottom', true);
    }

    /**
     * Delete an entire conversation (both sides lose history).
     */
    public function deleteChat(Matching $matching): RedirectResponse
    {
        $userId = Auth::id();

        if ($matching->user_id_1 !== $userId && $matching->user_id_2 !== $userId) {
            abort(403);
        }

        $conversation = Conversation::where('matching_id', $matching->id)->first();
        if ($conversation) {
            // Hard-delete messages then drop conversation
            $conversation->messages()->forceDelete();
            $conversation->delete();
        }

        return redirect()->route('hub.chat.index')
            ->with('success', 'Chat deleted.');
    }

    /**
     * Block a user from the chat — sets matching status to BLOCKED and removes conversation.
     */
    public function blockFromChat(Matching $matching): RedirectResponse
    {
        $userId = Auth::id();

        if ($matching->user_id_1 !== $userId && $matching->user_id_2 !== $userId) {
            abort(403);
        }

        $matching->update(['status' => Matching::STATUS_BLOCKED]);

        $conversation = Conversation::where('matching_id', $matching->id)->first();
        if ($conversation) {
            $conversation->messages()->forceDelete();
            $conversation->delete();
        }

        return redirect()->route('hub.chat.index')
            ->with('success', 'User blocked.');
    }

    private function proxiedGifUrl(Message $message): ?string
    {
        if (! GiphyUrl::isAllowed($message->gif_url)) {
            return null;
        }

        return route('hub.chat.giphy.message', $message);
    }
}
