# QuickBlox Setup Guide

This guide walks you through setting up a QuickBlox account and configuring your application.

## Step 1: Create QuickBlox Account

1. Go to [QuickBlox.com](https://quickblox.com)
2. Click "Sign Up" to create a free account
3. Verify your email address
4. Login to your QuickBlox dashboard

## Step 2: Create New Application

1. In the QuickBlox dashboard, click "Create new app"
2. Fill in application details:
   - **App name**: Your chat application name
   - **App type**: Choose "Chat" or "Universal"
   - **Platform**: Web
3. Click "Create"

## Step 3: Get Application Credentials

After creating your app, you'll see the credentials page. Copy these values:

### Application Credentials
- **Application ID**: A numeric ID (e.g., 12345)
- **Authorization Key**: Starts with "ak_" (e.g., ak_abc123...)
- **Authorization Secret**: Starts with "as_" (e.g., as_xyz789...)
- **Account Key**: Starts with "ack_" (e.g., ack_def456...)

### API Endpoints
- **API Endpoint**: `https://api.quickblox.com`
- **Chat Endpoint**: `wss://chat.quickblox.com`

## Step 4: Configure Your Laravel Application

Update your `.env` file with the credentials:

```env
# QuickBlox Configuration
QB_APP_ID=12345
QB_AUTH_KEY=ak_abc123def456ghi789
QB_AUTH_SECRET=as_xyz789abc123def456
QB_ACCOUNT_KEY=ack_def456ghi789jkl012
QB_API_ENDPOINT=https://api.quickblox.com
QB_CHAT_ENDPOINT=wss://chat.quickblox.com
```

## Step 5: Test Configuration

You can test your configuration by running this simple test:

```php
// Create a test route in routes/web.php
Route::get('/test-qb', function() {
    $qbService = new \App\Services\QuickBloxService();
    
    try {
        $token = $qbService->createApplicationSession();
        return "QuickBlox connection successful! Token: " . substr($token, 0, 20) . "...";
    } catch (\Exception $e) {
        return "QuickBlox connection failed: " . $e->getMessage();
    }
});
```

Visit `/test-qb` in your browser. You should see a success message.

## Step 6: QuickBlox Dashboard Features

### Users Management
- View all registered users
- Monitor user sessions
- Manage user permissions

### Chat Analytics
- Message statistics
- Active users count
- Dialog analytics

### Settings
- Configure push notifications
- Set up webhooks
- Manage API access

## Step 7: Production Setup

### Domain Configuration
1. In QuickBlox dashboard, go to "Settings" > "General"
2. Add your production domain to "Authorized domains"
3. Enable HTTPS (required for production)

### Push Notifications (Optional)
1. Go to "Settings" > "Push Notifications"
2. Configure for iOS/Android if needed
3. Upload certificates/keys

### Webhooks (Optional)
1. Go to "Settings" > "Webhooks"
2. Configure endpoints for chat events
3. Set up authentication

## Common QuickBlox Limits

### Free Plan Limits
- **Users**: 100 users
- **API Calls**: 10,000 per month
- **Storage**: 1 GB
- **Bandwidth**: 1 GB per month

### Paid Plan Benefits
- Unlimited users
- Higher API limits
- Priority support
- Advanced analytics

## Security Best Practices

### 1. Credential Security
- Never commit credentials to version control
- Use environment variables
- Rotate secrets regularly

### 2. User Authentication
- Implement proper user validation
- Use secure password policies
- Enable two-factor authentication

### 3. API Security
- Implement rate limiting
- Validate all inputs
- Use HTTPS in production

## Troubleshooting

### Common Issues

#### 1. Invalid Credentials Error
```
Error: Unauthorized (401)
```
**Solution**: Double-check your QB credentials in `.env`

#### 2. Domain Not Authorized
```
Error: Forbidden (403) - Domain not authorized
```
**Solution**: Add your domain to QuickBlox dashboard settings

#### 3. SSL Certificate Error
```
Error: SSL certificate problem
```
**Solution**: Ensure HTTPS is properly configured

#### 4. Rate Limit Exceeded
```
Error: Too Many Requests (429)
```
**Solution**: Implement request throttling or upgrade plan

### Debug Mode

Enable debug logging in QuickBlox service:

```php
// In QuickBloxService.php constructor
$this->client = new Client([
    'base_uri' => $this->apiBase, 
    'timeout' => 15,
    'debug' => config('app.debug') // Add this line
]);
```

### Testing API Calls

Use curl to test API directly:

```bash
# Test application session creation
curl -X POST https://api.quickblox.com/session.json \
  -H "Content-Type: application/json" \
  -d '{
    "application_id": "YOUR_APP_ID",
    "auth_key": "YOUR_AUTH_KEY",
    "timestamp": 1234567890,
    "nonce": 123456,
    "signature": "calculated_signature"
  }'
```

## QuickBlox Documentation

- **Main Docs**: https://docs.quickblox.com
- **Chat API**: https://docs.quickblox.com/docs/js-chat-sample
- **REST API**: https://docs.quickblox.com/docs/rest-api-introduction
- **JavaScript SDK**: https://docs.quickblox.com/docs/js-quick-start

## Support Resources

### QuickBlox Support
- **Help Center**: https://help.quickblox.com
- **Community Forum**: https://stackoverflow.com/questions/tagged/quickblox
- **Email Support**: Available for paid plans

### Status Page
- **Service Status**: https://status.quickblox.com
- Monitor for outages and maintenance

## Migration from Other Platforms

### From Firebase
- Export user data and chat history
- Map Firebase user IDs to QuickBlox
- Update client-side SDK calls

### From Socket.io
- Replace WebSocket connections with QuickBlox chat
- Update message format and handling
- Migrate user authentication

### From Pusher
- Replace Pusher channels with QuickBlox dialogs
- Update real-time event handling
- Migrate presence indicators

## Advanced Configuration

### Custom User Fields
```javascript
// Add custom fields to QB users
const userData = {
    login: user.email,
    email: user.email,
    password: user.qb_password,
    full_name: user.name,
    custom_data: JSON.stringify({
        avatar_url: user.avatar,
        department: user.department
    })
};
```

### Message Attachments
```javascript
// Enable file attachments
const messageWithAttachment = {
    type: 'chat',
    body: 'Check out this file!',
    extension: {
        save_to_history: 1,
        dialog_id: dialogId,
        attachments: [{
            type: 'image',
            url: 'https://example.com/image.jpg'
        }]
    }
};
```

### Push Notifications
```php
// Configure push notifications in QuickBloxService
public function sendPushNotification($userIds, $message) {
    $payload = [
        'notification_type' => 'push',
        'user' => ['ids' => $userIds],
        'environment' => config('app.env') === 'production' ? 'production' : 'development',
        'message' => $message
    ];
    
    return $this->client->post('/messages.json', [
        'json' => $payload,
        'headers' => ['QB-Token' => $this->getApplicationToken()]
    ]);
}
```