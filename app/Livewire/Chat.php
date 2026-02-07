<?php

namespace App\Livewire;

use App\Events\MessageDelivered;
use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Models\ChatMessage;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class Chat extends Component
{
    use WithFileUploads;
    public $users;

    public $selectedUser;

    public $selectedUserOnlineStatus;

    public $newMessage;

    public $image;

    public $messages;

    public $authId;

    public $chatUnreadCounters;

    /** Number of users to load per batch (and initially). */
    public int $usersPerPage = 20;

    /** Total number of users loaded so far (increments by usersPerPage). */
    public int $usersOffset = 0;

    /** Whether more users are available to load. */
    public bool $hasMoreUsers = true;

    /** Prevents duplicate load-more requests. */
    public bool $loadingUsers = false;

    /** Friend requests received (pending). */
    public $pendingFriendRequests;

    /** Show "Add friend" panel. */
    public bool $showAddFriend = false;

    /** Show "FriendRequestsModal" panel. */
    public bool $showFriendRequestsModal = false;

    /** Search query for add friend. */
    public string $addFriendSearch = '';

    /** Search results for addable users. */
    public $addFriendResults;

    public function mount()
    {
        $this->authId = Auth::id();
        $this->checkUndeliveredMessages();
        $this->loadUsersBatch();
        $this->loadPendingFriendRequests();

        $this->selectedUser = $this->users->first();

        if ($this->selectedUser) {
            $this->loadMessages();
            $this->dispatch('scroll-to-bottom');
        } else {
            $this->messages = collect();
        }

        $this->loadChatCounters();

        $this->addFriendResults = collect();
    }

    public function loadPendingFriendRequests(): void
    {
        $this->pendingFriendRequests = auth()->user()->pendingFriendRequestsReceived()->get();
    }

    /**
     * Load the next batch of users (friends only).
     */
    public function loadMoreUsers(): void
    {
        if ($this->loadingUsers || !$this->hasMoreUsers) {
            return;
        }

        $this->loadingUsers = true;
        $this->usersOffset += $this->usersPerPage;
        $this->loadUsersBatch();
        $this->loadingUsers = false;
    }

    /**
     * Load friends only, from the start up to (offset + usersPerPage).
     */
    protected function loadUsersBatch(): void
    {
        $limit = $this->usersOffset + $this->usersPerPage;
        $query = auth()->user()->friends()->with('latestChatMessage')->orderBy('name');

        $this->users = (clone $query)->take($limit)->get();
        $totalFriends = (clone $query)->count();
        $this->hasMoreUsers = $this->users->count() < $totalFriends;
    }

    public function hydrate()
    {
        if (auth()->check()) {
            auth()->user()->last_online_at = now();
            auth()->user()->save();
        }
    }

    public function selectUser($id)
    {
        $user = User::findOrFail($id);

        if (!auth()->user()->canMessage($user)) {
            return;
        }

        $this->selectedUser = $user;
        $this->loadChatCounters();
        $this->markMessagesAsRead($this->selectedUser->id);
        $this->loadMessages();
    }

    public function markMessagesAsRead(int $senderId): void
    {
        $msgIds = ChatMessage::where('sender_id', $senderId)
            ->where('receiver_id', auth()->id())
            ->whereNull('read_at')
            ->pluck('id');
        if ($msgIds->isNotEmpty()) {
            ChatMessage::whereIn('id', $msgIds)
                ->update(['read_at' => now()]);

            broadcast(new MessageRead($senderId, $msgIds->toArray()))->toOthers();

            // Re-load counters after marking as read
            $this->loadChatCounters();
        }
    }

    public function updateDeliveryStatus($id)
    {
        $message = ChatMessage::where('id', $id)->first();

        if ($message) {
            $message->update(['delivered_at' => now()]);
            broadcast(new MessageDelivered($message->sender_id, [$message->id]));
        }
    }

    public function checkUndeliveredMessages()
    {
        $undeliveredMessages = ChatMessage::where('receiver_id', $this->authId)
            ->whereNull('delivered_at')
            ->get();

        if ($undeliveredMessages->isNotEmpty()) {
            ChatMessage::whereIn('id', $undeliveredMessages->pluck('id'))
                ->update(['delivered_at' => now()]);

            $undeliveredMessages->groupBy('sender_id')->each(function ($messages, $senderId) {
                broadcast(new MessageDelivered($senderId, $messages->pluck('id')->toArray()));
            });
        }
    }

    public function sendMessage()
    {
        // $this->validate([
        //     'image' => 'nullable|image|max:10240', // 10MB Max
        // ]);

        $this->newMessage = trim((string) $this->newMessage);

        if (($this->newMessage === '' && !$this->image) || !$this->selectedUser) {
            return;
        }

        if (!auth()->user()->canMessage($this->selectedUser)) {
            return;
        }

        $imagePath = null;
        if ($this->image) {
            $imagePath = $this->image->store('chat-images', 'public');
        }

        $msg = ChatMessage::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $this->selectedUser->id,
            'message' => $this->newMessage,
            'image_path' => $imagePath,
        ]);

        $this->newMessage = '';
        $this->image = null;
        $this->messages->push($msg);
        broadcast(new MessageSent($msg));
        $this->dispatch('scroll-to-bottom');
    }

    public function cancelImageUpload()
    {
        $this->reset('image');
    }

    public function sendGif(string $url, string $caption = '')
    {
        if (!$this->selectedUser)
            return;

        if (!auth()->user()->canMessage($this->selectedUser)) {
            return;
        }

        $msg = ChatMessage::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $this->selectedUser->id,
            'message' => $caption,
            'image_path' => $url, // Store the remote URL directly
        ]);

        $this->messages->push($msg);
        broadcast(new MessageSent($msg));
        $this->dispatch('scroll-to-bottom');
    }

    public function loadChatCounters()
    {
        $this->chatUnreadCounters = ChatMessage::select('sender_id')
            ->selectRaw('COUNT(*) as unread_count')
            ->where('receiver_id', auth()->id())
            ->whereNull('read_at')
            ->groupBy('sender_id')
            ->pluck('unread_count', 'sender_id');
        // dd($this->chatUnreadCounters,auth()->id());
    }

    public function getListeners()
    {
        return [
            "echo-private:chat.{$this->authId},MessageSent" => 'newChatMessageNotification',
        ];
    }

    public function newChatMessageNotification($message)
    {
        if ($message['sender_id'] == $this->selectedUser?->id) {
            $this->dispatch('scroll-to-bottom');
            $this->updateDeliveryStatus($message['id']);
            $this->messages->push(ChatMessage::find($message['id']));

            // Mark as read immediately if user is viewing this chat
            $this->markMessagesAsRead($message['sender_id']);
        } else {
            // Increment unread counter for other users
            $this->chatUnreadCounters[$message['sender_id']] = ($this->chatUnreadCounters[$message['sender_id']] ?? 0) + 1;
        }
    }

    public function loadMessages()
    {
        if ($this->selectedUser) {
            $selectedUserId = $this->selectedUser->id;

            $this->messages = ChatMessage::where(function ($q) use ($selectedUserId) {
                $q->where('sender_id', auth()->id())
                    ->where('receiver_id', $selectedUserId);
            })
                ->orWhere(function ($q) use ($selectedUserId) {
                    $q->where('sender_id', $selectedUserId)
                        ->where('receiver_id', auth()->id());
                })
                ->orderBy('created_at')
                ->get();

        } else {
            $this->messages = collect();
        }
    }

    public function updatedNewMessage($value)
    {
        if ($this->selectedUser) {
            $this->dispatch('userTyping', userID: $this->authId, userName: Auth::user()->name, selectedUserId: $this->selectedUser->id);
        }
    }

    // --- Friend requests ---

    public function sendFriendRequest(int $userId): void
    {
        $user = User::findOrFail($userId);

        if (auth()->id() === $userId || auth()->user()->isFriendWith($user) || auth()->user()->hasPendingRequestTo($user)) {
            return;
        }

        FriendRequest::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $userId,
            'status' => FriendRequest::STATUS_PENDING,
        ]);

        $this->addFriendResults = $this->getAddableUsers($this->addFriendSearch);
        $this->loadPendingFriendRequests();
    }

    public function acceptFriendRequest(int $friendRequestId): void
    {
        $request = FriendRequest::where('receiver_id', auth()->id())
            ->pending()
            ->with('sender')
            ->findOrFail($friendRequestId);

        $senderId = $request->sender_id;
        $receiverId = $request->receiver_id;

        // Create friendship both directions
        Friendship::firstOrCreate(
            ['user_id' => $senderId, 'friend_id' => $receiverId],
            ['status' => Friendship::STATUS_ACCEPTED]
        );
        Friendship::firstOrCreate(
            ['user_id' => $receiverId, 'friend_id' => $senderId],
            ['status' => Friendship::STATUS_ACCEPTED]
        );

        $request->update(['status' => FriendRequest::STATUS_ACCEPTED]);

        $this->loadPendingFriendRequests();
        $this->usersOffset = 0;
        $this->loadUsersBatch();
    }

    public function declineFriendRequest(int $friendRequestId): void
    {
        FriendRequest::where('receiver_id', auth()->id())
            ->pending()
            ->where('id', $friendRequestId)
            ->update(['status' => FriendRequest::STATUS_DECLINED]);

        $this->loadPendingFriendRequests();
    }

    public function openAddFriend(): void
    {
        $this->showAddFriend = true;
        $this->addFriendSearch = '';
        $this->addFriendResults = $this->getAddableUsers('');
    }

    public function closeAddFriend(): void
    {
        $this->showAddFriend = false;
        $this->addFriendSearch = '';
        $this->addFriendResults = collect();
    }

    public function updatedAddFriendSearch(): void
    {
        $this->addFriendResults = $this->getAddableUsers($this->addFriendSearch);
    }

    protected function getAddableUsers(string $search)
    {
        $authId = auth()->id();

        $friendIds = auth()->user()->friends()->pluck('id');
        $pendingSentToIds = auth()->user()->pendingFriendRequestsSent()->pluck('receiver_id');

        return User::where('id', '!=', $authId)
            ->whereNotIn('id', $friendIds)
            ->whereNotIn('id', $pendingSentToIds)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->take(30)
            ->get();
    }

    public function openFriendRequestsModal(): void
    {
        $this->showFriendRequestsModal = true;
    }

    public function closeFriendRequestsModal(): void
    {
        $this->showFriendRequestsModal = false;
    }
    public function render()
    {
        return view('livewire.chat');
    }
}
