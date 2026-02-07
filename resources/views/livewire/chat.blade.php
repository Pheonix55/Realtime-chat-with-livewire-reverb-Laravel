<div class="flex h-[90vh] bg-[#262626] text-gray-200">

    <!-- LEFT: CHAT LIST (Friends only) -->
    <aside class="w-80 border-r border-[#2a3942] flex flex-col">

        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-[#2a3942]">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-lg">Chats</span>
                @php
                    $totalUnreadUsers = collect($chatUnreadCounters)->filter(fn($count) => $count > 0)->count();
                @endphp
                @if ($totalUnreadUsers > 0)
                    <span
                        class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium rounded-full bg-[#00a884] text-white">
                        {{ $totalUnreadUsers }}
                    </span>
                @endif

                @if (!$showAddFriend && $pendingFriendRequests && $pendingFriendRequests->count() > 0)
                    <span
                        class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium rounded-full bg-[#00a884] text-white"
                        title="{{ $pendingFriendRequests->count() }} friend request(s)">
                        {{ $pendingFriendRequests->count() }}
                    </span>
                @endif
            </div>
            @if (!$showAddFriend)
                <button type="button" wire:click="openAddFriend" class="text-gray-400 hover:text-white" title="Add friend">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                    </svg>
                </button>
            @else
                <button type="button" wire:click="closeAddFriend" class="text-gray-400 hover:text-white"
                    title="Back to chats">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif
        </div>

        @if ($showAddFriend)
            <!-- Add friend: search and results -->
            <div class="p-3 border-b border-[#2a3942]">
                <input type="text" wire:model.live.debounce.200ms="addFriendSearch" placeholder="Search by name or email"
                    class="w-full text-sm px-4 py-2 rounded-lg bg-[#2a3942] outline-none placeholder-gray-400 focus:ring-2 focus:ring-[#00a884]">
            </div>
            <div class="flex-1 overflow-y-auto p-2 space-y-1">
                @forelse ($addFriendResults ?? [] as $user)
                    <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#2e2e2e]">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/' . ($user->avatar ?? 'default-avatar.png')) }}"
                                class="w-10 h-10 rounded-full object-cover">
                            <div>
                                <div class="font-medium">{{ $user->name }}</div>
                                <div class="text-xs text-gray-400">{{ $user->email }}</div>
                            </div>
                        </div>
                        <button type="button" wire:click="sendFriendRequest({{ $user->id }})"
                            class="text-sm px-3 py-1.5 rounded-full bg-[#00a884] hover:bg-[#029e7a] text-white">
                            Add
                        </button>
                    </div>
                @empty
                    <div class="p-4 text-center text-gray-400 text-sm">
                        @if ($addFriendSearch !== '')
                            No users found. Try a different search.
                        @else
                            Type a name or email to find people to add.
                        @endif
                    </div>
                @endforelse
            </div>
        @else
            <!-- Friend requests (pending received) -->
            @if ($pendingFriendRequests && $pendingFriendRequests->isNotEmpty())
                <div class="px-3 pt-2 pb-1">
                    <div class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-2">Friend requests</div>
                    @foreach ($pendingFriendRequests as $request)
                        <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-[#2e2e2e] mb-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <img src="{{ asset('storage/' . ($request->sender->avatar ?? 'default-avatar.png')) }}"
                                    class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                <span class="text-sm font-medium truncate">{{ $request->sender->name }}</span>
                            </div>
                            <div class="flex items-center gap-1 flex-shrink-0">
                                <button type="button" wire:click="acceptFriendRequest({{ $request->id }})"
                                    class="text-xs px-2 py-1 rounded bg-[#00a884] hover:bg-[#029e7a] text-white">Accept</button>
                                <button type="button" wire:click="declineFriendRequest({{ $request->id }})"
                                    class="text-xs px-2 py-1 rounded bg-[#3a3a3a] hover:bg-[#4a4a4a] text-gray-300">Decline</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Chat List (friends; scroll to bottom loads more) -->
            <div id="users-scroll-container" class="flex-1 overflow-y-auto space-y-1 p-2">
                @foreach ($users as $user)
                    <div wire:click="selectUser({{ $user->id }})"
                        class="chat_item flex items-center px-4 py-3 cursor-pointer gap-3 
                                                                                                                                                        {{ $selectedUser && $selectedUser->id === $user->id ? 'bg-[#2e2e2e] font-semibold rounded-xl' : '' }}">
                        <img src="{{ asset('storage/' . ($user->avatar ?? 'default-avatar.png')) }}"
                            class="w-10 h-10 rounded-full object-cover">
                        <div class="ml-3 flex-1">
                            <div class="flex justify-between">
                                <span class="font-medium">{{ $user->name }}</span>
                                <span class="text-xs text-gray-400">
                                    {{ $user->latestChatMessage?->created_at?->diffForHumans() }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-sm text-gray-400 truncate flex-1">
                                    {{ $user->latestChatMessage?->message }}
                                </div>
                                @if (isset($chatUnreadCounters[$user->id]) && $chatUnreadCounters[$user->id] > 0)
                                    <span
                                        class="ml-2 inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium rounded-full bg-[#00a884] text-white">
                                        {{ $chatUnreadCounters[$user->id] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                @if ($users->isEmpty())
                    <div class="p-4 text-center text-gray-400 text-sm">
                        No friends yet. Add friends to start chatting.
                    </div>
                @endif
                @if ($hasMoreUsers)
                    @if ($loadingUsers)
                        <div class="py-3 text-center text-gray-400 text-sm">Loading...</div>
                    @else
                        <div x-data x-intersect:enter="$wire.loadMoreUsers()" class="h-2" aria-hidden="true"></div>
                    @endif
                @endif
            </div>
        @endif
    </aside>

    <!-- RIGHT: CHAT AREA -->
    <main class="flex-1 flex flex-col">

        <!-- Top bar (same style as left): title + friend requests button with counter -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-[#2a3942]">
            <div class="flex items-center gap-3 min-w-0">
                @if ($selectedUser)
                    <img src="{{ asset('storage/' . ($selectedUser->avatar ?? 'default-avatar.png')) }}"
                        class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                    <div class="min-w-0">
                        <div class="font-medium truncate">{{ $selectedUser->name }}</div>
                        @if ($selectedUser->isOnline())
                            <div class="text-sm text-gray-400">online</div>
                        @else
                            <div class="text-sm text-gray-400">last seen
                                {{ $selectedUser->last_online_at ? $selectedUser->last_online_at->diffForHumans() : '-' }}
                            </div>
                        @endif
                    </div>
                @else
                    <span class="font-semibold text-lg text-gray-300">Messages</span>
                @endif
            </div>
            <button type="button"
                class="flex items-center gap-2 px-3 py-2 rounded-lg bg-[#2a3942] hover:bg-[#3a4a52] text-gray-200 transition-colors"
                title="Friend requests">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span class="text-sm font-medium">Requests</span>
                @if ($pendingFriendRequests && $pendingFriendRequests->count() > 0)
                    <span
                        class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-medium rounded-full bg-[#00a884] text-white">
                        {{ $pendingFriendRequests->count() }}
                    </span>
                @endif
            </button>
        </div>

        <!-- Messages -->
        <div class="flex-1 p-4 overflow-y-auto space-y-3" id="messages-container">
            @if (!$selectedUser)
                <div class="h-full flex items-center justify-center text-gray-400">
                    Select a chat to start messaging.
                </div>
            @elseif ($messages && $messages->count())
                @foreach ($messages as $message)
                    <div class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}"
                        id="message-{{ $message->id }}">
                        <div class="flex flex-col max-w-md p-3 shadow
                                                                                                                                            {{ $message->sender_id === auth()->id()
                    ? 'bg-[#005c4b] text-white rounded-tr-2xl rounded-tl-2xl rounded-bl-2xl'
                    : 'bg-[#202c33] text-gray-200 rounded-tr-2xl rounded-tl-2xl rounded-br-2xl' }}">
                            @if ($message->image_path)
                                <div class="mb-1 overflow-hidden rounded-lg">
                                    <img src="{{ Str::startsWith($message->image_path, ['http://', 'https://']) ? $message->image_path : asset('storage/' . $message->image_path) }}"
                                        class="max-w-xs max-h-64 object-cover cursor-pointer hover:opacity-90"
                                        @click="$dispatch('open-image-preview', { src: $el.src })">
                                </div>
                            @endif
                            <span class="break-words">{{ $message->message }}</span>
                            <span class="text-xs text-gray-400 self-end mt-1">
                                {{ \Carbon\Carbon::parse($message->created_at)->format('H:i') }}
                            </span>
                            <span class="text-xs text-gray-400 self-end mt-1 tick" id="tick-{{ $message->id }}">
                                @if ($message->sender_id === auth()->id())
                                    @if ($message->read_at)
                                        ✓✓
                                    @elseif($message->delivered_at)
                                        ✓✓
                                    @else
                                        ✓
                                    @endif
                                @endif
                            </span>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="h-full flex items-center justify-center text-gray-400">
                    No messages yet. Say hello.
                </div>
            @endif
        </div>
        <div id="typing-indicator" class="px-4 pb-2 text-xs text-gray-400 italic"></div>
        <!-- Message Input (only when a friend is selected) -->
        @if ($selectedUser)
            <form wire:submit.prevent="sendMessage" class="px-4 py-3 border-t border-[#2a3942]" x-data="{ 
                          showEmoji: false,
                          showGif: false,
                          gifs: [],
                          searchGif: '',
                          loadingGifs: false,

                          insertEmoji(event) {
                              const input = document.getElementById('chatInput');
                              const start = input.selectionStart;
                              const end = input.selectionEnd;
                              const text = input.value;
                              const emoji = event.detail.unicode;

                              input.value = text.slice(0, start) + emoji + text.slice(end);
                              input.dispatchEvent(new Event('input'));

                              setTimeout(() => {
                                  input.focus();
                                  input.setSelectionRange(start + emoji.length, start + emoji.length);
                              }, 0);
                          },

                          async loadGifs() {
                               this.loadingGifs = true;
                               let url = `https://g.tenor.com/v1/trending?key=LIVDSRZULELA&limit=20`;
                               if (this.searchGif.length > 0) {
                                   url = `https://g.tenor.com/v1/search?q=${this.searchGif}&key=LIVDSRZULELA&limit=20`;
                               }

                               try {
                                   const response = await fetch(url);
                                   const data = await response.json();
                                   this.gifs = data.results;
                               } catch (e) {
                                   console.error('Failed to load GIFs', e);
                               } finally {
                                   this.loadingGifs = false;
                               }
                          },

                          init() {
                              this.$watch('showGif', value => {
                                  if (value && this.gifs.length === 0) {
                                      this.loadGifs();
                                  }
                              });
                              this.$watch('searchGif', () => {
                                  // Debounce handled by x-model.debounce ideally, but here simple watch
                                  // We'll use a timeout manually if needed or rely on user pressing enter or button
                                  this.loadGifs();
                              });
                          },

                          sendGif(gifUrl) {
                              @this.sendGif(gifUrl);
                              this.showGif = false;
                          }
                      }">
                <div class="flex items-center gap-3 relative">
                    <!-- Emoji Picker -->
                    <div x-show="showEmoji" x-cloak @click.outside="showEmoji = false"
                        class="absolute bottom-16 left-0 z-50 rounded-lg overflow-hidden shadow-2xl"
                        style="box-shadow: 0 -4px 20px rgba(0,0,0,0.3);">
                        <emoji-picker class="dark"
                            style="--background: #1f2c34; --border-color: #2a3942; --input-border-color: #2a3942; --input-font-color: #e9edef; --text-color: #e9edef; --indicator-color: #00a884; --button-hover-background: #2a3942;"
                            @emoji-click="insertEmoji($event)"></emoji-picker>
                    </div>

                    <!-- GIF Picker -->
                    <div x-show="showGif" x-cloak @click.outside="showGif = false"
                        class="absolute bottom-16 left-0 z-50 w-80 h-96 bg-[#1f2c34] rounded-lg overflow-hidden shadow-2xl flex flex-col"
                        style="box-shadow: 0 -4px 20px rgba(0,0,0,0.3);">
                        <!-- Search Bar -->
                        <div class="p-2 border-b border-[#2a3942]">
                            <input x-model.debounce.500ms="searchGif" type="text" placeholder="Search GIFs..."
                                class="w-full bg-[#2a3942] text-white text-sm rounded px-3 py-2 outline-none focus:ring-1 focus:ring-[#00a884]">
                        </div>
                        <!-- GIF Grid -->
                        <div class="flex-1 overflow-y-auto p-2 grid grid-cols-2 gap-2">
                            <template x-if="loadingGifs">
                                <div class="col-span-2 text-center text-gray-400 py-4">Loading...</div>
                            </template>
                            <template x-for="gif in gifs" :key="gif.id">
                                <div @click="sendGif(gif.media[0].gif.url)"
                                    class="cursor-pointer hover:opacity-80 transition-opacity">
                                    <img :src="gif.media[0].tinygif.url" class="w-full h-auto rounded object-cover">
                                </div>
                            </template>
                        </div>
                        <div class="p-1 text-center text-[10px] text-gray-500 bg-[#1f2c34]">Powered by Tenor</div>
                    </div>

                    <button type="button" @click="showEmoji = !showEmoji; showGif = false"
                        class="text-gray-400 hover:text-white transition-colors p-1" title="Emoji">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </button>

                    <button type="button" @click="showGif = !showGif; showEmoji = false"
                        class="text-gray-400 hover:text-white transition-colors p-1" title="GIF">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </button>

                    <button type="button" onclick="document.getElementById('imageInput').click()"
                        class="text-gray-400 hover:text-white transition-colors p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                    </button>
                    <input type="file" id="imageInput" wire:model="image" class="hidden" accept="image/*">
                    <input id="chatInput" wire:model.live="newMessage" type="text" placeholder="Type a message"
                        class="flex-1 bg-[#2a3942] px-4 py-2 rounded-full outline-none text-sm placeholder-gray-400 focus:ring-2 focus:ring-[#00a884] text-white">
                    <button type="submit" class="bg-[#00a884] hover:bg-[#029e7a] p-3 rounded-full">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M2 21l21-9L2 3v7l15 2-15 2v7z" />
                        </svg>
                    </button>
                </div>
            </form>
        @endif

    </main>
    @if ($showFriendRequestsModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="bg-[#111b21] p-6 rounded-lg shadow-lg max-w-md w-full">
                <h2 class="text-xl font-bold mb-4">Friend Requests</h2>
                @if ($pendingFriendRequests && $pendingFriendRequests->count() > 0)
                    @foreach ($pendingFriendRequests as $request)
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('storage/' . ($request->user->avatar ?? 'default-avatar.png')) }}"
                                    class="w-10 h-10 rounded-full object-cover">
                                <div>
                                    <div class="font-semibold">{{ $request->user->name }}</div>
                                    <div class="text-sm text-gray-400">{{ $request->user->email }}</div>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button wire:click="acceptFriendRequest({{ $request->id }})"
                                    class="px-3 py-1 bg-[#00a884] hover:bg-[#029e7a] rounded-full text-sm">Accept</button>
                                <button wire:click="rejectFriendRequest({{ $request->id }})"
                                    class="px-3 py-1 bg-red-500 hover:bg-red-600 rounded-full text-sm">Reject</button>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-gray-400">No friend requests.</div>
                @endif
            </div>
        </div>
    @endif

    <!-- Image Preview Modal -->
    @if ($image)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/90 backdrop-blur-sm p-4">
            <div class="flex flex-col w-full max-w-3xl h-[80vh] bg-[#111b21] rounded-xl overflow-hidden shadow-2xl">
                <!-- Header -->
                <div class="flex items-center justify-between px-4 py-3 bg-[#202c33]">
                    <h3 class="text-white font-medium">Send Image</h3>
                    <button wire:click="cancelImageUpload" class="text-gray-400 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                            </path>
                        </svg>
                    </button>
                </div>

                <!-- Image Preview -->
                <div class="flex-1 flex items-center justify-center p-4 bg-black/50 overflow-auto">
                    <img src="{{ $image->temporaryUrl() }}"
                        class="max-w-full max-h-full object-contain rounded-lg shadow-lg">
                </div>

                <!-- Footer / Input -->
                <div class="p-4 bg-[#202c33] flex gap-3 items-center">
                    <input wire:model="newMessage" wire:keydown.enter="sendMessage" type="text"
                        placeholder="Add a caption..."
                        class="flex-1 bg-[#2a3942] px-4 py-3 rounded-lg outline-none text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-[#00a884]">
                    <button wire:click="sendMessage"
                        class="p-3 bg-[#00a884] rounded-full hover:bg-[#029e7a] text-white shadow-lg transform active:scale-95 transition-all">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Shared Image Preview Modal -->
    <div x-data="{ 
            open: false, 
            src: '', 
            init() {
                window.addEventListener('open-image-preview', event => {
                    this.src = event.detail.src;
                    this.open = true;
                });
            },
            downloadImage() {
                const a = document.createElement('a');
                a.href = this.src;
                a.download = 'image.jpg'; // Ideally get filename from URL
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            },
            shareImage() {
               if (navigator.share) {
                   fetch(this.src)
                       .then(res => res.blob())
                       .then(blob => {
                           const file = new File([blob], 'image.jpg', { type: blob.type });
                           navigator.share({
                               files: [file],
                               title: 'Check out this image',
                           }).catch(console.error);
                       });
               } else {
                   alert('Web Share API not supported on this browser.');
               }
            }
         }"
         x-show="open" 
         x-cloak
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/95 backdrop-blur-md p-4">
        
        <!-- Close Button -->
        <button @click="open = false" class="absolute top-4 right-4 text-gray-400 hover:text-white z-50 p-2">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <!-- Image Container -->
        <div class="relative max-w-full max-h-full flex flex-col items-center justify-center">
            <img :src="src" class="max-w-full max-h-[80vh] object-contain rounded-lg shadow-2xl mb-6">
            
            <!-- Action Buttons -->
            <div class="flex gap-4">
                <button @click="downloadImage()" 
                    class="flex items-center gap-2 px-6 py-2 bg-[#202c33] hover:bg-[#00a884] text-white rounded-full transition-colors font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download
                </button>
                <button @click="shareImage()" 
                    class="flex items-center gap-2 px-6 py-2 bg-[#202c33] hover:bg-[#00a884] text-white rounded-full transition-colors font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                    </svg>
                    Share
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const authUserId = @json(Auth::user()->id);

    document.addEventListener('livewire:initialized', () => {
        const typingIndicator = document.getElementById('typing-indicator');
        const chatChannel = window.Echo.private(`chat.${authUserId}`);
        let typingTimeout = null;

        // When the LOCAL user is typing, notify the remote user
        Livewire.on('userTyping', (event) => {
            window.Echo.private(`chat.${event.selectedUserId}`).whisper('typing', {
                userId: event.userID,
                userName: event.userName
            });
        });

        // Listen once for remote typing events
        chatChannel.listenForWhisper('typing', (event) => {
            if (!typingIndicator) return;

            typingIndicator.innerText = `${event.userName} is typing...`;

            if (typingTimeout) {
                clearTimeout(typingTimeout);
            }

            typingTimeout = setTimeout(() => {
                typingIndicator.innerText = '';
            }, 2000);
        });

        // Read receipts
        window.Echo.private(`chatUpdateRead.${authUserId}`)
            .listen('.MessageRead', (e) => {
                markMessagesBlue(e.messageIds);
            });

        // Delivery receipts
        window.Echo.private(`chatUpdateDelivered.${authUserId}`)
            .listen('.MessageDelivered', (e) => {
                markMessagesDelivered(e.messageIds);
            });

        // Check undelivered messages when coming online
        window.addEventListener('online', () => {
            @this.checkUndeliveredMessages();
        });

        function markMessagesBlue(messageIds) {
            messageIds.forEach(id => {
                const tick = document.getElementById('tick-' + id);
                if (tick) {
                    tick.textContent = '✓✓';
                    tick.classList.remove('text-gray-500', 'text-gray-400');
                    tick.classList.add('text-blue-500');
                }
            });
        }

        function markMessagesDelivered(messageIds) {
            messageIds.forEach(id => {
                const tick = document.getElementById('tick-' + id);
                if (tick) {
                    // Only update if it's not already read (blue)
                    if (!tick.classList.contains('text-blue-500')) {
                        tick.textContent = '✓✓';
                        tick.classList.remove('text-gray-500');
                        tick.classList.add('text-gray-400');
            }
                }
            });
        }
    });
</script>
<script>
    window.addEventListener('scroll-to-bottom', () => {
        const container = document.getElementById('messages-container');
        container.scrollTop = container.scrollHeight;
    });
</script>
<script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>