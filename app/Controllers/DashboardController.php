<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\IngredientRepository;
use App\Repositories\ProductRepository;
use App\Repositories\QrOrderRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Support\Auth;
use Throwable;

final class DashboardController
{
    public function home(Request $request): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        return redirect(Auth::dashboardPath());
    }

    public function admin(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $stats = [
            'today_sales' => 0,
            'today_transactions' => 0,
            'low_stock_items' => 0,
            'pending_reorders' => 0,
        ];
        $error = null;

        try {
            $stats = (new DashboardRepository())->branchStats($branchId);
        } catch (Throwable $exception) {
            $error = 'Dashboard data is unavailable until the database schema is imported.';
        }

        return view('dashboard/admin', [
            'title' => 'Branch Admin Dashboard',
            'stats' => $stats,
            'error' => $error,
        ]);
    }

    public function adminFeed(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'stats' => [],
                'trend' => [],
                'generated_at' => date(DATE_ATOM),
                'error' => 'Branch context missing.',
            ], 403);
        }

        $fallback = [
            'stats' => [
                'today_sales' => 0,
                'today_transactions' => 0,
                'low_stock_items' => 0,
                'pending_reorders' => 0,
            ],
            'trend' => [],
            'generated_at' => date(DATE_ATOM),
        ];

        try {
            $repository = new DashboardRepository();
            return Response::json([
                'stats' => $repository->branchStats($branchId),
                'trend' => $repository->salesTrendByBranch($branchId, 7),
                'generated_at' => date(DATE_ATOM),
            ]);
        } catch (Throwable $exception) {
            return Response::json($fallback, 500);
        }
    }

    public function staff(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $stats = [
            'today_sales' => 0,
            'today_transactions' => 0,
        ];
        $error = null;

        try {
            $branchStats = (new DashboardRepository())->branchStats($branchId);
            $stats = [
                'today_sales' => $branchStats['today_sales'],
                'today_transactions' => $branchStats['today_transactions'],
            ];
        } catch (Throwable $exception) {
            $error = 'Dashboard data is unavailable until the database schema is imported.';
        }

        return view('dashboard/staff', [
            'title' => 'Staff Dashboard',
            'stats' => $stats,
            'error' => $error,
        ]);
    }

    public function staffPos(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $products = [];
        $categories = [];
        $prefillOrder = null;
        $error = null;
        $prefillQrOrderId = (int) $request->query('qr_order_id', 0);

        try {
            $products = (new ProductRepository())->activeForPosByBranch($branchId);
            $categories = (new CategoryRepository())->activeByBranch($branchId);

            if ($prefillQrOrderId > 0) {
                $qrOrderRepository = new QrOrderRepository();
                $selectedOrder = $qrOrderRepository->findByIdForBranch($branchId, $prefillQrOrderId);

                if ($selectedOrder === null) {
                    $error = 'Selected order was not found for this branch.';
                } else {
                    $status = strtolower((string) ($selectedOrder['status'] ?? 'pending'));

                    if ($status === 'fulfilled') {
                        $error = 'Selected order is already completed.';
                    } elseif ($status === 'cancelled') {
                        $error = 'Selected order was already rejected.';
                    } else {
                        $availableProductsById = [];
                        foreach ($products as $product) {
                            $productId = (int) ($product['product_id'] ?? 0);
                            if ($productId > 0) {
                                $availableProductsById[$productId] = true;
                            }
                        }

                        $prefillItems = [];
                        $rawItems = is_array($selectedOrder['items'] ?? null) ? $selectedOrder['items'] : [];

                        foreach ($rawItems as $item) {
                            if (!is_array($item)) {
                                continue;
                            }

                            $productId = (int) ($item['product_id'] ?? 0);
                            $quantity = (float) ($item['quantity'] ?? 0);

                            if ($productId <= 0 || $quantity <= 0 || !isset($availableProductsById[$productId])) {
                                continue;
                            }

                            $prefillItems[] = [
                                'product_id' => $productId,
                                'quantity' => $quantity,
                            ];
                        }

                        if ($prefillItems === []) {
                            $error = 'Selected order has no active products available in POS.';
                        } else {
                            if ($status === 'pending') {
                                $qrOrderRepository->updateStatus($branchId, $prefillQrOrderId, 'submitted', ['pending']);
                            }

                            $prefillOrder = [
                                'qr_order_id' => $prefillQrOrderId,
                                'order_code' => (string) ($selectedOrder['order_code'] ?? ''),
                                'table_label' => (string) ($selectedOrder['table_label'] ?? 'Walk-in'),
                                'customer_name' => (string) ($selectedOrder['customer_name'] ?? ''),
                                'items' => $prefillItems,
                            ];
                        }
                    }
                }
            }
        } catch (Throwable $exception) {
            $error = 'POS catalog data is unavailable until the database schema is imported.';
        }

        $pageScripts = [];
        $qzEnabled = (bool) config('app.qz_tray_enabled', true);
        $qzScriptUrl = trim((string) config('app.qz_tray_script_url', ''));
        if ($qzEnabled && $qzScriptUrl !== '') {
            $pageScripts[] = $qzScriptUrl;
        }

        $qzCertificateBase64 = '';
        $qzSignUrl = '';
        $qzSignatureAlgorithm = (string) config('app.qz_tray_signature_algorithm', 'SHA512');
        if ($qzEnabled) {
            $qzCertificate = $this->readConfiguredFile((string) config('app.qz_tray_certificate_path', ''));
            if ($qzCertificate !== '') {
                $qzCertificateBase64 = base64_encode($qzCertificate);
                $qzSignUrl = url('staff/pos/qz-sign');
            }
        }

        $staffPosScriptPath = 'assets/js/staff-pos.js';
        $staffPosScriptUrl = url($staffPosScriptPath);
        $staffPosScriptVersion = @filemtime(base_path($staffPosScriptPath));
        if (is_int($staffPosScriptVersion) && $staffPosScriptVersion > 0) {
            $staffPosScriptUrl .= '?v=' . $staffPosScriptVersion;
        }
        $pageScripts[] = $staffPosScriptUrl;

        return view('staff/pos', [
            'title' => 'Staff POS',
            'products' => $products,
            'categories' => $categories,
            'error' => $error,
            'qzEnabled' => $qzEnabled,
            'defaultThermalPrinter' => (string) config('app.thermal_printer_name', 'XP-58 (copy 2)'),
            'qzCertificateBase64' => $qzCertificateBase64,
            'qzSignUrl' => $qzSignUrl,
            'qzSignatureAlgorithm' => $qzSignatureAlgorithm,
            'prefillOrder' => $prefillOrder,
            'pageScripts' => $pageScripts,
        ]);
    }

    public function staffPosCheckout(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Branch context missing.',
            ], 403);
        }

        if (!Csrf::verify((string) $request->body('_token', ''))) {
            return Response::json([
                'ok' => false,
                'error' => 'Invalid security token. Please refresh and try again.',
            ], 419);
        }

        $userId = Auth::id();
        if ($userId === null || $userId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Authentication expired. Please log in again.',
            ], 401);
        }

        $itemsRaw = $request->body('items', []);
        $items = [];

        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $items[] = [
                    'product_id' => (int) ($item['product_id'] ?? 0),
                    'quantity' => (float) ($item['quantity'] ?? 0),
                ];
            }
        }

        $taxRate = (float) $request->body('tax_rate', 0.015);
        $cashReceived = (float) $request->body('cash_received', 0);
        $tableLabel = trim((string) $request->body('table_label', ''));
        $customerName = trim((string) $request->body('customer_name', ''));
        $qrOrderId = (int) $request->body('qr_order_id', 0);

        try {
            $repository = new TransactionRepository();

            $sale = $repository->createSale(
                $branchId,
                $userId,
                $items,
                $cashReceived,
                0.0,
                $taxRate,
                $tableLabel,
                $customerName
            );

            $receipt = null;
            $saleId = (int) ($sale['sale_id'] ?? 0);

            if ($saleId > 0) {
                $receipt = $repository->receiptById($branchId, $saleId);
                if (is_array($receipt)) {
                    $branchName = $repository->branchName($branchId);
                    $receipt['branch_name'] = is_string($branchName) && $branchName !== ''
                        ? $branchName
                        : ('Branch ' . $branchId);
                }
            }

            if ($qrOrderId > 0) {
                try {
                    (new QrOrderRepository())->updateStatus($branchId, $qrOrderId, 'fulfilled', ['submitted', 'pending']);
                } catch (Throwable $exception) {
                    // Sale is already complete; do not fail checkout if QR status sync fails.
                }
            }

            return Response::json([
                'ok' => true,
                'message' => 'Sale completed successfully.',
                'sale' => $sale,
                'receipt' => $receipt,
            ], 201);
        } catch (Throwable $exception) {
            return Response::json([
                'ok' => false,
                'error' => $exception->getMessage(),
            ], 422);
        }
    }

    public function staffPosReceipt(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $saleId = (int) $request->query('sale', 0);
        if ($saleId <= 0) {
            return new Response('400 Bad Request: Sale ID is required.', 400);
        }

        $repository = new TransactionRepository();

        try {
            $receipt = $repository->receiptById($branchId, $saleId);
            if (!is_array($receipt)) {
                return new Response('404 Not Found: Receipt not found in this branch.', 404);
            }

            $branchName = $repository->branchName($branchId);
        } catch (Throwable $exception) {
            return new Response('Unable to generate receipt right now.', 500);
        }

        return view('staff/receipt', [
            'title' => 'Receipt #' . $saleId,
            'layout' => 'layouts/receipt',
            'receipt' => $receipt,
            'branchName' => is_string($branchName) && $branchName !== '' ? $branchName : ('Branch ' . $branchId),
            'autoPrint' => (string) $request->query('print', '0') === '1',
        ]);
    }

    public function staffPosQzSign(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Branch context missing.',
            ], 403);
        }

        if (!Csrf::verify((string) $request->body('_token', ''))) {
            return Response::json([
                'ok' => false,
                'error' => 'Invalid security token. Please refresh and try again.',
            ], 419);
        }

        if (!(bool) config('app.qz_tray_enabled', true)) {
            return Response::json([
                'ok' => false,
                'error' => 'QZ Tray printing is disabled in application configuration.',
            ], 403);
        }

        $requestToSign = (string) $request->body('request', '');
        if ($requestToSign === '') {
            return Response::json([
                'ok' => false,
                'error' => 'QZ signature request payload is missing.',
            ], 422);
        }

        if (!function_exists('openssl_pkey_get_private') || !function_exists('openssl_sign')) {
            return Response::json([
                'ok' => false,
                'error' => 'OpenSSL extension is required for signed QZ requests.',
            ], 500);
        }

        $privateKey = $this->readConfiguredFile((string) config('app.qz_tray_private_key_path', ''));
        if ($privateKey === '') {
            return Response::json([
                'ok' => false,
                'error' => 'QZ private key is not configured.',
            ], 500);
        }

        $passphrase = (string) config('app.qz_tray_private_key_passphrase', '');
        $opensslKey = @openssl_pkey_get_private($privateKey, $passphrase);
        if ($opensslKey === false) {
            return Response::json([
                'ok' => false,
                'error' => 'Unable to read QZ private key. Check path and passphrase.',
            ], 500);
        }

        $signature = '';
        $signatureAlgorithm = $this->resolveQzSignatureAlgorithm((string) config('app.qz_tray_signature_algorithm', 'SHA512'));
        $isSigned = @openssl_sign($requestToSign, $signature, $opensslKey, $signatureAlgorithm);

        if (!$isSigned || $signature === '') {
            return Response::json([
                'ok' => false,
                'error' => 'Unable to sign QZ request payload.',
            ], 500);
        }

        return Response::json([
            'ok' => true,
            'signature' => base64_encode($signature),
        ]);
    }

    public function staffInventory(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $inventory = [];
        $error = null;

        try {
            $inventory = (new IngredientRepository())->allByBranch($branchId);
        } catch (Throwable $exception) {
            $error = 'Inventory data is unavailable until the database schema is imported.';
        }

        return view('staff/inventory', [
            'title' => 'Staff Inventory',
            'inventory' => $inventory,
            'error' => $error,
        ]);
    }

    public function staffOrders(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $repository = new QrOrderRepository();
        $error = null;

        $statusFilter = strtolower(trim((string) $request->query('status', 'open')));
        $selectedQrOrderId = (int) $request->query('order', 0);

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = strtolower(trim((string) $request->body('action', '')));
                $qrOrderId = (int) $request->body('qr_order_id', 0);

                if ($qrOrderId <= 0) {
                    $error = 'Invalid order selected.';
                } else {
                    try {
                        $selectedOrder = $repository->findByIdForBranch($branchId, $qrOrderId);

                        if ($selectedOrder === null) {
                            $error = 'Order not found for this branch.';
                        } else {
                            $status = strtolower((string) ($selectedOrder['status'] ?? 'pending'));

                            if ($action === 'accept') {
                                if ($status === 'fulfilled') {
                                    $error = 'This order is already completed.';
                                } elseif ($status === 'cancelled') {
                                    $error = 'Rejected orders cannot be accepted.';
                                } else {
                                    if ($status === 'pending') {
                                        $repository->updateStatus($branchId, $qrOrderId, 'submitted', ['pending']);
                                    }

                                    flash('success', 'Order accepted. Continue checkout in POS.');
                                    return redirect('/staff/pos?qr_order_id=' . $qrOrderId);
                                }
                            } elseif ($action === 'reject') {
                                if ($status === 'fulfilled') {
                                    $error = 'Completed orders cannot be rejected.';
                                } elseif ($status === 'cancelled') {
                                    $error = 'Order is already rejected.';
                                } else {
                                    $repository->updateStatus($branchId, $qrOrderId, 'cancelled', ['pending', 'submitted']);

                                    flash('success', 'Order rejected successfully.');

                                    $redirect = '/staff/orders';
                                    if ($statusFilter !== 'open') {
                                        $redirect .= '?status=' . urlencode($statusFilter);
                                    }

                                    return redirect($redirect);
                                }
                            } else {
                                $error = 'Invalid action submitted.';
                            }
                        }
                    } catch (Throwable $exception) {
                        $error = 'Unable to update order right now.';
                    }
                }
            }
        }

        $summary = [
            'total_orders' => 0,
            'pending_orders' => 0,
            'submitted_orders' => 0,
            'fulfilled_orders' => 0,
            'cancelled_orders' => 0,
        ];
        $orders = [];
        $selectedOrder = null;

        try {
            $summary = $repository->statusSummaryByBranch($branchId);
            $orders = $repository->listByBranch($branchId, $this->resolveStaffOrderStatuses($statusFilter), 200);

            if ($selectedQrOrderId <= 0 && $orders !== []) {
                $selectedQrOrderId = (int) ($orders[0]['qr_order_id'] ?? 0);
            }

            if ($selectedQrOrderId > 0) {
                $selectedOrder = $repository->findByIdForBranch($branchId, $selectedQrOrderId);
                if ($selectedOrder === null) {
                    $error = $error ?? 'Selected order was not found in this branch.';
                }
            }
        } catch (Throwable $exception) {
            $error = $error ?? 'Order data is unavailable until the database schema is imported.';
        }

        return view('staff/orders', [
            'title' => 'Staff Orders',
            'summary' => $summary,
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'selectedQrOrderId' => $selectedQrOrderId,
            'statusFilter' => $statusFilter,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function staffTransactions(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $repository = new TransactionRepository();
        $error = null;

        $search = trim((string) $request->query('q', ''));
        $selectedSaleId = (int) $request->query('sale', 0);

        if ($request->isMethod('POST')) {
            $search = trim((string) $request->body('q', $search));
            $selectedSaleId = (int) $request->body('sale_id', $selectedSaleId);

            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = (string) $request->body('action', '');

                if ($action === 'void') {
                    $saleId = (int) $request->body('sale_id', 0);
                    $reason = trim((string) $request->body('void_reason', ''));
                    $adminPassword = (string) $request->body('admin_password', '');

                    if ($saleId <= 0) {
                        $error = 'Invalid transaction selected.';
                    } elseif ($reason === '') {
                        $error = 'Void reason is required.';
                    } elseif ($adminPassword === '') {
                        $error = 'Admin password is required to void transaction.';
                    } elseif (Auth::id() === null || Auth::id() <= 0) {
                        return redirect('/login');
                    } else {
                        try {
                            $verifiedAdmin = (new UserRepository())->findActiveBranchAdminByPassword($branchId, $adminPassword);
                            if (!is_array($verifiedAdmin)) {
                                $error = 'Invalid admin password for this branch.';
                            } else {
                                $approvedByAdminId = (int) ($verifiedAdmin['user_id'] ?? 0);

                                $repository->voidSale($branchId, $saleId, $approvedByAdminId, $reason);

                                flash('success', 'Transaction voided successfully.');
                                $redirect = '/staff/transactions?sale=' . $saleId;
                                if ($search !== '') {
                                    $redirect .= '&q=' . urlencode($search);
                                }

                                return redirect($redirect);
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to void transaction: ' . $exception->getMessage();
                        }
                    }
                } elseif ($action === 'refund') {
                    $saleId = (int) $request->body('sale_id', 0);
                    $saleItemId = (int) $request->body('sale_item_id', 0);
                    $refundQuantity = (float) $request->body('refund_quantity', 0);
                    $refundReason = trim((string) $request->body('refund_reason', ''));
                    $adminPassword = (string) $request->body('admin_password', '');
                    $staffActorId = Auth::id();

                    if ($saleId <= 0) {
                        $error = 'Invalid transaction selected for refund.';
                    } elseif ($saleItemId <= 0) {
                        $error = 'Please select a valid receipt item to refund.';
                    } elseif ($refundQuantity <= 0) {
                        $error = 'Refund quantity must be greater than zero.';
                    } elseif ($refundReason === '') {
                        $error = 'Refund reason is required.';
                    } elseif ($adminPassword === '') {
                        $error = 'Admin password is required to approve refund.';
                    } elseif ($staffActorId === null || $staffActorId <= 0) {
                        return redirect('/login');
                    } else {
                        try {
                            $verifiedAdmin = (new UserRepository())->findActiveBranchAdminByPassword($branchId, $adminPassword);
                            if (!is_array($verifiedAdmin)) {
                                $error = 'Invalid admin password for this branch.';
                            } else {
                                $approvedByAdminId = (int) ($verifiedAdmin['user_id'] ?? 0);

                                $refund = $repository->refundSaleItem(
                                    $branchId,
                                    $saleId,
                                    $saleItemId,
                                    $refundQuantity,
                                    $approvedByAdminId,
                                    $staffActorId,
                                    $refundReason
                                );

                                flash(
                                    'success',
                                    'Item refunded successfully. Refunded quantity: '
                                    . number_format((float) ($refund['refunded_quantity'] ?? 0), 2)
                                    . ' | Amount: PHP '
                                    . number_format((float) ($refund['refunded_amount'] ?? 0), 2)
                                );

                                $redirect = '/staff/transactions?sale=' . $saleId;
                                if ($search !== '') {
                                    $redirect .= '&q=' . urlencode($search);
                                }

                                return redirect($redirect);
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to process refund: ' . $exception->getMessage();
                        }
                    }
                }
            }
        }

        $summary = [
            'total_transactions' => 0,
            'active_transactions' => 0,
            'voided_transactions' => 0,
            'gross_sales' => 0,
            'net_sales' => 0,
        ];
        $transactions = [];
        $selectedReceipt = null;

        $currentUser = Auth::user();
        $profile = [
            'staff_name' => is_array($currentUser) ? (string) ($currentUser['name'] ?? 'Staff') : 'Staff',
            'branch_name' => 'Branch ' . $branchId,
            'shift_started_at' => Auth::shiftStartedAt(),
        ];

        try {
            $summary = $repository->todaySummary($branchId);
            $transactions = $repository->todayTransactions($branchId, $search);

            $branchName = $repository->branchName($branchId);
            if (is_string($branchName) && $branchName !== '') {
                $profile['branch_name'] = $branchName;
            }

            if ($selectedSaleId <= 0 && $transactions !== []) {
                $selectedSaleId = (int) ($transactions[0]['sale_id'] ?? 0);
            }

            if ($selectedSaleId > 0) {
                $selectedReceipt = $repository->receiptById($branchId, $selectedSaleId);
                if ($selectedReceipt === null) {
                    $error = $error ?? 'Selected receipt was not found in this branch.';
                }
            }
        } catch (Throwable $exception) {
            $error = $error ?? 'Transaction data is unavailable until the database schema is imported.';
        }

        return view('staff/transactions', [
            'title' => 'Staff Transactions',
            'summary' => $summary,
            'transactions' => $transactions,
            'selectedReceipt' => $selectedReceipt,
            'selectedSaleId' => $selectedSaleId,
            'search' => $search,
            'profile' => $profile,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function staffFeed(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'stats' => [],
                'trend' => [],
                'generated_at' => date(DATE_ATOM),
                'error' => 'Branch context missing.',
            ], 403);
        }

        $fallback = [
            'stats' => [
                'today_sales' => 0,
                'today_transactions' => 0,
            ],
            'trend' => [],
            'generated_at' => date(DATE_ATOM),
        ];

        try {
            $repository = new DashboardRepository();
            $branchStats = $repository->branchStats($branchId);

            return Response::json([
                'stats' => [
                    'today_sales' => $branchStats['today_sales'],
                    'today_transactions' => $branchStats['today_transactions'],
                ],
                'trend' => $repository->salesTrendByBranch($branchId, 7),
                'generated_at' => date(DATE_ATOM),
            ]);
        } catch (Throwable $exception) {
            return Response::json($fallback, 500);
        }
    }

    private function resolveStaffOrderStatuses(string $filter): array
    {
        $normalized = strtolower(trim($filter));

        return match ($normalized) {
            'pending' => ['pending'],
            'submitted' => ['submitted'],
            'fulfilled' => ['fulfilled'],
            'cancelled' => ['cancelled'],
            'all' => [],
            default => ['pending', 'submitted'],
        };
    }

    private function resolveConfiguredPath(string $configuredPath): string
    {
        $path = trim($configuredPath);
        if ($path === '') {
            return '';
        }

        $isAbsoluteWindows = preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
        if (str_starts_with($path, '/') || $isAbsoluteWindows) {
            return $path;
        }

        return base_path($path);
    }

    private function readConfiguredFile(string $configuredPath): string
    {
        $resolvedPath = $this->resolveConfiguredPath($configuredPath);
        if ($resolvedPath === '' || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            return '';
        }

        $content = @file_get_contents($resolvedPath);
        return is_string($content) ? trim($content) : '';
    }

    private function resolveQzSignatureAlgorithm(string $algorithm): string
    {
        $normalized = strtoupper(trim($algorithm));

        return match ($normalized) {
            'SHA1', 'SHA224', 'SHA256', 'SHA384', 'SHA512' => $normalized,
            default => 'SHA512',
        };
    }
}
