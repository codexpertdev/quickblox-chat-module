<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Dialog;
use App\Models\Message;
use App\Services\QuickBloxService;

class ChatController extends Controller
{
    protected $qbService;

    public function __construct(QuickBloxService $qbService)
    {
        $this->qbService = $qbService;
    }

    public function index()
    {
        $user = auth()->user();
        $users = User::where('id', '!=', $user->id)->get();
        $dialogs = Dialog::whereJsonContains('occupants', $user->qb_id)
                        ->orderBy('last_message_date_sent', 'desc')
                        ->get();

        return view('chat.index', compact('users', 'dialogs'));
    }

    public function createPrivateDialog(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);
        
        $currentUser = auth()->user();
        $otherUser = User::findOrFail($request->user_id);

        // Ensure users exist in QuickBlox
        if (!$currentUser->qb_id) {
            $qbUser = $this->qbService->createOrGetUser([
                'login' => $currentUser->email,
                'email' => $currentUser->email,
                'password' => $currentUser->qb_password
            ]);
            $currentUser->qb_id = $qbUser['id'];
            $currentUser->save();
        }
        if (!$otherUser->qb_id) {
            $qbUser = $this->qbService->createOrGetUser([
                'login' => $otherUser->email,
                'email' => $otherUser->email,
                'password' => $otherUser->qb_password
            ]);
            $otherUser->qb_id = $qbUser['id'];
            $otherUser->save();
        }

        // Create session
        try {
            $session = $this->qbService->createUserSessionByUserId(
                $currentUser->qb_id,
                $currentUser->email,
                $currentUser->qb_password
            );
            $userToken = $session['token'];
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create session: ' . $e->getMessage()], 500);
        }
        
        $currentUser->update([
            'qb_token' => $userToken,
            'qb_token_expires_at' => now()->addHours(2)
        ]);

        // Check if dialog already exists
        $occupants = [$currentUser->qb_id, $otherUser->qb_id];
        sort($occupants);

        $existingDialog = Dialog::where('type', 3)
            ->get()
            ->filter(function ($dialog) use ($occupants) {
                $dialogOccupants = $dialog->occupants;
                sort($dialogOccupants);
                return $dialogOccupants === $occupants;
            })->first();

        if ($existingDialog) {
            return response()->json(['dialog_id' => $existingDialog->qb_dialog_id]);
        }

        // Create new dialog in QuickBlox
        try {
            // Verify current user is in occupants
            if (!in_array($currentUser->qb_id, $occupants)) {
                \Log::error('Current user not in occupants', [
                    'current_user_qb_id' => $currentUser->qb_id,
                    'occupants' => $occupants
                ]);
                return response()->json(['error' => 'Current user must be in dialog occupants'], 400);
            }
            
            \Log::info('Creating dialog', [
                'occupants' => $occupants,
                'token_length' => strlen($userToken),
                'current_user_qb_id' => $currentUser->qb_id,
                'other_user_qb_id' => $otherUser->qb_id,
                'session_user_id' => $session['user_id'] ?? 'missing'
            ]);
            
            $dialogData = $this->qbService->createDialog([
                'type' => 3,
                'occupants_ids' => $occupants,
                'name' => 'Private Chat'
            ], $userToken);

            // Save locally
            $dialog = Dialog::create([
                'qb_dialog_id' => $dialogData['_id'],
                'type' => 3,
                'name' => 'Private Chat',
                'occupants' => $occupants
            ]);

            return response()->json(['dialog_id' => $dialog->qb_dialog_id]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function createGroupDialog(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'user_ids' => 'required|array|min:1'
        ]);

        $currentUser = auth()->user();
        $users = User::whereIn('id', $request->user_ids)->get();
        
        // Ensure all users have QB IDs and passwords
        foreach ($users->push($currentUser) as $user) {
            if (!$user->qb_password) {
                $user->qb_password = 'QuickBlox2024!@';
                $user->save();
            }
            
            if (!$user->qb_id) {
                $qbUser = $this->qbService->createOrGetUser([
                    'login' => $user->email,
                    'email' => $user->email,
                    'password' => $user->qb_password,
                    'full_name' => $user->name
                ]);
                $user->update(['qb_id' => $qbUser['id']]);
            }
        }

        // Refresh current user's token AFTER ensuring QB user exists
        $currentUser->refresh();
        $session = $this->qbService->createUserSession($currentUser->email, $currentUser->qb_password);
        $userToken = $session['token'];
        $currentUser->update([
            'qb_token' => $userToken,
            'qb_token_expires_at' => now()->addHours(2)
        ]);
        
        $occupants = $users->pluck('qb_id')->toArray();
        $occupants[] = $currentUser->qb_id;
        $occupants = array_unique($occupants);

        try {
            $dialogData = $this->qbService->createDialog([
                'type' => 2,
                'occupants_ids' => $occupants,
                'name' => $request->name
            ], $userToken);

            // Save locally
            $dialog = Dialog::create([
                'qb_dialog_id' => $dialogData['_id'],
                'type' => 2,
                'name' => $request->name,
                'occupants' => $occupants
            ]);

            return response()->json(['dialog_id' => $dialog->qb_dialog_id]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function showDialog($dialogId)
    {
        $dialog = Dialog::where('qb_dialog_id', $dialogId)->firstOrFail();
        $messages = $dialog->messages()->with('sender')->orderBy('date_sent')->get();
        
        return view('chat.dialog', compact('dialog', 'messages'));
    }

    public function sendMessage(Request $request, $dialogId)
    {
        $request->validate(['message' => 'required|string']);
        
        $user = auth()->user();
        $dialog = Dialog::where('qb_dialog_id', $dialogId)->firstOrFail();

        try {
            $messageData = $this->qbService->sendMessage(
                $dialogId,
                $request->message,
                $user->qb_token
            );

            // Save locally
            $message = Message::create([
                'qb_message_id' => $messageData['_id'],
                'qb_dialog_id' => $dialogId,
                'sender_id' => $user->qb_id,
                'message' => $request->message,
                'date_sent' => now()
            ]);

            // Update dialog last message
            $dialog->update([
                'last_message' => $request->message,
                'last_message_date_sent' => now()
            ]);

            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getMessages($dialogId)
    {
        $dialog = Dialog::where('qb_dialog_id', $dialogId)->firstOrFail();
        $messages = $dialog->messages()->with('sender')->orderBy('date_sent')->get();
        
        return response()->json($messages);
    }
}