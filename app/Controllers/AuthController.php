<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;
use App\Support\Auth;
use Throwable;

final class AuthController
{
    public function showLogin(Request $request): Response
    {
        if (Auth::check()) {
            return redirect(Auth::dashboardPath());
        }

        return view('auth/login', [
            'title' => 'Login',
            'error' => flash('error'),
            'success' => flash('success'),
            'email' => '',
        ]);
    }

    public function login(Request $request): Response
    {
        if (!Csrf::verify((string) $request->body('_token', ''))) {
            return view('auth/login', [
                'title' => 'Login',
                'error' => 'Invalid security token. Please refresh and try again.',
                'success' => null,
                'email' => '',
            ]);
        }

        $email = strtolower(trim((string) $request->body('email', '')));
        $password = (string) $request->body('password', '');

        if ($email === '' || $password === '') {
            return view('auth/login', [
                'title' => 'Login',
                'error' => 'Email and password are required.',
                'success' => null,
                'email' => $email,
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return view('auth/login', [
                'title' => 'Login',
                'error' => 'Please enter a valid email address.',
                'success' => null,
                'email' => $email,
            ]);
        }

        try {
            $user = (new UserRepository())->findByEmail($email);
        } catch (Throwable $exception) {
            return view('auth/login', [
                'title' => 'Login',
                'error' => 'Database error. Verify your .env and schema setup.',
                'success' => null,
                'email' => $email,
            ]);
        }

        $debugLogin = (bool) config('app.debug', false);
        $invalidReason = null;

        if ($user === null) {
            $invalidReason = 'User not found for this email.';
        } elseif ((int) $user['is_active'] !== 1) {
            $invalidReason = 'Account exists but is inactive.';
        } elseif (!password_verify($password, (string) $user['password'])) {
            $invalidReason = 'Password does not match stored hash.';
        }

        if ($invalidReason !== null) {
            $errorMessage = 'Invalid credentials.';
            if ($debugLogin) {
                $errorMessage .= ' Debug: ' . $invalidReason;
            }

            return view('auth/login', [
                'title' => 'Login',
                'error' => $errorMessage,
                'success' => null,
                'email' => $email,
            ]);
        }

        Auth::login($user);
        return redirect(Auth::dashboardPath());
    }

    public function logout(Request $request): Response
    {
        if (Csrf::verify((string) $request->body('_token', ''))) {
            Auth::logout();
        }

        flash('success', 'Logged out successfully.');
        return redirect('/login');
    }
}
