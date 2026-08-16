# QuickBlox Chat Module

A complete, reusable Laravel-based chat module integrated with QuickBlox for real-time messaging.

## Features

- ✅ User Registration & Authentication
- ✅ QuickBlox Integration
- ✅ One-to-One Private Chat
- ✅ Group Chat
- ✅ Real-time Messaging via WebSockets
- ✅ Message History
- ✅ Clean, Responsive UI
- ✅ Reusable Service Classes

## Requirements

- PHP 8.2+
- Laravel 12+
- SQLite/MySQL Database
- QuickBlox Account

## Installation & Setup

### 1. QuickBlox Setup

1. Create a QuickBlox account at [https://quickblox.com](https://quickblox.com)
2. Create a new application
3. Get your credentials:
   - Application ID
   - Authorization Key
   - Authorization Secret
   - Account Key

### 2. Environment Configuration

Update your `.env` file with QuickBlox credentials:

```env
# QuickBlox Configuration
QB_APP_ID=your_app_id_here
QB_AUTH_KEY=your_auth_key_here
QB_AUTH_SECRET=your_auth_secret_here
QB_ACCOUNT_KEY=your_account_key_here
QB_API_ENDPOINT=https://api.quickblox.com
QB_CHAT_ENDPOINT=wss://chat.quickblox.com
```

### 3. Database Setup

```bash
# Run migrations
php artisan migrate

# Seed sample users (optional)
php artisan db:seed
```

### 4. Start the Application

```bash
php artisan serve
```

Visit `http://localhost:8000` to access the chat application.

## Sample Users

The seeder creates these test users (password: `password123`):

- alice@example.com - Alice Johnson
- bob@example.com - Bob Smith  
- charlie@example.com - Charlie Brown
- diana@example.com - Diana Prince

## Usage

1. **Register/Login**: Create an account or login with sample users
2. **Start Private Chat**: Select a user from the sidebar and click "Start Private Chat"
3. **Create Group Chat**: Enter group name, select multiple users, and click "Create Group Chat"
4. **Send Messages**: Type in the message input and press Enter or click Send
5. **Real-time Updates**: Messages appear instantly for all participants

## Architecture

### Models

- **User**: Extended with QuickBlox fields (`qb_id`, `qb_password`, `qb_token`)
- **Dialog**: Represents chat conversations (private/group)
- **Message**: Individual chat messages

### Services

- **QuickBloxService**: Handles all QuickBlox API interactions
  - User creation/authentication
  - Dialog management
  - Message sending/receiving
  - Session management

### Controllers

- **AuthController**: User registration, login, QuickBlox sync
- **ChatController**: Dialog creation, message handling

## API Endpoints

### Authentication
- `GET /login` - Login form
- `POST /login` - Process login
- `GET /register` - Registration form
- `POST /register` - Process registration
- `POST /logout` - Logout

### Chat
- `GET /chat` - Main chat interface
- `POST /chat/dialog/private` - Create private dialog
- `POST /chat/dialog/group` - Create group dialog
- `GET /chat/dialog/{id}` - View dialog
- `POST /chat/dialog/{id}/message` - Send message
- `GET /chat/dialog/{id}/messages` - Get messages

## Integration Guide

To integrate this module into an existing Laravel project:

### 1. Copy Files

```bash
# Copy service classes
cp -r app/Services/* your-project/app/Services/

# Copy models (merge with existing)
cp app/Models/Dialog.php your-project/app/Models/
cp app/Models/Message.php your-project/app/Models/

# Copy controllers
cp -r app/Http/Controllers/ChatController.php your-project/app/Http/Controllers/
# Merge AuthController methods into your existing auth controller

# Copy views
cp -r resources/views/chat your-project/resources/views/

# Copy config
cp config/quickblox.php your-project/config/

# Copy migrations
cp database/migrations/*quickblox* your-project/database/migrations/
cp database/migrations/*dialogs* your-project/database/migrations/
cp database/migrations/*messages* your-project/database/migrations/
```

### 2. Update User Model

Add these fields to your existing User model:

```php
protected $fillable = [
    // ... existing fields
    'qb_id',
    'qb_password', 
    'qb_token',
    'qb_token_expires_at',
];

protected function casts(): array
{
    return [
        // ... existing casts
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

public function dialogs()
{
    return $this->belongsToMany(Dialog::class, 'dialog_occupants', 'user_id', 'dialog_id');
}

public function sentMessages()
{
    return $this->hasMany(Message::class, 'sender_id', 'qb_id');
}
```

### 3. Add Routes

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

### 4. Update Layout

Add QuickBlox SDK to your main layout:

```html
<script src="https://unpkg.com/quickblox/quickblox.min.js"></script>
<script>
    @auth
    const QB_CONFIG = {
        appId: '{{ config("quickblox.app_id") }}',
        authKey: '{{ config("quickblox.auth_key") }}',
        authSecret: '{{ config("quickblox.auth_secret") }}',
        chatEndpoint: '{{ config("quickblox.chat_endpoint") }}',
        userToken: '{{ auth()->user()->qb_token }}',
        userId: {{ auth()->user()->qb_id }},
        userLogin: '{{ auth()->user()->email }}'
    };
    @endauth
</script>
```

### 5. Run Migrations

```bash
php artisan migrate
```

## Customization

### Styling
- The UI uses Tailwind CSS classes
- Modify `resources/views/chat/*` files to match your design
- Update CSS classes in the Blade templates

### QuickBlox Configuration
- Modify `app/Services/QuickBloxService.php` for custom API interactions
- Add new methods for additional QuickBlox features

### Database Schema
- Extend models with additional fields as needed
- Create new migrations for custom requirements

## Troubleshooting

### Common Issues

1. **QuickBlox Connection Errors**
   - Verify credentials in `.env` file
   - Check QuickBlox application status
   - Ensure proper network connectivity

2. **User Sync Issues**
   - Check QB user creation in logs
   - Verify email uniqueness
   - Ensure QB password generation

3. **Real-time Messages Not Working**
   - Check browser console for WebSocket errors
   - Verify QuickBlox chat endpoint
   - Ensure user session is valid

### Debug Mode

Enable Laravel debug mode in `.env`:
```env
APP_DEBUG=true
LOG_LEVEL=debug
```

Check logs in `storage/logs/laravel.log` for detailed error information.

## Security Considerations

- QuickBlox tokens expire after 2 hours - implement token refresh
- Validate user permissions before dialog access
- Sanitize message content to prevent XSS
- Implement rate limiting for message sending
- Use HTTPS in production

## License

This QuickBlox Chat Module is open-source software licensed under the MIT license.


DB::table('users')->where('email', 'alice@example.com')->update(['qb_id' => 141856588, 'qb_password' => 'password123']);

DB::table('users')->where('email', 'bob@example.com')->update(['qb_id' => 141856590, 'qb_password' => 'password123']);

DB::table('users')->where('email', 'alice@example.com')->update(['qb_id' => 141856593, 'qb_password' => 'password123']);

DB::table('users')->where('email', 'bob@example.com')->update(['qb_id' => 141856594, 'qb_password' => 'password123']);
