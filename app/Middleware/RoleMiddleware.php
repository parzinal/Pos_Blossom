<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Auth;

final class RoleMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            flash('error', 'Please log in first.');
            return redirect('/login');
        }

        $currentRole = Auth::role();
        if ($currentRole === null || !in_array($currentRole, $this->roles, true)) {
            return new Response('403 Forbidden', 403);
        }

        return null;
    }
}
