<?php
declare(strict_types=1);

$title = $title ?? 'Login';
$email = $email ?? '';
$loginGifUrl = url('assets/uploads/login-hero.gif');
?>
<section class="login-shell">
    <div class="login-split card shadow-lg border-0">
        <div class="row g-0 align-items-stretch">
            <div class="col-12 col-lg-6">
                <div class="login-media-panel">
                    <img src="<?= e($loginGifUrl); ?>" alt="Big Blossom Pos login visual" class="login-hero-gif">
                    <div class="login-media-overlay">
                        <p class="login-media-eyebrow">Big Blossom Pos</p>
                        <h2 class="login-media-title">Fast service with a bold new look.</h2>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="login-form-panel">
                    <div class="login-form-inner">
                        <h1 class="h3 fw-bold mb-2">Big Blossom Pos Login</h1>
                        <p class="text-muted mb-4">Sign in with your assigned role account.</p>

                        <form method="post" action="<?= e(url('login')); ?>" autocomplete="off">
                            <?= csrf_field(); ?>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    value="<?= e($email); ?>"
                                    required
                                >
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Sign In</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
