# Cafe POS System - Database Schema
**Scope:** Beverage-Only, Paperless POS
**Framework:** Laravel Migrations

This document outlines the database structure optimized for historical accuracy and speed.

---

## 1. Core Setup (Users & Settings)

### Table: `users`
Modified from Laravel's default to support fast POS login and basic roles.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `name` | String | Employee name (e.g., "Sokha") |
| `pin` | String (4-6 chars) | Used for fast numeric keypad login on the POS screen |
| `role` | String | Access level: `admin` or `cashier` |
| `timestamps` | Timestamps | `created_at` and `updated_at` |

### Table: `settings`
Holds global variables that management can change on the fly.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `key` | String (Unique) | Setting identifier (e.g., `usd_khr_rate`) |
| `value` | String | Setting value (e.g., `4100`) |
| `timestamps` | Timestamps | `created_at` and `updated_at` |

---

## 2. The Catalog (Products & Customization)

### Table: `categories`
Organizes the tabs on the frontend POS screen.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `name` | String | Category name (e.g., "Coffee", "Frappe") |
| `sort_order` | Integer | Used to arrange the display order of category tabs |
| `timestamps` | Timestamps | `created_at` and `updated_at` |

### Table: `products`
The main drink menu. Note: Prices are stored in USD only; KHR is calculated dynamically.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `category_id` | Foreign Key | References `categories.id` |
| `name` | String | Drink name (e.g., "Iced Latte") |
| `base_price_usd` | Decimal (8, 2) | Base price in US Dollars (e.g., `2.50`) |
| `image_url` | String (Nullable) | Path to drink icon for the POS grid |
| `is_active` | Boolean | Default: `true`. Set to `false` to hide sold-out items |
| `timestamps` | Timestamps | `created_at` and `updated_at` |

### Table: `modifiers`
Customization options for drinks. Kept flat for easy frontend rendering.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `product_id` | Foreign Key (Nullable) | References `products.id`. If null, applies globally. |
| `group_name` | String | Modifier category (e.g., "Size", "Sweetness") |
| `name` | String | Modifier option (e.g., "Large", "50% Sugar") |
| `price_adjustment_usd` | Decimal (8, 2) | Additional cost (e.g., `0.50` or `0.00`) |
| `timestamps` | Timestamps | `created_at` and `updated_at` |

---

## 3. The Sales Ledger (Transactions)

### Table: `orders`
The master record for daily transactions.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `user_id` | Foreign Key | References `users.id` (The cashier who made the sale) |
| `total_usd` | Decimal (8, 2) | Final cart total in US Dollars |
| `total_khr` | Integer | Final cart total in Riel (Integers used as KHR has no decimals) |
| `exchange_rate` | Integer | **Crucial:** The exact exchange rate at the time of sale (e.g., `4100`) |
| `payment_method` | String | `cash` or `khqr` |
| `status` | String | `completed` or `voided` (Avoid deleting records for accurate auditing) |
| `timestamps` | Timestamps | `created_at` acts as the exact time of the transaction |

### Table: `order_items`
Links individual drinks and their chosen customizations to a specific order.

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | Primary Key (BigInt) | Unique identifier |
| `order_id` | Foreign Key | References `orders.id` |
| `product_id` | Foreign Key | References `products.id` |
| `quantity` | Integer | Number of identical drinks ordered (e.g., `2`) |
| `unit_price_usd` | Decimal (8, 2) | Drink price *at the time of sale* (Ensures historical accuracy) |
| `subtotal_usd` | Decimal (8, 2) | `(unit_price + modifiers) * quantity` |
| `selected_modifiers` | JSON (Nullable) | JSON array of chosen modifiers (e.g., `[{"name": "Oat Milk", "price": 0.50}]`) |
| `timestamps` | Timestamps | `created_at` and `updated_at` |
