<?php
declare(strict_types=1);

$title = $title ?? 'QR Ordering';
$branchId = (int) ($branchId ?? 0);
$branchName = (string) ($branchName ?? ('Branch ' . $branchId));
$scanUrl = (string) ($scanUrl ?? url('qr/menu?branch=' . $branchId));
$staticQrImageUrl = (string) ($staticQrImageUrl ?? '');
$staticQrDownloadUrl = (string) ($staticQrDownloadUrl ?? '');
$qrDownloadUrl = $staticQrDownloadUrl !== '' ? $staticQrDownloadUrl : $staticQrImageUrl;
?>

<section class="row g-4 qr-admin-shell" data-admin-qr>
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column gap-4">
                <div>
                    <h1 class="h4 fw-bold mb-2">QR Ordering Page</h1>
                    <p class="text-muted mb-0">
                        Customers scan this static QR code to open your branch menu and place an order.
                    </p>
                </div>

                <div class="qr-admin-preview-wrap">
                    <div class="qr-admin-code-box" aria-hidden="true">
                        <div class="qr-admin-code-canvas">
                            <?php if ($staticQrImageUrl !== ''): ?>
                                <img
                                    src="<?= e($staticQrImageUrl); ?>"
                                    alt="Static branch menu QR code"
                                    class="qr-admin-static-image"
                                    loading="eager"
                                    decoding="async"
                                >
                            <?php else: ?>
                                <span class="text-danger small">Unable to prepare static QR image.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="qr-admin-meta">
                        <p class="qr-admin-branch mb-1"><?= e($branchName); ?></p>
                        <p class="text-muted mb-3">Branch ID: <?= e((string) $branchId); ?></p>

                        <label for="qr_static_link" class="form-label">Static QR Destination Link</label>
                        <div class="input-group">
                            <input
                                id="qr_static_link"
                                type="text"
                                class="form-control"
                                value="<?= e($scanUrl); ?>"
                                readonly
                                data-static-qr-link
                            >
                            <button type="button" class="btn btn-outline-primary" data-copy-static-link>
                                <i class="bi bi-copy"></i>
                                <span class="ms-1">Copy</span>
                            </button>
                        </div>

                        <div class="mt-3 d-flex flex-wrap gap-2">
                            <a href="<?= e($scanUrl); ?>" class="btn btn-primary" target="_blank" rel="noopener">
                                Open Customer Menu
                            </a>
                            <?php if ($qrDownloadUrl !== ''): ?>
                                <a href="<?= e($qrDownloadUrl); ?>" class="btn btn-outline-primary" download>
                                    <i class="bi bi-download"></i>
                                    <span class="ms-1">Download QR</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <p class="small text-muted mt-3 mb-0" data-copy-feedback aria-live="polite"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="h6 fw-bold mb-0">How it Works</h2>
                <ol class="small text-muted qr-admin-steps mb-0">
                    <li>Print or display this static QR code in your store.</li>
                    <li>Customer scans the code and sees your product cards.</li>
                    <li>Customer adds products to cart, saves order, then gets a generated order QR.</li>
                </ol>
            </div>
        </div>
    </div>
</section>
