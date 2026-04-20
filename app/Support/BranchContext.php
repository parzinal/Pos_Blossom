<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class BranchContext
{
    public static function currentBranchId(): ?int
    {
        return Auth::branchId();
    }

    public static function assertScopedBranch(?int $requestedBranchId = null): int
    {
        $userBranchId = Auth::branchId();
        if ($userBranchId === null) {
            throw new RuntimeException('No branch is assigned to this account.');
        }

        if ($requestedBranchId !== null && (int) $requestedBranchId !== $userBranchId) {
            throw new RuntimeException('Cross-branch access denied.');
        }

        return $userBranchId;
    }
}
