<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\QrOrderRepository;
use Throwable;

final class QrOrderController
{
    public function admin(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $repository = new QrOrderRepository();
        $branchName = $repository->branchName($branchId);
        $scanUrl = $this->absoluteUrl($request, url('qr/menu?branch=' . $branchId));

        return view('admin/qr', [
            'title' => 'QR Ordering',
            'branchId' => $branchId,
            'branchName' => is_string($branchName) && $branchName !== '' ? $branchName : ('Branch ' . $branchId),
            'scanUrl' => $scanUrl,
            'staticQrImageUrl' => $this->buildQrImageUrl($scanUrl, 300),
            'staticQrDownloadUrl' => $this->buildQrImageUrl(
                $scanUrl,
                700,
                true,
                'branch-' . $branchId . '-menu-qr.png'
            ),
            'pageScripts' => [
                $this->versionedAssetUrl('assets/js/admin-qr.js'),
            ],
        ]);
    }

    public function menu(Request $request): Response
    {
        $branchId = (int) $request->query('branch', 0);
        $products = [];
        $categories = [];
        $branchName = $branchId > 0 ? ('Branch ' . $branchId) : 'Unknown Branch';
        $error = null;

        if ($branchId <= 0) {
            $error = 'Invalid QR link. Please rescan the QR code from the admin page.';
        } else {
            try {
                $productRepository = new ProductRepository();
                $categoryRepository = new CategoryRepository();
                $orderRepository = new QrOrderRepository();

                $products = $productRepository->activeForPosByBranch($branchId);
                $categories = $categoryRepository->activeByBranch($branchId);

                $resolvedBranchName = $orderRepository->branchName($branchId);
                if (is_string($resolvedBranchName) && $resolvedBranchName !== '') {
                    $branchName = $resolvedBranchName;
                }
            } catch (Throwable $exception) {
                $error = 'Unable to load menu data right now. Please try again in a moment.';
            }
        }

        return view('qr/menu', [
            'title' => 'QR Menu',
            'layout' => 'layouts/customer',
            'branchId' => $branchId,
            'branchName' => $branchName,
            'products' => $products,
            'categories' => $categories,
            'error' => $error,
            'qrImageBaseUrl' => url('qr/image'),
            'requestOrderUrl' => url('qr/request-order'),
            'staffOrdersUrl' => url('staff/orders?status=open'),
            'pageScripts' => [
                $this->versionedAssetUrl('assets/js/qr-menu.js'),
            ],
        ]);
    }

    public function image(Request $request): Response
    {
        $data = trim((string) $request->query('data', ''));
        if ($data === '') {
            return new Response('QR data is required.', 422);
        }

        $sizeToken = trim((string) $request->query('size', '300x300'));
        $size = 300;
        if (preg_match('/^(\d{2,4})x(\d{2,4})$/', $sizeToken, $matches) === 1) {
            $width = (int) ($matches[1] ?? 300);
            $height = (int) ($matches[2] ?? 300);
            $size = max($width, $height);
        }
        $safeSize = max(120, min(1000, $size));

        $remoteUrl = 'https://api.qrserver.com/v1/create-qr-code/'
            . '?size=' . $safeSize . 'x' . $safeSize
            . '&ecc=M&format=png&data=' . rawurlencode($data);

        $imageBinary = $this->fetchRemoteImage($remoteUrl);
        if ($imageBinary === null || $imageBinary === '') {
            return new Response('Unable to generate QR image right now.', 502);
        }

        $headers = [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=300',
        ];

        $isDownload = (string) $request->query('download', '0') === '1';
        if ($isDownload) {
            $filenameRaw = trim((string) $request->query('filename', 'qr-code.png'));
            $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filenameRaw);
            $filename = is_string($filename) && $filename !== '' ? $filename : 'qr-code.png';
            if (!str_ends_with(strtolower($filename), '.png')) {
                $filename .= '.png';
            }

            $headers['Content-Disposition'] = 'attachment; filename="' . $filename . '"';
        }

        return new Response($imageBinary, 200, $headers);
    }

    public function requestOrder(Request $request): Response
    {
        if (!Csrf::verify((string) $request->body('_token', ''))) {
            return Response::json([
                'ok' => false,
                'error' => 'Invalid security token. Please refresh and try again.',
            ], 419);
        }

        $branchId = (int) $request->body('branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Invalid branch in this QR session.',
            ], 422);
        }

        $itemsRaw = $request->body('items', []);
        $items = [];

        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $productId = (int) ($item['product_id'] ?? 0);
                $quantity = round((float) ($item['quantity'] ?? 0), 2);

                if ($productId <= 0 || $quantity <= 0) {
                    continue;
                }

                $items[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                ];
            }
        }

        if ($items === []) {
            return Response::json([
                'ok' => false,
                'error' => 'Your cart is empty. Add at least one product first.',
            ], 422);
        }

        $customerName = trim((string) $request->body('customer_name', ''));
        $tableLabel = trim((string) $request->body('table_label', ''));

        try {
            $repository = new QrOrderRepository();
            $branchName = $repository->branchName($branchId);

            if (!is_string($branchName) || $branchName === '') {
                return Response::json([
                    'ok' => false,
                    'error' => 'Branch was not found for this QR link.',
                ], 404);
            }

            $order = $repository->createOrder(
                $branchId,
                $items,
                $customerName !== '' ? $customerName : null,
                $tableLabel !== '' ? $tableLabel : null
            );

            $qrOrderId = (int) ($order['qr_order_id'] ?? 0);
            if ($qrOrderId > 0) {
                $repository->markSubmitted($branchId, $qrOrderId);
            }

            return Response::json([
                'ok' => true,
                'message' => 'Final order submitted. Staff can now process it from Orders tab.',
                'order' => [
                    'qr_order_id' => $qrOrderId,
                    'order_code' => (string) ($order['order_code'] ?? ''),
                    'items_count' => (int) ($order['items_count'] ?? 0),
                    'total_amount' => (float) ($order['total_amount'] ?? 0),
                ],
                'staff_orders_url' => url('staff/orders?status=open&order=' . max(0, $qrOrderId)),
            ], 201);
        } catch (Throwable $exception) {
            return Response::json([
                'ok' => false,
                'error' => $exception->getMessage(),
            ], 422);
        }
    }


    private function versionedAssetUrl(string $assetPath): string
    {
        $url = url($assetPath);
        $mtime = @filemtime(base_path($assetPath));

        if (is_int($mtime) && $mtime > 0) {
            return $url . '?v=' . $mtime;
        }

        return $url;
    }

    private function buildQrImageUrl(string $data, int $size = 300, bool $download = false, ?string $filename = null): string
    {
        $safeSize = max(120, min(1000, $size));
        $query = [
            'size' => $safeSize . 'x' . $safeSize,
            'data' => $data,
        ];

        if ($download) {
            $query['download'] = '1';
            if (is_string($filename) && trim($filename) !== '') {
                $query['filename'] = trim($filename);
            }
        }

        return url('qr/image?' . http_build_query($query));
    }

    private function absoluteUrl(Request $request, string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $host = trim((string) $request->server('HTTP_HOST', ''));
        if ($host === '') {
            return $path;
        }

        $forwardedProto = strtolower(trim((string) $request->server('HTTP_X_FORWARDED_PROTO', '')));
        if ($forwardedProto === 'http' || $forwardedProto === 'https') {
            $scheme = $forwardedProto;
        } else {
            $https = strtolower(trim((string) $request->server('HTTPS', '')));
            $scheme = ($https === 'on' || $https === '1') ? 'https' : 'http';
        }

        return $scheme . '://' . $host . $path;
    }

    private function fetchRemoteImage(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_FAILONERROR => true,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ]);

                $result = curl_exec($ch);
                curl_close($ch);

                if (is_string($result) && $result !== '') {
                    return $result;
                }
            }
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 15,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $content = @file_get_contents($url, false, $context);
        return is_string($content) && $content !== '' ? $content : null;
    }
}
