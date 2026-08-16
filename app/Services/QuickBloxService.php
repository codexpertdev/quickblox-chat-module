<?php

namespace App\Services;

use GuzzleHttp\Client;
use Exception;
use App\Models\User;
use App\Models\Dialog;
use App\Models\Message;

class QuickBloxService
{
    protected Client $client;
    protected string $appId;
    protected string $authKey;
    protected string $authSecret;
    protected string $accountKey;
    protected string $apiBase = 'https://api.quickblox.com';

    public function __construct()
    {
        $this->client = new Client(['base_uri' => $this->apiBase, 'timeout' => 15]);
        $this->appId = config('quickblox.app_id');
        $this->authKey = config('quickblox.auth_key');
        $this->authSecret = config('quickblox.auth_secret');
        $this->accountKey = config('quickblox.account_key');
    }

    /**
     * Create QuickBlox application session
     */
    public function createApplicationSession(): string
    {
        $nonce = random_int(100000, 999999);
        $timestamp = time();
        $signatureString = "application_id={$this->appId}&auth_key={$this->authKey}&nonce={$nonce}&timestamp={$timestamp}";
        $signature = hash_hmac('sha1', $signatureString, $this->authSecret);

        $payload = [
            'application_id' => $this->appId,
            'auth_key' => $this->authKey,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature
        ];

        $response = $this->client->post('/session.json', [
            'json' => $payload,
            'headers' => ['Content-Type' => 'application/json']
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        if (!isset($data['session']['token'])) {
            throw new Exception('Failed to create application session');
        }

        return $data['session']['token'];
    }

    /**
     * Create QuickBlox user session
     */
    public function createUserSession(string $login, string $password): array
    {
        $nonce = random_int(100000, 999999);
        $timestamp = time();
        $signatureString = "application_id={$this->appId}&auth_key={$this->authKey}&nonce={$nonce}&timestamp={$timestamp}";
        $signature = hash_hmac('sha1', $signatureString, $this->authSecret);

        $payload = [
            'application_id' => $this->appId,
            'auth_key' => $this->authKey,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
            'login' => $login,
            'password' => $password,
        ];

        $response = $this->client->post('/session.json', [
            'json' => $payload,
            'headers' => ['Content-Type' => 'application/json']
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        if (!isset($data['session']['token'])) {
            throw new Exception('Failed to create user session');
        }

        // Note: user_id may be 0 for application tokens, which is acceptable for some operations
        return $data['session'];
    }

    /**
     * Create or get QuickBlox user
     */
    public function createOrGetUser(array $userData): array
    {
        if (!isset($userData['password']) || empty($userData['password'])) {
            throw new Exception('Password is required for QuickBlox user creation');
        }

        $appToken = $this->createApplicationSession();

        try {
            // Try to create user
            $response = $this->client->post('/users.json', [
                'json' => ['user' => $userData],
                'headers' => ['QB-Token' => $appToken]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            \Log::info('QB user created', ['user_id' => $data['user']['id']]);
            
            return $data['user'];
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            if ($e->getResponse()->getStatusCode() === 422) {
                $body = $e->getResponse()->getBody()->getContents();
                $error = json_decode($body, true);
                if (isset($error['errors']['email'])) {
                    throw new Exception('User already exists. Delete from QB Dashboard first.');
                }
            }
            throw $e;
        }
    }
    
    /**
     * Create user session using user ID and login
     */
    public function createUserSessionByUserId(int $userId, string $login, string $password): array
    {
        return $this->createUserSession($login, $password);
    }

    /**
     * Create dialog
     */
    public function createDialog(array $dialogParams, string $userToken): array
    {
        $response = $this->client->post('/chat/Dialog.json', [
            'json' => $dialogParams,
            'headers' => [
                'Content-Type' => 'application/json',
                'QB-Token' => $userToken
            ]
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        if (isset($data['errors'])) {
            throw new Exception('QuickBlox createDialog error: ' . json_encode($data['errors']));
        }

        return $data;
    }

    /**
     * Get dialogs for user
     */
    public function getDialogs(string $userToken): array
    {
        $response = $this->client->get('/chat/Dialog.json', [
            'headers' => ['QB-Token' => $userToken]
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        return $data['items'] ?? [];
    }

    /**
     * Send message
     */
    public function sendMessage(string $dialogId, string $message, string $userToken): array
    {
        $payload = [
            'chat_dialog_id' => $dialogId,
            'message' => $message,
            'send_to_chat' => 1
        ];

        $response = $this->client->post('/chat/Message.json', [
            'json' => $payload,
            'headers' => [
                'Content-Type' => 'application/json',
                'QB-Token' => $userToken
            ]
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        return $data;
    }

    /**
     * Get messages for dialog
     */
    public function getMessages(string $dialogId, string $userToken, int $limit = 50): array
    {
        $response = $this->client->get('/chat/Message.json', [
            'query' => [
                'chat_dialog_id' => $dialogId,
                'limit' => $limit,
                'sort_desc' => 'date_sent'
            ],
            'headers' => ['QB-Token' => $userToken]
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        return $data['items'] ?? [];
    }
}