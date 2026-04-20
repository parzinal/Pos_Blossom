<?php
declare(strict_types=1);

$title = $title ?? 'Staff Management';
$staffMembers = $staffMembers ?? [];
?>
<section class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h1 class="h4 fw-bold mb-3">Create Staff Account</h1>
                <form method="post" action="<?= e(url('admin/staff')); ?>">
                    <?= csrf_field(); ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Create Staff</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">Staff List</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($staffMembers === []): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No staff accounts yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($staffMembers as $staff): ?>
                                    <tr>
                                        <td><?= e($staff['name']); ?></td>
                                        <td><?= e($staff['email']); ?></td>
                                        <td>
                                            <?php if ((int) $staff['is_active'] === 1): ?>
                                                <span class="badge text-bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e((string) $staff['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
