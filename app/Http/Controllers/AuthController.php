<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Services\QuickBloxService;

class AuthController extends Controller
{
    protected $qbService;

    public function __construct(QuickBloxService $qbService)
    {
        $this->qbService = $qbService;
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->route('chat.index');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Create user in QuickBlox
        $this->syncUserWithQuickBlox($user);

        Auth::login($user);

        return redirect()->route('chat.index');
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }

    protected function syncUserWithQuickBlox(User $user)
    {
        try {
            // Ensure qb_password exists
            if (!$user->qb_password) {
                $user->qb_password = 'QuickBlox2024!@';
                $user->save();
            }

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
                'qb_token_expires_at' => now()->addHours(2) // QB tokens typically expire in 2 hours
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to refresh QB token: ' . $e->getMessage());
        }
    }
}