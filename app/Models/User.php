<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'last_online_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_online_at' => 'datetime'];
    }

    public function isOnline(): bool
    {
        return $this->last_online_at &&
               $this->last_online_at->gt(now()->subMinutes(5));
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function sentMessages()
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(ChatMessage::class, 'receiver_id');
    }

    public function latestChatMessage()
    {
        return $this->hasOne(ChatMessage::class, 'sender_id')
            ->orWhere('receiver_id', $this->id)
            ->latest('created_at');
    }

    public function getLatestMessageForSidebarAttribute()
    {
        $message = $this->latestChatMessage()->first();

        if (! $message) {
            return null;
        }

        return (object) [
            'message' => Str::words($message->message, 3, '...'),
            'created_at' => $message->created_at,
            'original_message' => $message->message,
        ];
    }

    // --- Friendships ---

    public function friendshipsAsUser()
    {
        return $this->hasMany(Friendship::class, 'user_id');
    }

    public function friendshipsAsFriend()
    {
        return $this->hasMany(Friendship::class, 'friend_id');
    }

    /**
     * Users that are accepted friends (either direction).
     */
    public function friends()
    {
        $id = $this->id;

        return User::where(function ($q) use ($id) {
            $q->whereHas('friendshipsAsUser', fn ($q) => $q->where('friend_id', $id)->accepted())
                ->orWhereHas('friendshipsAsFriend', fn ($q) => $q->where('user_id', $id)->accepted());
        })->where('id', '!=', $id);
    }

    /**
     * Friend requests received (pending) — others want to be friends with me.
     */
    public function receivedFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'receiver_id');
    }

    /**
     * Friend requests sent — I requested them.
     */
    public function sentFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'sender_id');
    }

    public function pendingFriendRequestsReceived()
    {
        return $this->receivedFriendRequests()->pending()->with('sender');
    }

    public function pendingFriendRequestsSent()
    {
        return $this->sentFriendRequests()->pending()->with('receiver');
    }

    public function isFriendWith(User $user): bool
    {
        if ($user->id === $this->id) {
            return false;
        }

        return Friendship::where(function ($q) use ($user) {
            $q->where('user_id', $this->id)->where('friend_id', $user->id);
        })->orWhere(function ($q) use ($user) {
            $q->where('user_id', $user->id)->where('friend_id', $this->id);
        })->accepted()->exists();
    }

    public function canMessage(User $user): bool
    {
        return $this->isFriendWith($user);
    }

    public function hasPendingRequestTo(User $user): bool
    {
        return $this->sentFriendRequests()->pending()->where('receiver_id', $user->id)->exists();
    }

    public function hasPendingRequestFrom(User $user): bool
    {
        return $this->receivedFriendRequests()->pending()->where('sender_id', $user->id)->exists();
    }
}
