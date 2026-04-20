<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\IngredientRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use RuntimeException;
use Throwable;

final class AdminController
{
    public function staff(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $repository = new UserRepository();
        $error = null;

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $name = trim((string) $request->body('name', ''));
                $email = strtolower(trim((string) $request->body('email', '')));
                $password = (string) $request->body('password', '');

                if ($name === '' || $email === '' || $password === '') {
                    $error = 'Name, email, and password are required.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                } elseif (strlen($password) < 8) {
                    $error = 'Password must be at least 8 characters.';
                } else {
                    try {
                        $repository->create(
                            $name,
                            $email,
                            password_hash($password, PASSWORD_DEFAULT),
                            'staff',
                            $branchId
                        );

                        flash('success', 'Staff account created.');
                        return redirect('/admin/staff');
                    } catch (Throwable $exception) {
                        $error = 'Unable to create staff account. Email may already exist.';
                    }
                }
            }
        }

        $staffMembers = [];
        try {
            $staffMembers = $repository->allStaffByBranch($branchId);
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading staff accounts.';
        }

        return view('admin/staff', [
            'title' => 'Staff Management',
            'staffMembers' => $staffMembers,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function categories(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $repository = new CategoryRepository();
    $productRepository = new ProductRepository();
        $error = null;

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = (string) $request->body('action', 'create');

                if ($action === 'assign_product') {
                    $productId = (int) $request->body('product_id', 0);
                    $categoryRaw = trim((string) $request->body('assign_category_id', ''));
                    $categoryId = $categoryRaw !== '' ? (int) $categoryRaw : null;

                    if ($productId <= 0) {
                        $error = 'Invalid product selected.';
                    } elseif ($categoryId !== null && $categoryId <= 0) {
                        $error = 'Invalid category selected.';
                    } elseif ($categoryId !== null && !$repository->existsInBranch($branchId, $categoryId)) {
                        $error = 'Selected category does not exist in this branch.';
                    } else {
                        try {
                            $updated = $productRepository->assignCategory($branchId, $productId, $categoryId);
                            if (!$updated) {
                                $error = 'Product not found or no category change detected.';
                            } else {
                                flash('success', 'Product category assigned successfully.');
                                return redirect('/admin/categories');
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to assign product category right now.';
                        }
                    }
                } elseif ($action === 'delete') {
                    $categoryId = (int) $request->body('category_id', 0);

                    if ($categoryId <= 0) {
                        $error = 'Invalid category selected.';
                    } else {
                        try {
                            $deleted = $repository->delete($branchId, $categoryId);
                            if (!$deleted) {
                                $error = 'Category not found or already deleted.';
                            } else {
                                flash('success', 'Category deleted successfully.');
                                return redirect('/admin/categories');
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to delete category right now.';
                        }
                    }
                } elseif ($action === 'update') {
                    $categoryId = (int) $request->body('category_id', 0);
                    $name = trim((string) $request->body('category_name', ''));
                    $descriptionRaw = trim((string) $request->body('description', ''));
                    $description = $descriptionRaw !== '' ? $descriptionRaw : null;
                    $isActive = (string) $request->body('is_active', '1') === '1';

                    if ($categoryId <= 0 || $name === '') {
                        $error = 'Category name is required.';
                    } else {
                        try {
                            $updated = $repository->update($branchId, $categoryId, $name, $description, $isActive);
                            if (!$updated) {
                                $error = 'Category not found or no changes detected.';
                            } else {
                                flash('success', 'Category updated successfully.');
                                return redirect('/admin/categories');
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to update category. Name may already exist.';
                        }
                    }
                } else {
                    $name = trim((string) $request->body('category_name', ''));
                    $descriptionRaw = trim((string) $request->body('description', ''));
                    $description = $descriptionRaw !== '' ? $descriptionRaw : null;
                    $isActive = (string) $request->body('is_active', '1') === '1';

                    if ($name === '') {
                        $error = 'Category name is required.';
                    } else {
                        try {
                            $repository->create($branchId, $name, $description, $isActive);
                            flash('success', 'Category created successfully.');
                            return redirect('/admin/categories');
                        } catch (Throwable $exception) {
                            $error = 'Unable to create category. Name may already exist.';
                        }
                    }
                }
            }
        }

        $categories = [];
        $products = [];
        try {
            $categories = $repository->allByBranch($branchId);
            $products = $productRepository->allByBranch($branchId);
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading categories and products.';
        }

        return view('admin/categories_clean', [
            'title' => 'Product Categories',
            'categories' => $categories,
            'products' => $products,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function ingredients(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $ingredientRepository = new IngredientRepository();
        $error = null;

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = (string) $request->body('action', '');

                try {
                    if ($action === 'create_ingredient') {
                        $name = trim((string) $request->body('ingredient_name', ''));
                        $unit = trim((string) $request->body('unit', 'pc'));
                        $stockRaw = trim((string) $request->body('stock', '0'));
                        $isActive = (string) $request->body('is_active', '1') === '1';

                        if ($name === '') {
                            $error = 'Ingredient name is required.';
                        } elseif (!is_numeric($stockRaw) || (float) $stockRaw < 0) {
                            $error = 'Ingredient stock must be a valid non-negative number.';
                        } else {
                            $ingredientRepository->create($branchId, $name, $unit, (float) $stockRaw, $isActive);
                            flash('success', 'Ingredient created successfully.');
                            return redirect('/admin/ingredients');
                        }
                    } elseif ($action === 'update_ingredient') {
                        $ingredientId = (int) $request->body('ingredient_id', 0);
                        $name = trim((string) $request->body('ingredient_name', ''));
                        $unit = trim((string) $request->body('unit', 'pc'));
                        $stockRaw = trim((string) $request->body('stock', '0'));
                        $isActive = (string) $request->body('is_active', '1') === '1';

                        if ($ingredientId <= 0 || $name === '') {
                            $error = 'Ingredient name is required.';
                        } elseif (!is_numeric($stockRaw) || (float) $stockRaw < 0) {
                            $error = 'Ingredient stock must be a valid non-negative number.';
                        } else {
                            $updated = $ingredientRepository->update(
                                $branchId,
                                $ingredientId,
                                $name,
                                $unit,
                                (float) $stockRaw,
                                $isActive
                            );

                            if (!$updated) {
                                $error = 'Ingredient not found or no changes detected.';
                            } else {
                                flash('success', 'Ingredient updated successfully.');
                                return redirect('/admin/ingredients');
                            }
                        }
                    } elseif ($action === 'delete_ingredient') {
                        $ingredientId = (int) $request->body('ingredient_id', 0);

                        if ($ingredientId <= 0) {
                            $error = 'Invalid ingredient selected.';
                        } else {
                            $deleted = $ingredientRepository->delete($branchId, $ingredientId);
                            if (!$deleted) {
                                $error = 'Ingredient not found or already deleted.';
                            } else {
                                flash('success', 'Ingredient deleted successfully.');
                                return redirect('/admin/ingredients');
                            }
                        }
                    }
                } catch (Throwable $exception) {
                    $error = 'Unable to process request: ' . $exception->getMessage();
                }
            }
        }

        $ingredients = [];

        try {
            $ingredients = $ingredientRepository->allByBranch($branchId);
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading ingredient data.';
        }

        return view('admin/ingredients', [
            'title' => 'Ingredients',
            'ingredients' => $ingredients,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function ingredientsAssign(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $ingredientRepository = new IngredientRepository();
        $productRepository = new ProductRepository();
        $error = null;

        $selectedProductId = (int) $request->query('product', 0);

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = (string) $request->body('action', '');

                if ($action !== 'save_recipe') {
                    $error = 'Invalid action submitted.';
                } else {
                    try {
                        $productId = (int) $request->body('product_id', 0);
                        $selectedProductId = $productId;
                        $recipeInput = $request->body('recipe', []);

                        $requirements = [];
                        if (is_array($recipeInput)) {
                            foreach ($recipeInput as $ingredientId => $quantityRaw) {
                                if (!is_scalar($quantityRaw)) {
                                    continue;
                                }

                                $quantity = (float) trim((string) $quantityRaw);
                                if ($quantity <= 0) {
                                    continue;
                                }

                                $requirements[(int) $ingredientId] = $quantity;
                            }
                        }

                        $ingredientRepository->saveRecipe($branchId, $productId, $requirements);
                        flash('success', 'Product ingredient assignment saved.');

                        return redirect('/admin/ingredients/assign?product=' . $productId);
                    } catch (Throwable $exception) {
                        $error = 'Unable to save recipe assignment: ' . $exception->getMessage();
                    }
                }
            }
        }

        $ingredients = [];
        $products = [];
        $snapshotProducts = [];
        $recipeMap = [];
        $recipeRows = [];

        try {
            $ingredients = $ingredientRepository->allByBranch($branchId);
            $products = $productRepository->allByBranch($branchId);
            $snapshotProducts = $ingredientRepository->productsWithRecipeByBranch($branchId);

            if ($selectedProductId <= 0) {
                if ($snapshotProducts !== []) {
                    $selectedProductId = (int) ($snapshotProducts[0]['product_id'] ?? 0);
                } elseif ($products !== []) {
                    $selectedProductId = (int) ($products[0]['product_id'] ?? 0);
                }
            }

            if ($selectedProductId > 0) {
                $recipeMap = $ingredientRepository->recipeMapByProduct($branchId, $selectedProductId);
                $recipeRows = $ingredientRepository->recipeByProduct($branchId, $selectedProductId);
            }
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading ingredient assignment data.';
        }

        return view('admin/ingredients_assign', [
            'title' => 'Assign Ingredients',
            'ingredients' => $ingredients,
            'products' => $products,
            'snapshotProducts' => $snapshotProducts,
            'selectedProductId' => $selectedProductId,
            'recipeMap' => $recipeMap,
            'recipeRows' => $recipeRows,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function ingredientsAssignRecipe(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Branch context missing.',
            ], 403);
        }

        $productId = (int) $request->query('product_id', 0);
        if ($productId <= 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Product is required.',
            ], 422);
        }

        try {
            $productRepository = new ProductRepository();
            $ingredientRepository = new IngredientRepository();

            $product = $productRepository->findByIdForBranch($branchId, $productId);
            if ($product === null) {
                return Response::json([
                    'ok' => false,
                    'error' => 'Product not found in this branch.',
                ], 404);
            }

            $recipeMap = $ingredientRepository->recipeMapByProduct($branchId, $productId);
            $recipeRows = $ingredientRepository->recipeByProduct($branchId, $productId);

            return Response::json([
                'ok' => true,
                'product_id' => $productId,
                'product_name' => (string) ($product['product_name'] ?? 'Selected Product'),
                'recipe' => $recipeMap,
                'ingredients' => $recipeRows,
            ]);
        } catch (Throwable $exception) {
            return Response::json([
                'ok' => false,
                'error' => 'Unable to load recipe assignments right now.',
            ], 500);
        }
    }

    public function productsCreate(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $categoryRepository = new CategoryRepository();
        $productRepository = new ProductRepository();
        $error = null;

        $form = [
            'product_name' => '',
            'barcode' => '',
            'description' => '',
            'price' => '0.00',
            'min_stock' => '0.00',
            'category_id' => '',
            'is_active' => '1',
        ];

        if ($request->isMethod('POST')) {
            $form = [
                'product_name' => trim((string) $request->body('product_name', '')),
                'barcode' => trim((string) $request->body('barcode', '')),
                'description' => trim((string) $request->body('description', (string) $request->body('unit', ''))),
                'price' => trim((string) $request->body('price', '0')),
                'min_stock' => trim((string) $request->body('min_stock', '0')),
                'category_id' => trim((string) $request->body('category_id', '')),
                'is_active' => (string) $request->body('is_active', '1') === '1' ? '1' : '0',
            ];

            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } elseif ($form['product_name'] === '' || $form['barcode'] === '') {
                $error = 'Product name and barcode are required.';
            } elseif (!is_numeric($form['price']) || (float) $form['price'] < 0) {
                $error = 'Selling price must be a valid non-negative number.';
            } elseif (!is_numeric($form['min_stock']) || (float) $form['min_stock'] < 0) {
                $error = 'Minimum stock must be a valid non-negative number.';
            } else {
                $categoryId = $form['category_id'] !== '' ? (int) $form['category_id'] : null;

                if ($categoryId !== null && $categoryId > 0 && !$categoryRepository->existsInBranch($branchId, $categoryId)) {
                    $error = 'Selected category does not exist for this branch.';
                } else {
                    $imagePath = null;

                    try {
                        $imagePath = $this->storeUploadedProductImage('image');

                        $productRepository->create(
                            $branchId,
                            ($categoryId !== null && $categoryId > 0) ? $categoryId : null,
                            $form['product_name'],
                            $form['barcode'],
                            $form['description'],
                            (float) $form['price'],
                            0.0,
                            (float) $form['min_stock'],
                            $imagePath,
                            $form['is_active'] === '1'
                        );

                        flash('success', 'Product created successfully.');
                        return redirect('/admin/products/create');
                    } catch (Throwable $exception) {
                        if ($imagePath !== null) {
                            $this->deleteProductImageFile($imagePath);
                        }

                        $error = 'Unable to create product. Barcode may already exist.';
                    }
                }
            }
        }

        $categories = [];
        try {
            $categories = $categoryRepository->allByBranch($branchId);
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading categories.';
        }

        return view('admin/products_create', [
            'title' => 'Create Product',
            'categories' => $categories,
            'form' => $form,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function productsManage(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $categoryRepository = new CategoryRepository();
        $productRepository = new ProductRepository();
        $error = null;

        $editProductId = (int) $request->query('edit', 0);

        if ($request->isMethod('POST')) {
            if (!Csrf::verify((string) $request->body('_token', ''))) {
                $error = 'Invalid security token. Please refresh and submit again.';
            } else {
                $action = (string) $request->body('action', '');

                if ($action === 'delete') {
                    $productId = (int) $request->body('product_id', 0);
                    if ($productId <= 0) {
                        $error = 'Invalid product selected.';
                    } else {
                        try {
                            $existing = $productRepository->findByIdForBranch($branchId, $productId);
                            if ($existing === null) {
                                $error = 'Product not found.';
                            } else {
                                $deleted = $productRepository->delete($branchId, $productId);
                                if (!$deleted) {
                                    $error = 'Product not found or already deleted.';
                                } else {
                                    $this->deleteProductImageFile((string) ($existing['image_path'] ?? ''));
                                    flash('success', 'Product deleted successfully.');
                                    return redirect('/admin/products/manage');
                                }
                            }
                        } catch (Throwable $exception) {
                            $error = 'Unable to delete product right now.';
                        }
                    }
                }

                if ($action === 'update') {
                    $productId = (int) $request->body('product_id', 0);
                    $editProductId = $productId;

                    $productName = trim((string) $request->body('product_name', ''));
                    $barcode = trim((string) $request->body('barcode', ''));
                    $description = trim((string) $request->body('description', (string) $request->body('unit', '')));
                    $priceRaw = trim((string) $request->body('price', '0'));
                    $stockRaw = trim((string) $request->body('stock', '0'));
                    $categoryRaw = trim((string) $request->body('category_id', ''));
                    $isActive = (string) $request->body('is_active', '1') === '1';
                    $removeImage = (string) $request->body('remove_image', '0') === '1';

                    if ($productId <= 0) {
                        $error = 'Invalid product selected.';
                    } elseif ($productName === '' || $barcode === '') {
                        $error = 'Product name and barcode are required.';
                    } elseif (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                        $error = 'Selling price must be a valid non-negative number.';
                    } elseif (!is_numeric($stockRaw) || (float) $stockRaw < 0) {
                        $error = 'Stock must be a valid non-negative number.';
                    } else {
                        $categoryId = $categoryRaw !== '' ? (int) $categoryRaw : null;

                        if ($categoryId !== null && $categoryId > 0 && !$categoryRepository->existsInBranch($branchId, $categoryId)) {
                            $error = 'Selected category does not exist for this branch.';
                        } else {
                            $newImagePath = null;

                            try {
                                $existing = $productRepository->findByIdForBranch($branchId, $productId);
                                if ($existing === null) {
                                    $error = 'Product not found.';
                                } else {
                                    $minStockValue = (float) ($existing['min_stock'] ?? 0);

                                    $oldImagePath = (string) ($existing['image_path'] ?? '');
                                    $newImagePath = $this->storeUploadedProductImage('image');

                                    $nextImagePath = $oldImagePath !== '' ? $oldImagePath : null;
                                    if ($newImagePath !== null) {
                                        $nextImagePath = $newImagePath;
                                    } elseif ($removeImage) {
                                        $nextImagePath = null;
                                    }

                                    $productRepository->update(
                                        $branchId,
                                        $productId,
                                        ($categoryId !== null && $categoryId > 0) ? $categoryId : null,
                                        $productName,
                                        $barcode,
                                        $description,
                                        (float) $priceRaw,
                                        (float) $stockRaw,
                                        $minStockValue,
                                        $nextImagePath,
                                        $isActive
                                    );

                                    if ($newImagePath !== null && $oldImagePath !== '' && $newImagePath !== $oldImagePath) {
                                        $this->deleteProductImageFile($oldImagePath);
                                    } elseif ($removeImage && $oldImagePath !== '' && $newImagePath === null) {
                                        $this->deleteProductImageFile($oldImagePath);
                                    }

                                    flash('success', 'Product updated successfully.');
                                    return redirect('/admin/products/manage');
                                }
                            } catch (Throwable $exception) {
                                if ($newImagePath !== null) {
                                    $this->deleteProductImageFile($newImagePath);
                                }

                                $error = 'Unable to update product. Barcode may already exist.';
                            }
                        }
                    }
                }
            }
        }

        $products = [];
        $categories = [];
        $editingProduct = null;

        try {
            $products = $productRepository->allByBranch($branchId);
            $categories = $categoryRepository->allByBranch($branchId);

            if ($editProductId > 0) {
                $editingProduct = $productRepository->findByIdForBranch($branchId, $editProductId);
                if ($editingProduct === null) {
                    $error = $error ?? 'Selected product could not be loaded.';
                }
            }
        } catch (Throwable $exception) {
            $error = $error ?? 'Database error while loading products.';
        }

        return view('admin/products_manage', [
            'title' => 'Manage Products',
            'products' => $products,
            'categories' => $categories,
            'editingProduct' => $editingProduct,
            'editProductId' => $editProductId,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    public function inventory(Request $request): Response
    {
        $branchId = (int) $request->attribute('effective_branch_id', 0);
        if ($branchId <= 0) {
            return new Response('403 Forbidden: Branch context missing.', 403);
        }

        $ingredientRepository = new IngredientRepository();
        $error = null;

        $search = trim((string) $request->query('q', ''));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        if ($status === 'ok') {
            $status = 'in';
        } elseif ($status === 'critical') {
            $status = 'low';
        }

        if (!in_array($status, ['all', 'in', 'low', 'out'], true)) {
            $status = 'all';
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        $summary = [
            'total_ingredients' => 0,
            'low_stock_items' => 0,
            'in_stock_items' => 0,
            'out_of_stock_items' => 0,
        ];
        $inventoryRows = [];
        $inventoryMeta = [
            'total' => 0,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => 1,
        ];

        try {
            $summary = $ingredientRepository->inventorySummaryByBranch($branchId);

            $inventoryPage = $ingredientRepository->inventoryPageByBranch(
                $branchId,
                $search,
                $status,
                $page,
                $perPage
            );

            $inventoryRows = is_array($inventoryPage['rows'] ?? null) ? $inventoryPage['rows'] : [];
            $inventoryMeta = [
                'total' => (int) ($inventoryPage['total'] ?? 0),
                'page' => (int) ($inventoryPage['page'] ?? 1),
                'per_page' => (int) ($inventoryPage['per_page'] ?? $perPage),
                'total_pages' => (int) ($inventoryPage['total_pages'] ?? 1),
            ];
        } catch (Throwable $exception) {
            $error = $error ?? 'Inventory data is unavailable until the database schema is imported.';
        }

        return view('admin/inventory', [
            'title' => 'Branch Inventory',
            'summary' => $summary,
            'inventoryRows' => $inventoryRows,
            'inventoryMeta' => $inventoryMeta,
            'search' => $search,
            'status' => $status,
            'error' => $error,
            'success' => flash('success'),
        ]);
    }

    private function storeUploadedProductImage(string $field): ?string
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }

        $file = $_FILES[$field];
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Image upload failed.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Uploaded image is invalid.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 4 * 1024 * 1024) {
            throw new RuntimeException('Image must be between 1 byte and 4MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string) $finfo->file($tmpName);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!array_key_exists($mimeType, $allowed)) {
            throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
        }

        $uploadDir = base_path('assets/uploads/products');
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Unable to prepare upload directory.');
        }

        $fileName = 'product_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mimeType];
        $destination = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new RuntimeException('Unable to save uploaded image.');
        }

        return 'assets/uploads/products/' . $fileName;
    }

    private function deleteProductImageFile(?string $relativePath): void
    {
        if (!is_string($relativePath) || $relativePath === '') {
            return;
        }

        $normalizedPath = str_replace('\\', '/', $relativePath);
        if (!str_starts_with($normalizedPath, 'assets/uploads/products/')) {
            return;
        }

        $absolutePath = base_path($normalizedPath);
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}
