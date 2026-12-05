<?php

namespace App\Controllers;

use App\Models\ListingModel;
use App\Models\LocationModel;
use App\Models\OrderModel;
use App\Models\UserModel;

class SupplierController extends BaseController
{
    public function index()
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $listingModel = new ListingModel();
        $userModel = new UserModel();

        $orders = $orderModel->getOrdersForSupplier((int) $user['id']);
        $activeOrders = array_values(array_filter($orders, fn ($o) => in_array($o['order_status'], ['pending', 'accepted'], true)));
        $completedOrders = array_values(array_filter($orders, fn ($o) => $o['order_status'] === 'completed'));
        $totalSpent = array_reduce($completedOrders, fn ($s, $o) => $s + (float) $o['total_amount'], 0.0);

        $listings = $listingModel->getActiveMarketplaceListings();

        return $this->renderPortal('supplier/dashboard', [
            'pageTitle'       => 'Supplier Dashboard — A.N.I.H.A.N.',
            'activeNav'       => 'dashboard',
            'activeOrders'    => $activeOrders,
            'completedCount'  => count($completedOrders),
            'totalSpent'      => $totalSpent,
            'availableCount'  => count($listings),
            'recommended'     => $listings,
            'farmerContacts'  => $userModel->getContactsForSuppliers(20),
        ]);
    }

    public function shop()
    {
        $listingModel = new ListingModel();
        $locationModel = new LocationModel();
        $orderModel = new OrderModel();

        $cat = (string) ($this->request->getGet('cat') ?? 'all');
        $barangayId = (int) ($this->request->getGet('barangay_id') ?? 0);
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $sort = (string) ($this->request->getGet('sort') ?? 'default');

        $listings = $listingModel->getActiveMarketplaceListings([
            'type'        => $cat,
            'barangay_id' => $barangayId,
            'q'           => $q,
            'sort'        => $sort,
        ]);

        foreach ($listings as &$item) {
            $item['product_reviews'] = $orderModel->getReviewsForListing((int) $item['id'], 2);
            $item['farmer_reviews'] = $orderModel->getReviewsForFarmer((int) $item['farmer_id'], 2);
        }
        unset($item);

        return $this->renderPortal('supplier/shop', [
            'pageTitle'  => 'Browse Harvests & Livestock — A.N.I.H.A.N.',
            'activeNav'  => 'shop',
            'listings'   => $listings,
            'barangays'  => $locationModel->getAllBarangaysWithHierarchy(),
            'cat'        => $cat,
            'barangayId' => $barangayId,
            'q'          => $q,
            'sort'       => $sort,
        ]);
    }

    public function placeOrder()
    {
        $user = $this->currentUser();
        $listingId = (int) $this->request->getPost('listing_id');
        $qty = (int) $this->request->getPost('quantity_ordered');
        $pickupDate = trim((string) $this->request->getPost('preferred_pickup_date'));
        $pickupNotes = trim((string) $this->request->getPost('pickup_notes'));

        $listingModel = new ListingModel();
        $listing = $listingModel->getListingDetail($listingId);

        if (! $listing || $listing['status'] !== 'active' || $listing['selling_end_date'] < date('Y-m-d')) {
            return redirect()->back()->with('error', 'This product listing is closed or no longer available.');
        }

        $pickupDateValue = \DateTimeImmutable::createFromFormat('!Y-m-d', $pickupDate);
        $pickupDateErrors = \DateTimeImmutable::getLastErrors();
        $validPickupDate = $pickupDateValue
            && ($pickupDateErrors === false || ($pickupDateErrors['warning_count'] === 0 && $pickupDateErrors['error_count'] === 0))
            && $pickupDateValue->format('Y-m-d') === $pickupDate;

        if (
            ! $validPickupDate
            || $pickupDate < date('Y-m-d')
            || $pickupDate < $listing['selling_start_date']
            || $pickupDate > $listing['selling_end_date']
        ) {
            return redirect()->back()->with('error', 'Choose a pickup date within the farmer selling period and not earlier than today.');
        }

        $minQty = (int) $listing['min_order_qty'];
        $maxAllowed = min((int) $listing['max_order_qty'], (int) $listing['available_qty']);

        if ((int) $listing['available_qty'] < $minQty) {
            return redirect()->back()->with('error', 'Remaining stock is below the minimum order quantity.');
        }

        if ($qty < $minQty || $qty > $maxAllowed) {
            return redirect()->back()->with('error', "Order quantity must be between {$minQty} and {$maxAllowed} {$listing['unit_label']}.");
        }

        $unitPrice = (float) $listing['unit_price'];
        $weightKg = isset($listing['livestock_weight_kg']) ? (float) $listing['livestock_weight_kg'] : null;
        $totalAmount = calculate_order_total($listing['pricing_method'], $unitPrice, $weightKg, $qty);

        $orderModel = new OrderModel();
        $orderCode = $orderModel->generateOrderCode();

        $db = \Config\Database::connect();
        $db->transStart();

        $orderModel->insert([
            'order_code'            => $orderCode,
            'listing_id'            => $listingId,
            'supplier_id'           => (int) $user['id'],
            'quantity_ordered'      => $qty,
            'unit_price_snapshot'   => $unitPrice,
            'weight_kg_snapshot'    => $weightKg,
            'total_amount'          => $totalAmount,
            'preferred_pickup_date' => $pickupDate,
            'pickup_notes'          => $pickupNotes ?: 'Supplier will pick up directly at farm gate.',
            'fulfillment_method'    => 'Supplier Pickup',
            'order_status'          => 'pending',
            'current_step'          => 1,
        ]);
        $orderId = (int) $orderModel->getInsertID();

        $newAvail = max(0, (int) $listing['available_qty'] - $qty);
        $listingModel->update($listingId, ['available_qty' => $newAvail]);

        $orderModel->addMessage(
            $orderId,
            (int) $user['id'],
            "Placed Supplier Pickup order #{$orderCode} for {$qty} {$listing['unit_label']} of {$listing['product_name']}. Preferred pickup date: {$pickupDate}. Note: " . ($pickupNotes ?: 'Farm gate pickup.')
        );

        $db->transComplete();

        return redirect()->to(site_url('supplier/orders'))
            ->with('success', "Order #{$orderCode} placed! Preferred pickup date: {$pickupDate}. Awaiting farmer confirmation.");
    }

    public function orders()
    {
        $user = $this->currentUser();
        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');

        $orderModel = new OrderModel();
        $allOrders = $orderModel->getOrdersForSupplier((int) $user['id'], 'all');
        $filteredOrders = $statusFilter === 'all'
            ? $allOrders
            : $orderModel->getOrdersForSupplier((int) $user['id'], $statusFilter);

        return $this->renderPortal('supplier/orders', [
            'pageTitle'      => 'My Orders & Pickup Tracker — A.N.I.H.A.N.',
            'activeNav'      => 'orders',
            'allOrders'      => $allOrders,
            'orders'         => $filteredOrders,
            'statusFilter'   => $statusFilter,
        ]);
    }

    public function cancelOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $listingModel = new ListingModel();

        $order = $orderModel->getOrderWithDetails($orderId);
        if (! $order || (int) $order['supplier_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Order not found.');
        }
        if ($order['order_status'] !== 'pending' || (int) $order['current_step'] > 1) {
            return redirect()->back()->with('error', 'Only pending orders before farmer acceptance can be cancelled.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $orderModel->update($orderId, ['order_status' => 'cancelled']);
        $listing = $listingModel->find((int) $order['listing_id']);
        if ($listing) {
            $listingModel->update((int) $listing['id'], [
                'available_qty' => (int) $listing['available_qty'] + (int) $order['quantity_ordered'],
            ]);
        }
        $orderModel->addMessage($orderId, (int) $user['id'], "Order #{$order['order_code']} was cancelled by the supplier. Stock restored.");
        $db->transComplete();

        return redirect()->to(site_url('supplier/orders'))->with('success', "Order #{$order['order_code']} cancelled and stock restored.");
    }

    public function confirmPickup(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['supplier_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Order not found.');
        }
        if ($order['order_status'] !== 'accepted' || (int) $order['current_step'] < 3) {
            return redirect()->back()->with('error', 'The order must be accepted and ready for pickup first.');
        }

        $orderModel->update($orderId, [
            'order_status' => 'completed',
            'current_step' => 4,
            'completed_at' => date('Y-m-d H:i:s'),
        ]);
        $orderModel->addMessage($orderId, (int) $user['id'], 'Supplier pickup confirmed! Products inspected and collected at farm gate.');

        return redirect()->to(site_url('supplier/orders'))->with('success', "Pickup confirmed for Order #{$order['order_code']}! You can now rate the product & farmer.");
    }

    public function rateOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $listingModel = new ListingModel();
        $userModel = new UserModel();

        $order = $orderModel->getOrderWithDetails($orderId);
        if (! $order || (int) $order['supplier_id'] !== (int) $user['id'] || $order['order_status'] !== 'completed' || ! empty($order['rating_id'])) {
            return redirect()->back()->with('error', 'This order cannot be rated.');
        }

        $pRating = max(1, min(5, (int) $this->request->getPost('product_rating')));
        $fRating = max(1, min(5, (int) $this->request->getPost('farmer_rating')));
        $pComment = trim((string) $this->request->getPost('product_comment'));
        $fComment = trim((string) $this->request->getPost('farmer_comment'));

        $db = \Config\Database::connect();
        $db->transStart();
        $db->table('order_ratings')->insert([
            'order_id'        => $orderId,
            'supplier_id'     => (int) $user['id'],
            'farmer_id'       => (int) $order['farmer_id'],
            'listing_id'      => (int) $order['listing_id'],
            'product_rating'  => $pRating,
            'farmer_rating'   => $fRating,
            'product_comment' => $pComment ?: null,
            'farmer_comment'  => $fComment ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $listingModel->updateProductRating((int) $order['listing_id'], $pRating);
        $userModel->updateFarmerRating((int) $order['farmer_id'], $fRating);
        $db->transComplete();

        return redirect()->to(site_url('supplier/orders'))->with('success', 'Thank you! Your product and farmer ratings have been saved.');
    }

    public function chat()
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $orders = $orderModel->getOrdersForSupplier((int) $user['id']);
        $activeOrderId = (int) ($this->request->getGet('order_id') ?: ($orders[0]['id'] ?? 0));
        $activeOrder = $activeOrderId > 0 ? $orderModel->getOrderWithDetails($activeOrderId) : null;
        if ($activeOrder && (int) $activeOrder['supplier_id'] !== (int) $user['id']) {
            $activeOrder = null;
        }
        $messages = $activeOrder ? $orderModel->getOrderMessages((int) $activeOrder['id']) : [];

        return $this->renderPortal('supplier/chat', [
            'pageTitle'   => 'Messages & Farmer Chat — A.N.I.H.A.N.',
            'activeNav'   => 'chat',
            'orders'      => $orders,
            'activeOrder' => $activeOrder,
            'messages'    => $messages,
        ]);
    }

    public function sendMessage()
    {
        $user = $this->currentUser();
        $orderId = (int) $this->request->getPost('order_id');
        $message = trim((string) $this->request->getPost('message'));

        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);
        if (! $order || (int) $order['supplier_id'] !== (int) $user['id'] || $message === '') {
            return redirect()->back()->with('error', 'Unable to send message.');
        }

        $orderModel->addMessage($orderId, (int) $user['id'], $message);
        return redirect()->to(site_url('supplier/chat?order_id=' . $orderId));
    }

    public function account()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $locationModel = new LocationModel();
        $freshUser = $userModel->getFullUserById((int) $user['id']);
        $this->setCurrentUser($freshUser);

        return $this->renderPortal('supplier/account', [
            'pageTitle' => 'Supplier Account & Weather — A.N.I.H.A.N.',
            'activeNav' => 'account',
            'profile'   => $freshUser,
            'barangays' => $locationModel->getAllBarangaysWithHierarchy(),
        ]);
    }

    public function updateAccount()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $fullName = trim((string) $this->request->getPost('full_name'));
        $businessName = trim((string) $this->request->getPost('business_name'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));
        $barangayName = trim((string) $this->request->getPost('barangay_name'));
        $municipalityName = trim((string) $this->request->getPost('municipality_name'));
        $provinceName = trim((string) $this->request->getPost('province_name'));

        if ($fullName === '' || $email === '' || $mobile === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Enter a name, valid email address, and mobile number.');
        }
        if (! $userModel->isEmailAvailable($email, (int) $user['id'])) {
            return redirect()->back()->with('error', 'That email address is already in use.');
        }

        $photoUpload = $this->storeProfilePhotoUpload();
        if ($photoUpload['error'] !== null) {
            return redirect()->back()->with('error', $photoUpload['error']);
        }

        $barangayId = $locationModel->findOrCreateBarangay($barangayName, $municipalityName, $provinceName);

        $userFields = [
            'full_name'     => $fullName,
            'email'         => $email,
            'mobile_number' => $mobile,
            'barangay_id'   => $barangayId,
            'purok_street'  => $purok,
        ];
        if ($photoUpload['url'] !== null) {
            $userFields['avatar_url'] = $photoUpload['url'];
        }

        $userModel->updateProfileDetails((int) $user['id'], $userFields, [
            'business_name' => $businessName,
            'stall_address' => $purok,
        ]);

        $updated = $userModel->getFullUserById((int) $user['id']);
        $this->setCurrentUser($updated);

        return redirect()->to(site_url('supplier/account'))->with('success', 'Supplier profile updated!');
    }
}
