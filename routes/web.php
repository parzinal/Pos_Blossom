<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\QrOrderController;
use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

$router->get('/', [DashboardController::class, 'home']);

$router->get('/qr/menu', [QrOrderController::class, 'menu']);
$router->get('/qr/image', [QrOrderController::class, 'image']);
$router->post('/qr/request-order', [QrOrderController::class, 'requestOrder']);

$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

$router->get('/admin/dashboard', [DashboardController::class, 'admin'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/api/dashboard/admin', [DashboardController::class, 'adminFeed'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/staff', [AdminController::class, 'staff'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/staff', [AdminController::class, 'staff'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/categories', [AdminController::class, 'categories'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/categories', [AdminController::class, 'categories'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/ingredients', [AdminController::class, 'ingredients'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/ingredients', [AdminController::class, 'ingredients'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/ingredients/assign', [AdminController::class, 'ingredientsAssign'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/ingredients/assign', [AdminController::class, 'ingredientsAssign'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/ingredients/assign/recipe', [AdminController::class, 'ingredientsAssignRecipe'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/products/create', [AdminController::class, 'productsCreate'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/products/create', [AdminController::class, 'productsCreate'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/products/manage', [AdminController::class, 'productsManage'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->post('/admin/products/manage', [AdminController::class, 'productsManage'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/inventory', [AdminController::class, 'inventory'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);
$router->get('/admin/qr', [QrOrderController::class, 'admin'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['admin']],
    BranchScopeMiddleware::class,
]);

$router->get('/staff/dashboard', [DashboardController::class, 'staff'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/staff/pos', [DashboardController::class, 'staffPos'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->post('/staff/pos/checkout', [DashboardController::class, 'staffPosCheckout'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->post('/staff/pos/qz-sign', [DashboardController::class, 'staffPosQzSign'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/staff/pos/receipt', [DashboardController::class, 'staffPosReceipt'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/staff/inventory', [DashboardController::class, 'staffInventory'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/staff/orders', [DashboardController::class, 'staffOrders'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->post('/staff/orders', [DashboardController::class, 'staffOrders'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/staff/transactions', [DashboardController::class, 'staffTransactions'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->post('/staff/transactions', [DashboardController::class, 'staffTransactions'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
$router->get('/api/dashboard/staff', [DashboardController::class, 'staffFeed'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, ['staff']],
    BranchScopeMiddleware::class,
]);
