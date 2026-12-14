# A.N.I.H.A.N. — CodeIgniter 4 Web Application

**A**gricultural **N**etwork for **I**nnovative **H**arvest **A**llocation & **N**avigation — a mobile-responsive CodeIgniter 4 + MySQL web platform built for **Isulan, Sultan Kudarat** (covering all 17 barangays: Bambad, Bual, D'Lotilla, Dansuli, Impao, Kalawag I, Kalawag II, Kalawag III (Poblacion), Kenram, Kolambog, Kudanding, Lagandang, Laguilayan, Mapantig, New Pangasinan, Sampao, Tayugo).

## Key Features Implemented

1. **Mobile-Responsive Phone UI/UX**: Slide-out navigation drawer, sticky mobile bottom tab bar (`@media (max-width: 768px)`), card-transformed tables (`mobile-cards-table`), bottom-sheet modals, and 16px touch-friendly form controls.
2. **Order Quantity Limits**: Configurable minimum (`min_order_qty`) and maximum (`max_order_qty`) order limits per listing, enforced both in the order modal and server-side in `SupplierController::placeOrder()`.
3. **Supplier Terminology**: Unified across routes (`/supplier/*`), controllers, models, views, and normalized database tables (`supplier_profiles`, `orders.supplier_id`).
4. **Agri-Worker Farmer Management & Assisted Mode**: Agri-Workers register farmers with low literacy levels (`is_low_tech = 1`, generated Pass Code, LGU Admin approval workflow) and can switch into Assisted Farmer Mode to manage listings/orders on a farmer's behalf.
5. **Product Listing Selling Periods & Auto-Deactivation**: Listings define `selling_start_date` and `selling_end_date`. Expired or out-of-stock listings are deactivated (`status = 'inactive'`) only when no orders are pending or accepted, then excluded from the active marketplace via `ListingModel::closeExpiredListings()` and `php spark listings:close-expired`.
6. **Barangay-Based Pricing & Automatic Price Calculation**:
   - **Agricultural Products (`per_kg` / `per_sack`)**: `total = quantity × unit_price`
   - **Livestock (`per_kg_liveweight`)**: `total = quantity × livestock_weight_kg × unit_price`
   - **Eggs (`per_egg`)**: `total = quantity × unit_price` (no weight measurement required)
7. **Preferred Pickup Date & Farmer Accept/Reject**: Customers select a `preferred_pickup_date` when placing orders. Pending orders reserve quantity from further ordering while displayed stock remains unchanged; stock is deducted when the farmer accepts, and rejection or cancellation releases the reservation.
8. **Supplier Pickup Only**: Fulfillment is strictly `Supplier Pickup` at the farm gate; delivery options are excluded.

## Database Setup (Normalized 3NF MySQL Schema)

- SQL file: `database/anihan_db.sql`
- Normalized tables (15 total): `provinces`, `municipalities`, `barangays`, `roles`, `users`, `farmer_profiles`, `supplier_profiles`, `worker_profiles`, `product_categories`, `barangay_product_prices`, `product_listings`, `orders`, `order_messages`, `order_ratings`, `lgu_interventions`.

Import the schema and seed data:

```bash
mysql -u root < database/anihan_db.sql
```

Database connection defaults are in `.env` and `app/Config/Database.php` (`anihan_db` on `localhost:3306`, user `root`).

## Running Locally

Using CodeIgniter's built-in server:

```bash
php spark serve
```

Or via XAMPP Apache at `http://localhost/anihan-prototype/` (rewrite rules in `.htaccess` and `public/.htaccess`).

To manually close expired product listings from CLI/cron:

```bash
php spark listings:close-expired
```

## Demo Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| Farmer | `juan@anihan.ph` | `password123` |
| Supplier | `maria@anihan.ph` | `password123` |
| Agri-Worker | `enrique@anihan.ph` | `password123` |
| LGU Admin | `admin@anihan.ph` | `admin123` |

## Image Credit

Hero photo: “Pana Banaue Rice Terraces (Cropped)” by Ori~, Wikimedia Commons, CC BY-SA 3.0, stored at `public/assets/banaue-rice-terraces.jpg`.
