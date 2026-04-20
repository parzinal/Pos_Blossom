-- Big Blossom Pos seed data
-- Default logins:
--   admin.main@pos.local / Branch@123
--   staff.main@pos.local / Staff@123

USE pos_blossom;

SET NAMES utf8mb4;

SET @main_branch_id := 1;

INSERT INTO users (name, email, password, `role`, branch_id, is_active)
VALUES
    ('Main Branch Admin', 'admin.main@pos.local', '$2y$10$wbxT5gNzW5NQD7mxExPcTuJ6AAYaUBGRF4VikxAH/B.N6yqfc/fuS', 'admin', @main_branch_id, 1),
    ('Main Branch Staff', 'staff.main@pos.local', '$2y$10$u8K5SRKMbk4eVrzIY9AzteOJnaym2jn/Kr6U86t6xvr78g7IldSa6', 'staff', @main_branch_id, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password = VALUES(password),
    `role` = VALUES(`role`),
    branch_id = VALUES(branch_id),
    is_active = VALUES(is_active),
    updated_at = NOW();

INSERT INTO product_categories (branch_id, category_name, description, is_active)
VALUES
    (@main_branch_id, 'Coffee', 'Hot and iced coffee drinks', 1),
    (@main_branch_id, 'Milk Tea', 'Classic and flavored milk tea', 1)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    is_active = VALUES(is_active),
    updated_at = NOW();

SET @cat_coffee := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Coffee'
    LIMIT 1
);

SET @cat_milktea := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Milk Tea'
    LIMIT 1
);

INSERT INTO products (branch_id, category_id, product_name, barcode, unit, image_path, is_active)
VALUES
    (@main_branch_id, @cat_coffee, 'Americano', 'BLSM-AME-001', 'cup', NULL, 1),
    (@main_branch_id, @cat_coffee, 'Cafe Latte', 'BLSM-LAT-001', 'cup', NULL, 1),
    (@main_branch_id, @cat_milktea, 'Brown Sugar Milk Tea', 'BLSM-MTK-001', 'cup', NULL, 1)
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id),
    product_name = VALUES(product_name),
    unit = VALUES(unit),
    image_path = VALUES(image_path),
    is_active = VALUES(is_active),
    updated_at = NOW();

SET @product_americano := (
    SELECT product_id
    FROM products
    WHERE branch_id = @main_branch_id
      AND barcode = 'BLSM-AME-001'
    LIMIT 1
);

SET @product_latte := (
    SELECT product_id
    FROM products
    WHERE branch_id = @main_branch_id
      AND barcode = 'BLSM-LAT-001'
    LIMIT 1
);

SET @product_milktea := (
    SELECT product_id
    FROM products
    WHERE branch_id = @main_branch_id
      AND barcode = 'BLSM-MTK-001'
    LIMIT 1
);

INSERT INTO branch_inventory (branch_id, product_id, stock, min_stock, selling_price)
VALUES
    (@main_branch_id, @product_americano, 120.000, 20.000, 95.00),
    (@main_branch_id, @product_latte, 80.000, 20.000, 120.00),
    (@main_branch_id, @product_milktea, 90.000, 20.000, 110.00)
ON DUPLICATE KEY UPDATE
    stock = VALUES(stock),
    min_stock = VALUES(min_stock),
    selling_price = VALUES(selling_price),
    updated_at = NOW();

INSERT INTO ingredient_items (branch_id, ingredient_name, unit, stock, is_active)
VALUES
    (@main_branch_id, 'Coffee Beans', 'g', 12000.000, 1),
    (@main_branch_id, 'Water', 'ml', 120000.000, 1),
    (@main_branch_id, 'Fresh Milk', 'ml', 70000.000, 1),
    (@main_branch_id, 'Black Tea', 'g', 7000.000, 1),
    (@main_branch_id, 'Brown Sugar Syrup', 'ml', 12000.000, 1)
ON DUPLICATE KEY UPDATE
    unit = VALUES(unit),
    stock = VALUES(stock),
    is_active = VALUES(is_active),
    updated_at = NOW();

SET @ing_coffee := (
    SELECT ingredient_id
    FROM ingredient_items
    WHERE branch_id = @main_branch_id
      AND ingredient_name = 'Coffee Beans'
    LIMIT 1
);

SET @ing_water := (
    SELECT ingredient_id
    FROM ingredient_items
    WHERE branch_id = @main_branch_id
      AND ingredient_name = 'Water'
    LIMIT 1
);

SET @ing_milk := (
    SELECT ingredient_id
    FROM ingredient_items
    WHERE branch_id = @main_branch_id
      AND ingredient_name = 'Fresh Milk'
    LIMIT 1
);

SET @ing_black_tea := (
    SELECT ingredient_id
    FROM ingredient_items
    WHERE branch_id = @main_branch_id
      AND ingredient_name = 'Black Tea'
    LIMIT 1
);

SET @ing_brown_syrup := (
    SELECT ingredient_id
    FROM ingredient_items
    WHERE branch_id = @main_branch_id
      AND ingredient_name = 'Brown Sugar Syrup'
    LIMIT 1
);

INSERT INTO product_ingredient_requirements (branch_id, product_id, ingredient_id, quantity_per_unit)
VALUES
    (@main_branch_id, @product_americano, @ing_coffee, 18.000),
    (@main_branch_id, @product_americano, @ing_water, 240.000),
    (@main_branch_id, @product_latte, @ing_coffee, 18.000),
    (@main_branch_id, @product_latte, @ing_milk, 180.000),
    (@main_branch_id, @product_milktea, @ing_black_tea, 8.000),
    (@main_branch_id, @product_milktea, @ing_milk, 120.000),
    (@main_branch_id, @product_milktea, @ing_brown_syrup, 15.000)
ON DUPLICATE KEY UPDATE
    quantity_per_unit = VALUES(quantity_per_unit),
    updated_at = NOW();

-- Restaurant menu import (categorized items with descriptions and prices)
SET @main_branch_id := COALESCE(@main_branch_id, 1);

INSERT INTO product_categories (branch_id, category_name, description, is_active)
VALUES
    (@main_branch_id, 'Appetizer', 'Starters and finger foods', 1),
    (@main_branch_id, 'Soup', 'Warm soup selections', 1),
    (@main_branch_id, 'Salad', 'Fresh salad selections', 1),
    (@main_branch_id, 'Main Course', 'Hearty entree selections', 1),
    (@main_branch_id, 'Dessert', 'Sweet dessert selections', 1)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    is_active = VALUES(is_active),
    updated_at = NOW();

SET @cat_appetizer := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Appetizer'
    LIMIT 1
);

SET @cat_soup := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Soup'
    LIMIT 1
);

SET @cat_salad := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Salad'
    LIMIT 1
);

SET @cat_main_course := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Main Course'
    LIMIT 1
);

SET @cat_dessert := (
    SELECT category_id
    FROM product_categories
    WHERE branch_id = @main_branch_id
      AND category_name = 'Dessert'
    LIMIT 1
);

INSERT INTO products (branch_id, category_id, product_name, barcode, unit, image_path, is_active)
VALUES
    (@main_branch_id, @cat_appetizer, 'Egg Roll', 'BLSM-APP-001', 'Spring roll, carrot, milk, egg', NULL, 1),
    (@main_branch_id, @cat_appetizer, 'Spring Roll', 'BLSM-APP-002', 'Spring roll wrappers, napa cabbage, bamboo shoots', NULL, 1),
    (@main_branch_id, @cat_appetizer, 'Chicken Wings', 'BLSM-APP-003', 'Fried/honey braised/sesame chicken wings, blue dressing', NULL, 1),

    (@main_branch_id, @cat_soup, 'Asian Chicken Noodle Soup', 'BLSM-SUP-001', 'Boneless chicken, noodles, Chinese broccoli, bean sprouts', NULL, 1),
    (@main_branch_id, @cat_soup, 'BBQ Duck and Ramen Soup', 'BLSM-SUP-002', 'Ramen noodles, Chinese broccoli, BBQ duck thigh', NULL, 1),
    (@main_branch_id, @cat_soup, 'Cantonese Chicken Corn Soup', 'BLSM-SUP-003', 'Sweet corn, tapioca flour, shredded chicken', NULL, 1),

    (@main_branch_id, @cat_salad, 'Chef Salad', 'BLSM-SAL-001', 'Ham, boiled eggs, cheddar, cucumber, lettuce, thousand island', NULL, 1),
    (@main_branch_id, @cat_salad, 'Mixed Salad', 'BLSM-SAL-002', 'Pear, avocado, cucumber, spring onions, lemon juice', NULL, 1),
    (@main_branch_id, @cat_salad, 'Caesar Salad', 'BLSM-SAL-003', 'Pine nuts, Caesar dressing, lettuce, Parmesan cheese', NULL, 1),

    (@main_branch_id, @cat_main_course, 'Tangerine Beef', 'BLSM-MCR-001', 'Marinated beef tossed in spicy tangerine sauce', NULL, 1),
    (@main_branch_id, @cat_main_course, 'Roasted Pork Loin', 'BLSM-MCR-002', 'Marinated pork loin with mixed spices, roasted', NULL, 1),
    (@main_branch_id, @cat_main_course, 'Chicken Cordon Bleu', 'BLSM-MCR-003', 'Chicken breast stuffed with ham and cheese, deep-fried', NULL, 1),
    (@main_branch_id, @cat_main_course, 'Beef Teriyaki', 'BLSM-MCR-004', 'Marinated beef with honey, sesame oil, stir-fried', NULL, 1),

    (@main_branch_id, @cat_dessert, 'Ala Tiramisu', 'BLSM-DES-001', 'Chocolate, mascarpone cheese, berries', NULL, 1),
    (@main_branch_id, @cat_dessert, 'Mango Charlotte', 'BLSM-DES-002', 'Cream cheese, sour cream, mango', NULL, 1),
    (@main_branch_id, @cat_dessert, 'Black Forest', 'BLSM-DES-003', 'Dark chocolate syrup, cherries, chocolate cake', NULL, 1)
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id),
    product_name = VALUES(product_name),
    unit = VALUES(unit),
    image_path = VALUES(image_path),
    is_active = VALUES(is_active),
    updated_at = NOW();

INSERT INTO branch_inventory (branch_id, product_id, stock, min_stock, selling_price)
SELECT
    @main_branch_id,
    p.product_id,
    100.000,
    10.000,
    CASE p.barcode
        WHEN 'BLSM-APP-001' THEN 100.00
        WHEN 'BLSM-APP-002' THEN 180.00
        WHEN 'BLSM-APP-003' THEN 210.00
        WHEN 'BLSM-SUP-001' THEN 100.00
        WHEN 'BLSM-SUP-002' THEN 180.00
        WHEN 'BLSM-SUP-003' THEN 210.00
        WHEN 'BLSM-SAL-001' THEN 120.00
        WHEN 'BLSM-SAL-002' THEN 180.00
        WHEN 'BLSM-SAL-003' THEN 210.00
        WHEN 'BLSM-MCR-001' THEN 250.00
        WHEN 'BLSM-MCR-002' THEN 280.00
        WHEN 'BLSM-MCR-003' THEN 250.00
        WHEN 'BLSM-MCR-004' THEN 230.00
        WHEN 'BLSM-DES-001' THEN 130.00
        WHEN 'BLSM-DES-002' THEN 180.00
        WHEN 'BLSM-DES-003' THEN 190.00
        ELSE 0.00
    END AS selling_price
FROM products p
WHERE p.branch_id = @main_branch_id
  AND p.barcode IN (
      'BLSM-APP-001', 'BLSM-APP-002', 'BLSM-APP-003',
      'BLSM-SUP-001', 'BLSM-SUP-002', 'BLSM-SUP-003',
      'BLSM-SAL-001', 'BLSM-SAL-002', 'BLSM-SAL-003',
      'BLSM-MCR-001', 'BLSM-MCR-002', 'BLSM-MCR-003', 'BLSM-MCR-004',
      'BLSM-DES-001', 'BLSM-DES-002', 'BLSM-DES-003'
  )
ON DUPLICATE KEY UPDATE
    stock = VALUES(stock),
    min_stock = VALUES(min_stock),
    selling_price = VALUES(selling_price),
    updated_at = NOW();

-- Ingredient + recipe mapping for restaurant menu products
-- Target: each mapped product computes at least 100 recipe stock units.
SET @main_branch_id := COALESCE(@main_branch_id, 1);

INSERT INTO ingredient_items (branch_id, ingredient_name, unit, stock, is_active)
VALUES
    (@main_branch_id, 'Spring Roll Wrapper', 'pc', 100.000, 1),
    (@main_branch_id, 'Carrot', 'pc', 100.000, 1),
    (@main_branch_id, 'Milk', 'ml', 100.000, 1),
    (@main_branch_id, 'Egg', 'pc', 100.000, 1),
    (@main_branch_id, 'Napa Cabbage', 'g', 100.000, 1),
    (@main_branch_id, 'Bamboo Shoots', 'g', 100.000, 1),
    (@main_branch_id, 'Chicken Wings', 'pc', 100.000, 1),
    (@main_branch_id, 'Blue Dressing', 'ml', 100.000, 1),
    (@main_branch_id, 'Honey', 'ml', 100.000, 1),
    (@main_branch_id, 'Sesame Seeds', 'g', 100.000, 1),
    (@main_branch_id, 'Boneless Chicken', 'g', 100.000, 1),
    (@main_branch_id, 'Noodles', 'g', 100.000, 1),
    (@main_branch_id, 'Chinese Broccoli', 'g', 100.000, 1),
    (@main_branch_id, 'Bean Sprouts', 'g', 100.000, 1),
    (@main_branch_id, 'Ramen Noodles', 'g', 100.000, 1),
    (@main_branch_id, 'BBQ Duck Thigh', 'g', 100.000, 1),
    (@main_branch_id, 'Sweet Corn', 'g', 100.000, 1),
    (@main_branch_id, 'Tapioca Flour', 'g', 100.000, 1),
    (@main_branch_id, 'Shredded Chicken', 'g', 100.000, 1),
    (@main_branch_id, 'Ham', 'g', 100.000, 1),
    (@main_branch_id, 'Boiled Egg', 'pc', 100.000, 1),
    (@main_branch_id, 'Cheddar Cheese', 'g', 100.000, 1),
    (@main_branch_id, 'Cucumber', 'g', 100.000, 1),
    (@main_branch_id, 'Lettuce', 'g', 100.000, 1),
    (@main_branch_id, 'Thousand Island Dressing', 'ml', 100.000, 1),
    (@main_branch_id, 'Pear', 'g', 100.000, 1),
    (@main_branch_id, 'Avocado', 'g', 100.000, 1),
    (@main_branch_id, 'Spring Onions', 'g', 100.000, 1),
    (@main_branch_id, 'Lemon Juice', 'ml', 100.000, 1),
    (@main_branch_id, 'Pine Nuts', 'g', 100.000, 1),
    (@main_branch_id, 'Caesar Dressing', 'ml', 100.000, 1),
    (@main_branch_id, 'Parmesan Cheese', 'g', 100.000, 1),
    (@main_branch_id, 'Beef', 'g', 100.000, 1),
    (@main_branch_id, 'Spicy Tangerine Sauce', 'ml', 100.000, 1),
    (@main_branch_id, 'Pork Loin', 'g', 100.000, 1),
    (@main_branch_id, 'Mixed Spices', 'g', 100.000, 1),
    (@main_branch_id, 'Chicken Breast', 'g', 100.000, 1),
    (@main_branch_id, 'Cheese', 'g', 100.000, 1),
    (@main_branch_id, 'Sesame Oil', 'ml', 100.000, 1),
    (@main_branch_id, 'Chocolate', 'g', 100.000, 1),
    (@main_branch_id, 'Mascarpone Cheese', 'g', 100.000, 1),
    (@main_branch_id, 'Berries', 'g', 100.000, 1),
    (@main_branch_id, 'Cream Cheese', 'g', 100.000, 1),
    (@main_branch_id, 'Sour Cream', 'g', 100.000, 1),
    (@main_branch_id, 'Mango', 'g', 100.000, 1),
    (@main_branch_id, 'Dark Chocolate Syrup', 'ml', 100.000, 1),
    (@main_branch_id, 'Cherries', 'g', 100.000, 1),
    (@main_branch_id, 'Chocolate Cake', 'g', 100.000, 1)
ON DUPLICATE KEY UPDATE
    unit = VALUES(unit),
    stock = VALUES(stock),
    is_active = VALUES(is_active),
    updated_at = NOW();

DELETE pir
FROM product_ingredient_requirements pir
INNER JOIN products p
    ON p.product_id = pir.product_id
   AND p.branch_id = pir.branch_id
WHERE pir.branch_id = @main_branch_id
  AND p.barcode IN (
      'BLSM-APP-001', 'BLSM-APP-002', 'BLSM-APP-003',
      'BLSM-SUP-001', 'BLSM-SUP-002', 'BLSM-SUP-003',
      'BLSM-SAL-001', 'BLSM-SAL-002', 'BLSM-SAL-003',
      'BLSM-MCR-001', 'BLSM-MCR-002', 'BLSM-MCR-003', 'BLSM-MCR-004',
      'BLSM-DES-001', 'BLSM-DES-002', 'BLSM-DES-003'
  );

INSERT INTO product_ingredient_requirements (branch_id, product_id, ingredient_id, quantity_per_unit)
SELECT
    @main_branch_id,
    p.product_id,
    ii.ingredient_id,
    map.qty
FROM (
    SELECT 'BLSM-APP-001' AS barcode, 'Spring Roll Wrapper' AS ingredient_name, 1.000 AS qty
    UNION ALL SELECT 'BLSM-APP-001', 'Carrot', 1.000
    UNION ALL SELECT 'BLSM-APP-001', 'Milk', 1.000
    UNION ALL SELECT 'BLSM-APP-001', 'Egg', 1.000

    UNION ALL SELECT 'BLSM-APP-002', 'Spring Roll Wrapper', 1.000
    UNION ALL SELECT 'BLSM-APP-002', 'Napa Cabbage', 1.000
    UNION ALL SELECT 'BLSM-APP-002', 'Bamboo Shoots', 1.000

    UNION ALL SELECT 'BLSM-APP-003', 'Chicken Wings', 1.000
    UNION ALL SELECT 'BLSM-APP-003', 'Honey', 1.000
    UNION ALL SELECT 'BLSM-APP-003', 'Sesame Seeds', 1.000
    UNION ALL SELECT 'BLSM-APP-003', 'Blue Dressing', 1.000

    UNION ALL SELECT 'BLSM-SUP-001', 'Boneless Chicken', 1.000
    UNION ALL SELECT 'BLSM-SUP-001', 'Noodles', 1.000
    UNION ALL SELECT 'BLSM-SUP-001', 'Chinese Broccoli', 1.000
    UNION ALL SELECT 'BLSM-SUP-001', 'Bean Sprouts', 1.000

    UNION ALL SELECT 'BLSM-SUP-002', 'BBQ Duck Thigh', 1.000
    UNION ALL SELECT 'BLSM-SUP-002', 'Ramen Noodles', 1.000
    UNION ALL SELECT 'BLSM-SUP-002', 'Chinese Broccoli', 1.000

    UNION ALL SELECT 'BLSM-SUP-003', 'Sweet Corn', 1.000
    UNION ALL SELECT 'BLSM-SUP-003', 'Tapioca Flour', 1.000
    UNION ALL SELECT 'BLSM-SUP-003', 'Shredded Chicken', 1.000

    UNION ALL SELECT 'BLSM-SAL-001', 'Ham', 1.000
    UNION ALL SELECT 'BLSM-SAL-001', 'Boiled Egg', 1.000
    UNION ALL SELECT 'BLSM-SAL-001', 'Cheddar Cheese', 1.000
    UNION ALL SELECT 'BLSM-SAL-001', 'Cucumber', 1.000
    UNION ALL SELECT 'BLSM-SAL-001', 'Lettuce', 1.000
    UNION ALL SELECT 'BLSM-SAL-001', 'Thousand Island Dressing', 1.000

    UNION ALL SELECT 'BLSM-SAL-002', 'Pear', 1.000
    UNION ALL SELECT 'BLSM-SAL-002', 'Avocado', 1.000
    UNION ALL SELECT 'BLSM-SAL-002', 'Cucumber', 1.000
    UNION ALL SELECT 'BLSM-SAL-002', 'Spring Onions', 1.000
    UNION ALL SELECT 'BLSM-SAL-002', 'Lemon Juice', 1.000

    UNION ALL SELECT 'BLSM-SAL-003', 'Pine Nuts', 1.000
    UNION ALL SELECT 'BLSM-SAL-003', 'Caesar Dressing', 1.000
    UNION ALL SELECT 'BLSM-SAL-003', 'Lettuce', 1.000
    UNION ALL SELECT 'BLSM-SAL-003', 'Parmesan Cheese', 1.000

    UNION ALL SELECT 'BLSM-MCR-001', 'Beef', 1.000
    UNION ALL SELECT 'BLSM-MCR-001', 'Spicy Tangerine Sauce', 1.000

    UNION ALL SELECT 'BLSM-MCR-002', 'Pork Loin', 1.000
    UNION ALL SELECT 'BLSM-MCR-002', 'Mixed Spices', 1.000

    UNION ALL SELECT 'BLSM-MCR-003', 'Chicken Breast', 1.000
    UNION ALL SELECT 'BLSM-MCR-003', 'Ham', 1.000
    UNION ALL SELECT 'BLSM-MCR-003', 'Cheese', 1.000

    UNION ALL SELECT 'BLSM-MCR-004', 'Beef', 1.000
    UNION ALL SELECT 'BLSM-MCR-004', 'Honey', 1.000
    UNION ALL SELECT 'BLSM-MCR-004', 'Sesame Oil', 1.000

    UNION ALL SELECT 'BLSM-DES-001', 'Chocolate', 1.000
    UNION ALL SELECT 'BLSM-DES-001', 'Mascarpone Cheese', 1.000
    UNION ALL SELECT 'BLSM-DES-001', 'Berries', 1.000

    UNION ALL SELECT 'BLSM-DES-002', 'Cream Cheese', 1.000
    UNION ALL SELECT 'BLSM-DES-002', 'Sour Cream', 1.000
    UNION ALL SELECT 'BLSM-DES-002', 'Mango', 1.000

    UNION ALL SELECT 'BLSM-DES-003', 'Dark Chocolate Syrup', 1.000
    UNION ALL SELECT 'BLSM-DES-003', 'Cherries', 1.000
    UNION ALL SELECT 'BLSM-DES-003', 'Chocolate Cake', 1.000
) AS map
INNER JOIN products p
    ON p.branch_id = @main_branch_id
   AND p.barcode = map.barcode
INNER JOIN ingredient_items ii
    ON ii.branch_id = @main_branch_id
   AND ii.ingredient_name = map.ingredient_name
ON DUPLICATE KEY UPDATE
    quantity_per_unit = VALUES(quantity_per_unit),
    updated_at = NOW();
