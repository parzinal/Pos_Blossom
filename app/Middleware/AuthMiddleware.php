<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Auth;

final class AuthMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            flash('error', 'Please log in first.');
            return redirect('/login');
        }

        return null;
    }
}
