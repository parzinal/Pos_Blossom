<?php
declare(strict_types=1);

namespace App\Repositories;

final class UserRepository extends BaseRepository
{
    public function findActiveBranchAdminByPassword(int $branchId, string $password): ?array
    {
        $password = trim($password);
        if ($branchId <= 0 || $password === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT user_id, name, email, password
             FROM users
             WHERE `role` = "admin"
               AND branch_id = :branch_id
               AND is_active = 1'
        );
        $stmt->execute(['branch_id' => $branchId]);

        $admins = $stmt->fetchAll();
        foreach ($admins as $admin) {
            if (!is_array($admin)) {
                continue;
            }

            if (password_verify($password, (string) ($admin['password'] ?? ''))) {
                return $admin;
            }
        }

        return null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                u.user_id,
                u.name,
                u.email,
                u.password,
                u.`role`,
                u.branch_id,
                u.is_active,
                IFNULL(CONCAT("Branch ", u.branch_id), "Main Branch") AS branch_name
             FROM users u
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    public function create(string $name, string $email, string $passwordHash, string $role, ?int $branchId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, `role`, branch_id, is_active, created_at, updated_at)
             VALUES (:name, :email, :password, :role, :branch_id, 1, NOW(), NOW())'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
            'role' => $role,
            'branch_id' => $branchId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM users');
        return (int) $stmt->fetchColumn();
    }

    public function allBranchAdmins(): array
    {
        $stmt = $this->db->query(
            'SELECT
                u.user_id,
                u.name,
                u.email,
                u.branch_id,
                IFNULL(CONCAT("Branch ", u.branch_id), "Main Branch") AS branch_name
             FROM users u
             WHERE u.`role` = "admin"
             ORDER BY u.name ASC'
        );

        return $stmt->fetchAll();
    }

    public function allStaffByBranch(int $branchId): array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, name, email, is_active, created_at
             FROM users
             WHERE `role` = "staff" AND branch_id = :branch_id
             ORDER BY name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function deleteBranchAdmin(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM users
             WHERE user_id = :user_id AND `role` = "admin"'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }
}
