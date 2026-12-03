<?php

namespace App\Http\Controllers;

use App\Enums\MessageDeletionMode;
use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function __construct(private readonly MessageService $messageService) {}

    public function index(): Response
    {
        $authId = (int) auth()->id();

        return Inertia::render('Messages/Index', [
            'recent_users' => $this->messageService->getRecentUsers($authId),
            'all_users' => $this->messageService->getAllUsersExceptAuth($authId),
        ]);
    }

    public function show(User $user): Response
    {
        $authId = (int) auth()->id();

        $this->messageService->markAsRead($user->id, $authId);

        return Inertia::render('Messages/Show', [
            'contact' => $user,
            'messages' => $this->messageService->getConversationMessages($authId, $user->id),
            'recent_users' => $this->messageService->getRecentUsers($authId),
            'all_users' => $this->messageService->getAllUsersExceptAuth($authId),
        ]);
    }

    public function send(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'message' => ['nullable', 'string', 'required_without:attachment', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip', 'max:8192'],
            'parent_id' => ['nullable', 'integer', 'exists:messages,id'],
        ]);

        $message = $this->messageService->sendMessage($data, (int) auth()->id(), $user->id);
        $message->load('sender', 'parent.sender');

        MessageSent::dispatch($message);

        return response()->json([
            'status' => 'success',
            'message' => $message,
        ]);
    }

    public function markAsRead(User $user): JsonResponse
    {
        $this->messageService->markAsRead($user->id, (int) auth()->id());

        return response()->json(['status' => 'success']);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::enum(MessageDeletionMode::class)],
        ]);

        $mode = MessageDeletionMode::from($data['mode']);
        $authId = (int) auth()->id();

        $deleted = $mode === MessageDeletionMode::Me
            ? $this->messageService->deleteMessageForMe($message, $authId)
            : $this->messageService->deleteMessageForEveryone($message, $authId);

        if (! $deleted) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        MessageDeleted::dispatch($message->id, $message->sender_id, $message->receiver_id, $mode);

        return response()->json(['status' => 'success', 'mode' => $mode->value, 'message_id' => $message->id]);
    }

    public function destroyConversation(User $user): RedirectResponse
    {
        $this->messageService->deleteConversation((int) auth()->id(), $user->id);

        return redirect()->route('messages.index')->with('status', 'Conversation deleted.');
    }
}
