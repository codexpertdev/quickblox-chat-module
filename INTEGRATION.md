# QuickBlox Chat Module - Integration Guide

This guide explains how to integrate the QuickBlox Chat Module into your existing Laravel application.

## Prerequisites

- Existing Laravel 12+ application
- QuickBlox account and credentials
- Database access

## Step-by-Step Integration

### 1. Install Dependencies

Add to your `composer.json` if not already present:

```json
{
    "require": {
        "guzzlehttp/guzzle": "^7.0"
    }
}
```

Run: `composer install`

### 2. Copy Module Files

#### Services
```bash
mkdir -p app/Services
cp quickblox-chat-module/app/Services/QuickBloxService.php app/Services/
```

#### Models
```bash
cp quickblox-chat-module/app/Models/Dialog.php app/Models/
cp quickblox-chat-module/app/Models/Message.php app/Models/
```

#### Controllers
```bash
cp quickblox-chat-module/app/Http/Controllers/ChatController.php app/Http/Controllers/
```

#### Views
```bash
mkdir -p resources/views/chat
cp -r quickblox-chat-module/resources/views/chat/* resources/views/chat/
```

#### Configuration
```bash
cp quickblox-chat-module/config/quickblox.php config/
```

#### Migrations
```bash
cp quickblox-chat-module/database/migrations/*quickblox* database/migrations/
cp quickblox-chat-module/database/migrations/*dialogs* database/migrations/
cp quickblox-chat-module/database/migrations/*messages* database/migrations/
```

### 3. Update Environment Configuration

Add to your `.env` file:

```env
# QuickBlox Configuration
QB_APP_ID=your_app_id
QB_AUTH_KEY=your_auth_key
QB_AUTH_SECRET=your_auth_secret
QB_ACCOUNT_KEY=your_account_key
QB_API_ENDPOINT=https://api.quickblox.com
QB_CHAT_ENDPOINT=wss://chat.quickblox.com
```

### 4. Extend Your User Model

Add these properties and methods to your existing `app/Models/User.php`:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
// ... other imports

class User extends Authenticatable
{
    protected $fillable = [
        // ... your existing fields
        'qb_id',
        'qb_password',
        'qb_token',
        'qb_token_expires_at',
    ];

    protected function casts(): array
    {
        return [
            // ... your existing casts
            'qb_token_expires_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($user) {
            if (!$user->qb_password) {
                $user->qb_password = 'qb_' . str_replace(['@', '.'], '_', $user->email) . '_' . rand(1000, 9999);
            }
        });
    }

    // Chat-related relationships
    public function dialogs()
    {
        return $this->belongsToMany(Dialog::class, 'dialog_occupants', 'user_id', 'dialog_id');
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id', 'qb_id');
    }
}
```

### 5. Update Your Authentication Controller

Add these methods to your existing authentication controller or create a new one:

```php
use App\Services\QuickBloxService;

class YourAuthController extends Controller
{
    protected $qbService;

    public function __construct(QuickBloxService $qbService)
    {
        $this->qbService = $qbService;
    }

    // Add this to your login method after successful authentication
    protected function authenticated(Request $request, $user)
    {
        // Ensure user exists in QuickBlox
        if (!$user->qb_id) {
            $this->syncUserWithQuickBlox($user);
        }

        // Refresh QB token
        $this->refreshQuickBloxToken($user);
    }

    // Add this to your registration method after user creation
    protected function registered(Request $request, $user)
    {
        $this->syncUserWithQuickBlox($user);
    }

    protected function syncUserWithQuickBlox(User $user)
    {
        try {
            $qbUser = $this->qbService->createOrGetUser([
                'login' => $user->email,
                'email' => $user->email,
                'password' => $user->qb_password,
                'full_name' => $user->name
            ]);

            $user->update(['qb_id' => $qbUser['id']]);
            $this->refreshQuickBloxToken($user);
        } catch (\Exception $e) {
            \Log::error('Failed to sync user with QuickBlox: ' . $e->getMessage());
        }
    }

    protected function refreshQuickBloxToken(User $user)
    {
        try {
            $session = $this->qbService->createUserSession($user->email, $user->qb_password);
            
            $user->update([
                'qb_token' => $session['token'],
                'qb_token_expires_at' => now()->addHours(2)
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to refresh QB token: ' . $e->getMessage());
        }
    }
}
```

### 6. Add Routes

Add to your `routes/web.php`:

```php
use App\Http\Controllers\ChatController;

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/dialog/private', [ChatController::class, 'createPrivateDialog'])->name('chat.private');
    Route::post('/chat/dialog/group', [ChatController::class, 'createGroupDialog'])->name('chat.group');
    Route::get('/chat/dialog/{dialogId}', [ChatController::class, 'showDialog'])->name('chat.dialog');
    Route::post('/chat/dialog/{dialogId}/message', [ChatController::class, 'sendMessage'])->name('chat.send');
    Route::get('/chat/dialog/{dialogId}/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
});
```

### 7. Update Your Main Layout

Add QuickBlox SDK and configuration to your main layout template:

```html
<!DOCTYPE html>
<html>
<head>
    <!-- Your existing head content -->
    <script src="https://unpkg.com/axios/dist/axios.min.js"></script>
    <script src="https://unpkg.com/quickblox/quickblox.min.js"></script>
</head>
<body>
    <!-- Your existing body content -->

    <script>
        // Setup axios defaults
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // QuickBlox configuration
        @auth
        const QB_CONFIG = {
            appId: '{{ config("quickblox.app_id") }}',
            authKey: '{{ config("quickblox.auth_key") }}',
            authSecret: '{{ config("quickblox.auth_secret") }}',
            chatEndpoint: '{{ config("quickblox.chat_endpoint") }}',
            userToken: '{{ auth()->user()->qb_token }}',
            userId: {{ auth()->user()->qb_id ?? 0 }},
            userLogin: '{{ auth()->user()->email }}'
        };
        @endauth
    </script>
</body>
</html>
```

### 8. Run Database Migrations

```bash
php artisan migrate
```

### 9. Add Navigation Link

Add a chat link to your navigation:

```html
<a href="{{ route('chat.index') }}" class="nav-link">
    Chat
</a>
```

## Customization Options

### 1. Styling Integration

If you're using a different CSS framework, update the classes in:
- `resources/views/chat/index.blade.php`
- Update Tailwind classes to match your framework

### 2. Layout Integration

Modify `resources/views/chat/index.blade.php` to extend your existing layout:

```php
@extends('your.layout.name')

@section('your-content-section')
    <!-- Chat content here -->
@endsection
```

### 3. User Interface Customization

- Modify message display format in the JavaScript
- Add user avatars by updating the message display function
- Customize dialog list appearance
- Add typing indicators, read receipts, etc.

### 4. Additional Features

Extend the `QuickBloxService` class to add:
- File attachments
- Push notifications
- User presence indicators
- Message reactions
- Message search

## Testing Integration

1. **Create Test Users**: Use your existing user registration
2. **Test Private Chat**: 
   - Login as User A
   - Go to `/chat`
   - Start private chat with User B
   - Send messages
3. **Test Group Chat**:
   - Create group with multiple users
   - Send messages from different accounts
4. **Test Real-time**: Open chat in multiple browser tabs/windows

## Troubleshooting Integration

### Common Issues

1. **Routes Conflict**
   - Ensure route names don't conflict with existing routes
   - Use route prefixes if needed: `Route::prefix('chat')->group(...)`

2. **Model Conflicts**
   - If you have existing Dialog/Message models, rename them or use namespaces
   - Update relationships accordingly

3. **CSS Conflicts**
   - Tailwind classes might conflict with your existing styles
   - Use CSS scoping or update classes to match your framework

4. **JavaScript Conflicts**
   - Ensure jQuery/other libraries don't conflict
   - Use proper script loading order

### Debug Steps

1. Check Laravel logs: `tail -f storage/logs/laravel.log`
2. Check browser console for JavaScript errors
3. Verify QuickBlox credentials in `.env`
4. Test API endpoints individually using Postman/curl

## Production Considerations

1. **Environment Variables**: Ensure all QB credentials are set in production
2. **HTTPS**: QuickBlox requires HTTPS in production
3. **Token Refresh**: Implement automatic token refresh for long sessions
4. **Error Handling**: Add proper error handling for network issues
5. **Rate Limiting**: Implement rate limiting for message sending
6. **Monitoring**: Add logging for QuickBlox API calls

## Support

For integration issues:
1. Check the main README.md for general troubleshooting
2. Review QuickBlox documentation: https://docs.quickblox.com
3. Check Laravel documentation for framework-specific issues

## Migration from Standalone

If migrating from the standalone module:
1. Export existing chat data
2. Update user IDs to match your system
3. Import dialogs and messages
4. Update QB user mappings