<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Services\QuickBloxService;

class SyncUsersToQuickBlox extends Command
{
    protected $signature = 'qb:sync-users';
    protected $description = 'Create all users in QuickBlox';

    public function handle(QuickBloxService $qb)
    {
        $users = User::whereNull('qb_id')->get();
        
        if ($users->isEmpty()) {
            $this->info('All users already synced');
            return 0;
        }

        $this->info("Syncing {$users->count()} users...");

        foreach ($users as $user) {
            try {
                $qbUser = $qb->createOrGetUser([
                    'login' => $user->email,
                    'email' => $user->email,
                    'password' => $user->qb_password
                ]);
                
                $user->qb_id = $qbUser['id'];
                $user->save();
                
                $this->info("✓ {$user->email} (QB ID: {$qbUser['id']})");
            } catch (\Exception $e) {
                $this->error("✗ {$user->email}: {$e->getMessage()}");
                if (str_contains($e->getMessage(), 'password mismatch')) {
                    $this->warn("   → User exists in QuickBlox with different password. Delete from QB Dashboard first.");
                }
            }
        }

        $this->info("\nDone! Wait 60 seconds, then test with: php artisan qb:test-login alice@example.com");
        return 0;
    }
}
