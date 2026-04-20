<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Auth;

final class GuestMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (Auth::check()) {
            return redirect(Auth::dashboardPath());
        }

        return null;
    }
}
