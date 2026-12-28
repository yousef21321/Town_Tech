-- Sahl Space: add the missing variant_id columns.
-- Cause of the empty cart: CartController::addItem queries cart_items by
-- variant_id, and the live table has no such column, so every add-to-cart
-- returns HTTP 500 (SQLSTATE 42S22 Unknown column 'variant_id').
-- order_items has the same gap, so checkout would fail the same way.
--
-- Run once in phpMyAdmin (hPanel > Databases > phpMyAdmin) against the
-- sahl_space database, or with: mysql -u USER -p DB < fix-cart-variant-id.sql

ALTER TABLE `cart_items`
  ADD COLUMN `variant_id` BIGINT UNSIGNED NULL AFTER `product_id`,
  ADD INDEX `cart_items_variant_id_index` (`variant_id`);

ALTER TABLE `order_items`
  ADD COLUMN `variant_id` BIGINT UNSIGNED NULL AFTER `product_id`,
  ADD INDEX `order_items_variant_id_index` (`variant_id`);

-- Check afterwards: both statements should return the new column.
-- SHOW COLUMNS FROM cart_items LIKE 'variant_id';
-- SHOW COLUMNS FROM order_items LIKE 'variant_id';
