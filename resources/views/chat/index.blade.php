@extends('layouts.app')

@section('title', 'Chat - QuickBlox Chat')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 h-screen max-h-screen">
    <!-- Sidebar -->
    <div class="lg:col-span-1 bg-white rounded-lg shadow-md p-4">
        <div class="mb-4">
            <h3 class="text-lg font-semibold mb-2">Start New Chat</h3>

            <!-- Create Private Chat -->
            <div class="mb-4">
                <h4 class="text-sm font-medium text-gray-700 mb-2">Private Chat</h4>
                <select id="userSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select a user...</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <button onclick="createPrivateChat()" class="w-full mt-2 bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                    Start Private Chat
                </button>
            </div>

            <!-- Create Group Chat -->
            <div class="mb-4">
                <h4 class="text-sm font-medium text-gray-700 mb-2">Group Chat</h4>
                <input type="text" id="groupName" placeholder="Group name..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-md mb-2">
                <div class="max-h-32 overflow-y-auto border border-gray-300 rounded-md p-2 mb-2">
                    @foreach($users as $user)
                        <label class="flex items-center mb-1">
                            <input type="checkbox" value="{{ $user->id }}" class="group-user mr-2">
                            <span class="text-sm">{{ $user->name }}</span>
                        </label>
                    @endforeach
                </div>
                <button onclick="createGroupChat()" class="w-full bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700">
                    Create Group Chat
                </button>
            </div>
        </div>

        <!-- Existing Dialogs -->
        <div>
            <h3 class="text-lg font-semibold mb-2">Your Chats</h3>
            <div id="dialogsList" class="space-y-2">
                @foreach($dialogs as $dialog)
                    <div class="dialog-item p-3 border border-gray-200 rounded-md cursor-pointer hover:bg-gray-50"
                         onclick="openDialog('{{ $dialog->qb_dialog_id }}')">
                        <div class="font-medium">{{ $dialog->name ?: 'Private Chat' }}</div>
                        @if($dialog->last_message)
                            <div class="text-sm text-gray-600 truncate">{{ $dialog->last_message }}</div>
                            <div class="text-xs text-gray-400">{{ $dialog->last_message_date_sent?->diffForHumans() }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Chat Area -->
    <div class="lg:col-span-2 bg-white rounded-lg shadow-md flex flex-col">
        <div id="chatHeader" class="p-4 border-b border-gray-200 hidden">
            <h3 id="chatTitle" class="text-lg font-semibold"></h3>
        </div>

        <div id="messagesContainer" class="flex-1 p-4 overflow-y-auto hidden">
            <div id="messagesList" class="space-y-3"></div>
        </div>

        <div id="messageInput" class="p-4 border-t border-gray-200 hidden">
            <div class="flex space-x-2">
                <input type="text" id="messageText" placeholder="Type your message..."
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                       onkeypress="handleKeyPress(event)">
                <button onclick="sendMessage()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    Send
                </button>
            </div>
        </div>

        <div id="welcomeMessage" class="flex-1 flex items-center justify-center text-gray-500">
            <div class="text-center">
                <h3 class="text-xl font-semibold mb-2">Welcome to QuickBlox Chat</h3>
                <p>Select a chat or start a new conversation</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentDialogId = null;
let qbChat = null;

const QB_CONFIG = {
    appId: '{{ config("quickblox.app_id") }}',
    authKey: '{{ config("quickblox.auth_key") }}',
    authSecret: '{{ config("quickblox.auth_secret") }}',
    accountKey: '{{ config("quickblox.account_key") }}',
    userId: {{ auth()->user()->qb_id ?? 'null' }},
    userEmail: '{{ auth()->user()->email }}',
    userName: '{{ auth()->user()->name }}',
    userPassword: '{{ auth()->user()->qb_password }}',
    laravelUserId: {{ auth()->user()->id }}
};
QB.init(QB_CONFIG.appId, QB_CONFIG.authKey, QB_CONFIG.authSecret, QB_CONFIG.accountKey);

function connectToChat() {
    if (typeof QB_CONFIG === 'undefined') return;
    const params = {
        userId: QB_CONFIG.userId,
        password: QB_CONFIG.userPassword
    };

    QB.chat.connect(params, function(error, roster) {
        if (error) {
            console.error('Chat connection error:', error);
        } else {
            console.log('Connected to QuickBlox chat');
            setupMessageListener();
        }
    });
}

// Setup message listener
function setupMessageListener() {
    QB.chat.onMessageListener = function(userId, message) {
        if (message.dialog_id === currentDialogId) {
            displayMessage({
                sender_id: userId,
                message: message.body,
                date_sent: new Date().toISOString(),
                sender: { name: 'User ' + userId }
            });
        }
    };
}

// Create private chat using QB JS SDK
async function createPrivateChat() {
    const userId = document.getElementById('userSelect').value;
    if (!userId) {
        alert('Please select a user');
        return;
    }

    // Get other user's info
    const userResponse = await axios.get(`/api/user/${userId}`);
    const otherUser = userResponse.data;
    
    let otherQbId = otherUser.qb_id;
    
    // Auto-create QB user if missing
    if (!otherQbId) {
        await new Promise((resolve, reject) => {
            QB.users.create({
                login: otherUser.email,
                password: otherUser.qb_password,
                email: otherUser.email,
                full_name: otherUser.name
            }, function(error, user) {
                if (error) {
                    reject(error);
                } else {
                    otherQbId = user.id;
                    axios.post('/api/save-qb-id', {
                        user_id: userId,
                        qb_id: user.id
                    }).then(resolve);
                }
            });
        });
    }

    // Create dialog using QB SDK
    QB.chat.dialog.create({
        type: 3,
        occupants_ids: [otherQbId]
    }, function(error, dialog) {
        if (error) {
            alert('Error: ' + JSON.stringify(error));
        } else {
            axios.post('/api/save-dialog', {
                dialog_id: dialog._id,
                type: 3,
                occupants: [QB_CONFIG.userId, otherQbId]
            }).then(() => location.reload());
        }
    });
}

// Create group chat
async function createGroupChat() {
    const groupName = document.getElementById('groupName').value;
    const selectedUsers = Array.from(document.querySelectorAll('.group-user:checked')).map(cb => cb.value);

    if (!groupName || selectedUsers.length === 0) {
        alert('Please enter group name and select users');
        return;
    }

    try {
        const response = await axios.post('/chat/dialog/group', {
            name: groupName,
            user_ids: selectedUsers
        });
        openDialog(response.data.dialog_id);
        location.reload(); // Refresh to show new dialog in list
    } catch (error) {
        alert('Error creating group chat: ' + error.response.data.error);
    }
}

// Open dialog
async function openDialog(dialogId) {
    currentDialogId = dialogId;

    // Show chat interface
    document.getElementById('welcomeMessage').classList.add('hidden');
    document.getElementById('chatHeader').classList.remove('hidden');
    document.getElementById('messagesContainer').classList.remove('hidden');
    document.getElementById('messageInput').classList.remove('hidden');

    // Load messages
    await loadMessages(dialogId);
}

// Load messages
async function loadMessages(dialogId) {
    try {
        const response = await axios.get(`/chat/dialog/${dialogId}/messages`);
        const messages = response.data;

        const messagesList = document.getElementById('messagesList');
        messagesList.innerHTML = '';

        messages.forEach(message => {
            displayMessage(message);
        });

        // Scroll to bottom
        document.getElementById('messagesContainer').scrollTop = document.getElementById('messagesContainer').scrollHeight;
    } catch (error) {
        console.error('Error loading messages:', error);
    }
}

// Display message
function displayMessage(message) {
    const messagesList = document.getElementById('messagesList');
    const isCurrentUser = typeof QB_CONFIG !== 'undefined' && message.sender_id == QB_CONFIG.userId;

    const messageDiv = document.createElement('div');
    messageDiv.className = `flex ${isCurrentUser ? 'justify-end' : 'justify-start'}`;

    messageDiv.innerHTML = `
        <div class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg ${isCurrentUser ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800'}">
            ${!isCurrentUser ? `<div class="text-xs font-semibold mb-1">${message.sender?.name || 'User'}</div>` : ''}
            <div>${message.message}</div>
            <div class="text-xs mt-1 ${isCurrentUser ? 'text-blue-100' : 'text-gray-500'}">
                ${new Date(message.date_sent).toLocaleTimeString()}
            </div>
        </div>
    `;

    messagesList.appendChild(messageDiv);
}

// Send message
async function sendMessage() {
    const messageText = document.getElementById('messageText').value.trim();
    if (!messageText || !currentDialogId) return;

    try {
        const response = await axios.post(`/chat/dialog/${currentDialogId}/message`, {
            message: messageText
        });

        // Clear input
        document.getElementById('messageText').value = '';

        // Display message immediately
        displayMessage(response.data.message);

        // Scroll to bottom
        document.getElementById('messagesContainer').scrollTop = document.getElementById('messagesContainer').scrollHeight;

        // Send via QuickBlox for real-time delivery
        if (QB.chat.isConnected) {
            const msg = {
                type: 'chat',
                body: messageText,
                extension: {
                    save_to_history: 1,
                    dialog_id: currentDialogId
                }
            };
            QB.chat.send(currentDialogId, msg);
        }
    } catch (error) {
        alert('Error sending message: ' + error.response.data.error);
    }
}

// Handle enter key press
function handleKeyPress(event) {
    if (event.key === 'Enter') {
        sendMessage();
    }
}

// Initialize chat connection when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Auto-create QB user if not exists
    if (!QB_CONFIG.userId) {
        QB.users.create({
            login: QB_CONFIG.userEmail,
            password: QB_CONFIG.userPassword,
            email: QB_CONFIG.userEmail,
            full_name: QB_CONFIG.userName
        }, function(error, user) {
            if (error) {
                console.error('QB user creation failed:', error);
            } else {
                axios.post('/api/save-qb-id', {
                    user_id: QB_CONFIG.laravelUserId,
                    qb_id: user.id
                }).then(() => location.reload());
            }
        });
    } else {
        connectToChat();
    }
});
</script>
@endpush
@endsection