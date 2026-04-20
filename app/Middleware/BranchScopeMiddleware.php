<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Support\Auth;

final class BranchScopeMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!Auth::check()) {
            flash('error', 'Please log in first.');
            return redirect('/login');
        }

        $branchId = Auth::branchId();
        if ($branchId === null) {
            return new Response('403 Forbidden: Missing branch assignment.', 403);
        }

        $request->setAttribute('effective_branch_id', $branchId);
        return null;
    }
}
