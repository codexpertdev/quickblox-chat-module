<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Services\QuickBloxService;

class TestQuickBloxLogin extends Command
{
    protected $signature = 'qb:test-login {email}';
    protected $description = 'Test QuickBlox login for a user';

    public function handle(QuickBloxService $qb)
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User not found: {$email}");
            return 1;
        }

        $this->info("Testing login for: {$user->email}");
        $this->info("QB ID: {$user->qb_id}");
        $this->info("QB Password: {$user->qb_password}");

        try {
            // Test raw API call
            $nonce = random_int(100000, 999999);
            $timestamp = time();
            $appId = config('quickblox.app_id');
            $authKey = config('quickblox.auth_key');
            $authSecret = config('quickblox.auth_secret');
            
            $signatureString = "application_id={$appId}&auth_key={$authKey}&nonce={$nonce}&timestamp={$timestamp}";
            $signature = hash_hmac('sha1', $signatureString, $authSecret);

            $payload = [
                'application_id' => $appId,
                'auth_key' => $authKey,
                'timestamp' => $timestamp,
                'nonce' => $nonce,
                'signature' => $signature,
                'login' => $user->email,
                'password' => $user->qb_password,
            ];

            $client = new \GuzzleHttp\Client(['base_uri' => 'https://api.quickblox.com']);
            $response = $client->post('/session.json', [
                'json' => $payload,
                'headers' => ['Content-Type' => 'application/json']
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $this->info("Raw API Response:");
            $this->line(json_encode($data, JSON_PRETTY_PRINT));
            
            if (isset($data['session']['user_id']) && $data['session']['user_id'] > 0) {
                $this->info("✓ Login successful!");
                return 0;
            } else {
                $this->error("✗ user_id is 0 - Wrong password in QuickBlox");
                $this->warn("\nTrying common passwords...");
                
                $testPasswords = ['password123', 'password', 'Password123', 'Password123!', 'quickblox'];
                foreach ($testPasswords as $testPwd) {
                    $payload['password'] = $testPwd;
                    try {
                        $resp = $client->post('/session.json', ['json' => $payload]);
                        $testData = json_decode($resp->getBody()->getContents(), true);
                        if (isset($testData['session']['user_id']) && $testData['session']['user_id'] > 0) {
                            $this->info("✓ Found working password: {$testPwd}");
                            $this->warn("Update your seeder to use this password!");
                            return 0;
                        }
                    } catch (\Exception $e) {}
                }
                
                $this->error("\nNo working password found. Delete user from QB Dashboard and re-sync.");
                return 1;
            }
        } catch (\Exception $e) {
            $this->error("✗ Login failed: {$e->getMessage()}");
            return 1;
        }
    }
}
