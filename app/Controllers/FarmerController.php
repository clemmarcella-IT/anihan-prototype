<?php

namespace App\Controllers;

use App\Models\BarangayPriceModel;
use App\Models\ListingModel;
use App\Models\LocationModel;
use App\Models\OrderModel;
use App\Models\UserModel;

class FarmerController extends BaseController
{
    public function index()
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $orderModel = new OrderModel();

        $listings = $listingModel->getListingsByFarmer((int) $user['id']);
        $orders = $orderModel->getOrdersForFarmer((int) $user['id']);

        $activeListings = array_values(array_filter($listings, fn ($l) => $l['status'] === 'active'));
        $pendingOrders = array_values(array_filter($orders, fn ($o) => $o['order_status'] === 'pending'));
        $incomingOrders = array_values(array_filter($orders, fn ($o) => in_array($o['order_status'], ['pending', 'accepted'], true)));
        $completedOrders = array_values(array_filter($orders, fn ($o) => $o['order_status'] === 'completed'));
        $projectedSales = array_reduce($orders, fn ($s, $o) => $s + (! in_array($o['order_status'], ['rejected', 'cancelled'], true) ? (float) $o['total_amount'] : 0), 0.0);

        return $this->renderPortal('farmer/dashboard', [
            'pageTitle'       => 'Farmer Dashboard — A.N.I.H.A.N.',
            'activeNav'       => 'dashboard',
            'listings'        => $listings,
            'activeCount'     => count($activeListings),
            'orders'          => $orders,
            'pendingCount'    => count($pendingOrders),
            'incomingCount'   => count($incomingOrders),
            'completedCount'  => count($completedOrders),
            'projectedSales'  => $projectedSales,
        ]);
    }

    public function sell()
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $priceModel = new BarangayPriceModel();

        $typeFilter = (string) ($this->request->getGet('type') ?? 'all');
        $listingStateFilter = (string) ($this->request->getGet('listing_state') ?? 'current');
        if (! in_array($listingStateFilter, ['current', 'recent'], true)) {
            $listingStateFilter = 'current';
        }
        $allFarmerListings = $listingModel->getListingsByFarmer((int) $user['id'], 'all');
        $today = date('Y-m-d');
        $currentListings = [];
        $recentListings = [];

        foreach ($allFarmerListings as $listing) {
            $hasOrdersInProgress = (int) ($listing['in_progress_order_count'] ?? 0) > 0;
            $isRecent = ! $hasOrdersInProgress && (
                $listing['status'] !== 'active'
                || (int) $listing['available_qty'] <= 0
                || $listing['selling_end_date'] < $today
            );
            if ($isRecent) {
                $recentListings[] = $listing;
            } else {
                $currentListings[] = $listing;
            }
        }

        $allListings = $listingStateFilter === 'recent' ? $recentListings : $currentListings;
        $filteredListings = $typeFilter === 'all'
            ? $allListings
            : array_values(array_filter(
                $allListings,
                static fn ($listing) => $listing['product_type'] === $typeFilter
            ));

        $barangayPrices = $priceModel->getActivePricesForBarangay((int) $user['barangay_id']);
        $categories = $priceModel->getCategories();

        return $this->renderPortal('farmer/sell', [
            'pageTitle'      => 'My Farm Listings — A.N.I.H.A.N.',
            'activeNav'      => 'sell',
            'allListings'    => $allListings,
            'listings'       => $filteredListings,
            'typeFilter'     => $typeFilter,
            'listingStateFilter' => $listingStateFilter,
            'recentCount'    => count($recentListings),
            'barangayPrices' => $barangayPrices,
            'categories'     => $categories,
        ]);
    }

    public function saveListing()
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $priceModel = new BarangayPriceModel();

        $listingId = (int) $this->request->getPost('listing_id');
        $barangayPriceId = (int) $this->request->getPost('barangay_price_id');
        $totalQty = (int) $this->request->getPost('total_qty');
        $minOrderQty = (int) $this->request->getPost('min_order_qty');
        $maxOrderQty = (int) $this->request->getPost('max_order_qty');
        $startDate = trim((string) $this->request->getPost('selling_start_date'));
        $endDate = trim((string) $this->request->getPost('selling_end_date'));
        $pickupAddress = trim((string) $this->request->getPost('pickup_address'));
        $details = trim((string) $this->request->getPost('details'));
        $livestockWeight = $this->request->getPost('livestock_weight_kg');

        if ($totalQty < 1) {
            return redirect()->back()->with('error', 'Total available quantity must be at least 1.');
        }

        if ($startDate === '' || $endDate === '' || $endDate < $startDate) {
            return redirect()->back()->with('error', 'Selling end date must be on or after the selling start date.');
        }

        $existing = null;
        if ($listingId > 0) {
            $existing = $listingModel->find($listingId);
            if (! $existing || (int) $existing['farmer_id'] !== (int) $user['id']) {
                return redirect()->back()->with('error', 'Listing not found.');
            }
        }

        if ($barangayPriceId <= 0) {
            return redirect()->back()->with('error', 'Select a product with a price set by your Agri-Worker before publishing.');
        }

        $barangayPrice = $priceModel->findPriceWithCategory($barangayPriceId);
        $sameExistingRule = $existing && (int) $existing['barangay_price_id'] === $barangayPriceId;
        if (! $barangayPrice || (int) $barangayPrice['barangay_id'] !== (int) $user['barangay_id']) {
            return redirect()->back()->with('error', 'That price rule does not belong to your barangay.');
        }
        if ((int) $barangayPrice['is_active'] !== 1 && ! $sameExistingRule) {
            return redirect()->back()->with('error', 'Choose an active barangay price set by your Agri-Worker.');
        }

        $productName = (string) $barangayPrice['product_name'];
        $categoryId = (int) $barangayPrice['category_id'];
        $pricingMethod = resolve_pricing_method($barangayPrice);
        $englishName = $barangayPrice['english_name'] ?: null;
        if ($sameExistingRule && ! empty($existing['english_name'])) {
            $englishName = $existing['english_name'];
        }

        $unitPrice = (float) $barangayPrice['unit_price'];
        $usingArchivedListingRate = false;
        if ((int) $barangayPrice['is_active'] !== 1 && $sameExistingRule) {
            $unitPrice = (float) $existing['unit_price'];
            $usingArchivedListingRate = true;
            if ($pricingMethod === 'per_egg' && $existing['unit_label'] === 'egg') {
                $unitPrice *= eggs_per_tray();
            }
        }
        if ($productName === '' || $categoryId <= 0 || $unitPrice <= 0
            || ! in_array($pricingMethod, ['per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg'], true)) {
            return redirect()->back()->with('error', 'The selected barangay price rule is invalid. Ask your Agri-Worker to review it.');
        }

        $unitLabel = match ($pricingMethod) {
            'per_sack'          => 'sack',
            'per_kg_liveweight' => 'head',
            'per_egg'           => 'tray',
            default             => 'kg',
        };
        if ($pricingMethod === 'per_egg' && ! $usingArchivedListingRate && $barangayPrice['unit_label'] === 'egg') {
            $unitPrice *= eggs_per_tray();
        }

        if ($pricingMethod === 'per_kg_liveweight') {
            $minOrderQty = 1;
            $maxOrderQty = $totalQty;
        } elseif ($minOrderQty < 1 || $maxOrderQty < $minOrderQty || $maxOrderQty > $totalQty) {
            return redirect()->back()->with('error', 'For crops and eggs, set order limits between 1 and the total available quantity.');
        }

        $weightVal = null;
        if ($pricingMethod === 'per_kg_liveweight') {
            $weightVal = (float) ($livestockWeight ?? 0);
            if ($weightVal <= 0) {
                return redirect()->back()->with('error', 'Please enter the livestock weight in kilograms (kg).');
            }
        }

        $photoUploads = $this->storeProductPhotoUploads();
        if ($photoUploads['error'] !== null) {
            return redirect()->back()->with('error', $photoUploads['error']);
        }
        if ($photoUploads['paths'] !== []) {
            $photoUrl = json_encode($photoUploads['paths'], JSON_UNESCAPED_SLASHES);
        } elseif ($existing) {
            $photoUrl = $existing['photo_url'];
        } else {
            return redirect()->back()->with('error', 'Upload at least one product photo before publishing the listing.');
        }

        $payload = [
            'farmer_id'           => (int) $user['id'],
            'barangay_price_id'   => $barangayPriceId > 0 ? $barangayPriceId : null,
            'category_id'         => $categoryId ?: 1,
            'barangay_id'         => (int) $user['barangay_id'],
            'product_name'        => $productName,
            'english_name'        => $englishName,
            'pricing_method'      => $pricingMethod,
            'unit_label'          => $unitLabel,
            'unit_price'          => $unitPrice,
            'livestock_weight_kg' => $weightVal,
            'total_qty'           => $totalQty,
            'min_order_qty'       => $minOrderQty,
            'max_order_qty'       => $maxOrderQty,
            'selling_start_date'  => $startDate,
            'selling_end_date'    => $endDate,
            'pickup_address'      => $pickupAddress ?: ($user['full_address'] ?? 'Farm Gate Pickup'),
            'photo_url'           => $photoUrl,
            'tag_label'           => 'Customer Pickup',
            'details'             => $details,
            'status'              => 'active',
            'closed_at'           => null,
        ];

        if ($listingId > 0) {
            $payload['available_qty'] = min((int) $existing['available_qty'], $totalQty);
            if ($payload['available_qty'] === 0 && $totalQty > (int) $existing['total_qty']) {
                $payload['available_qty'] = $totalQty - (int) $existing['total_qty'];
            }
        } else {
            $payload['available_qty'] = $totalQty;
        }

        if ($endDate < date('Y-m-d') || $payload['available_qty'] <= 0) {
            $payload['status'] = 'inactive';
            $payload['closed_at'] = date('Y-m-d H:i:s');
            $payload['tag_label'] = $endDate < date('Y-m-d') ? 'Ended' : 'Out of Stock';
        }

        if ($listingId > 0) {
            $listingModel->update($listingId, $payload);
            return redirect()->to(site_url('farmer/sell'))->with('success', 'Listing updated successfully!');
        }

        $listingModel->insert($payload);
        return redirect()->to(site_url('farmer/sell'))->with('success', 'New harvest/livestock listing published!');
    }

    public function deleteListing(int $listingId)
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $listing = $listingModel->find($listingId);
        if (! $listing || (int) $listing['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Listing not found.');
        }

        $orderModel = new OrderModel();
        if ($orderModel->getInProgressOrderCountForListing($listingId) > 0) {
            $listingModel->update($listingId, [
                'status'    => 'inactive',
                'closed_at' => date('Y-m-d H:i:s'),
                'tag_label' => 'Archived',
            ]);
            return redirect()->to(site_url('farmer/sell'))->with('success', 'Listing removed from the marketplace. Existing orders can still be completed.');
        }
        $orderCount = $orderModel->where('listing_id', $listingId)->countAllResults();
        if ($orderCount > 0) {
            $listingModel->update($listingId, [
                'status'    => 'inactive',
                'closed_at' => date('Y-m-d H:i:s'),
                'tag_label' => 'Archived',
            ]);
            return redirect()->to(site_url('farmer/sell'))->with('success', 'Listing has existing orders and was deactivated instead of deleted.');
        }

        $listingModel->delete($listingId);
        return redirect()->to(site_url('farmer/sell'))->with('success', 'Listing removed.');
    }

    public function orders()
    {
        $user = $this->currentUser();
        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');

        $orderModel = new OrderModel();
        $allOrders = $orderModel->getOrdersForFarmer((int) $user['id'], 'all');
        $orders = $statusFilter === 'all'
            ? $allOrders
            : $orderModel->getOrdersForFarmer((int) $user['id'], $statusFilter);

        return $this->renderPortal('farmer/orders', [
            'pageTitle'    => 'Incoming Customer Pickup Orders — A.N.I.H.A.N.',
            'activeNav'    => 'orders',
            'allOrders'    => $allOrders,
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function acceptOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Order not found.');
        }
        if ($order['order_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be accepted.');
        }

        $database = \Config\Database::connect();
        $database->transBegin();

        $note = trim((string) $this->request->getPost('decision_note')) ?: 'Order accepted for scheduled customer pickup.';
        $updated = $database->table('orders')
            ->where('id', $orderId)
            ->where('order_status', 'pending')
            ->update([
                'order_status'         => 'accepted',
                'current_step'         => 3,
                'farmer_decision_note' => $note,
                'decided_at'           => date('Y-m-d H:i:s'),
            ]);
        if (! $updated || $database->affectedRows() !== 1) {
            $database->transRollback();
            return redirect()->back()->with('error', 'This order is no longer pending.');
        }
        $orderModel->addMessage($orderId, (int) $user['id'], "Farmer accepted Order #{$order['order_code']} for pickup on {$order['preferred_pickup_date']}. {$note}");
        $database->transComplete();
        if (! $database->transStatus()) {
            return redirect()->back()->with('error', 'The order could not be accepted. Please try again.');
        }

        return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} accepted!");
    }

    public function rejectOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Order not found.');
        }
        if ($order['order_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be rejected.');
        }

        $reason = trim((string) $this->request->getPost('decision_note')) ?: 'Farmer declined the order on pickup review.';

        $db = \Config\Database::connect();
        $db->transBegin();
        $db->table('orders')
            ->where('id', $orderId)
            ->where('order_status', 'pending')
            ->update([
                'order_status'         => 'rejected',
                'farmer_decision_note' => $reason,
                'decided_at'           => date('Y-m-d H:i:s'),
            ]);
        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->back()->with('error', 'This order is no longer pending and cannot be rejected.');
        }
        if (! (new ListingModel())->releaseOrderStock((int) $order['listing_id'], (int) $order['quantity_ordered'])) {
            $db->transRollback();
            return redirect()->back()->with('error', 'The order was not rejected because its stock could not be restored.');
        }
        $orderModel->addMessage($orderId, (int) $user['id'], "Order #{$order['order_code']} was rejected by the farmer. Reason: {$reason}. Reserved quantity is available again.");
        $db->transCommit();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'The order could not be rejected. Please try again.');
        }

        return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} rejected; its quantity is available for ordering again.");
    }

    public function account()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $orderModel = new OrderModel();
        $locationModel = new LocationModel();

        $freshUser = $userModel->getFullUserById((int) $user['id']);
        // Preserve assisted flag if active
        if (! empty($user['switched_from_ag_worker'])) {
            $freshUser['switched_from_ag_worker'] = true;
            $freshUser['assisted_by_name'] = $user['assisted_by_name'] ?? 'Agri-Worker';
        }
        $this->setCurrentUser($freshUser);

        return $this->renderPortal('farmer/account', [
            'pageTitle' => 'Farm Profile & Weather — A.N.I.H.A.N.',
            'activeNav' => 'account',
            'profile'   => $freshUser,
            'reviews'   => $orderModel->getReviewsForFarmer((int) $user['id'], 20),
            'barangays' => $locationModel->getAllBarangaysWithHierarchy(),
        ]);
    }

    public function updateAccount()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $fullName = trim((string) $this->request->getPost('full_name'));
        $farmName = trim((string) $this->request->getPost('farm_name'));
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

        if (! empty($user['switched_from_ag_worker'])) {
            $workerBackup = $this->session->get('ag_worker_backup');
            $worker = ! empty($workerBackup['id'])
                ? $userModel->getFullUserById((int) $workerBackup['id'])
                : null;
            if (! $worker || $worker['role_code'] !== 'ag_worker'
                || (int) ($worker['barangay_id'] ?? 0) <= 0
                || (int) $worker['barangay_id'] !== (int) $user['barangay_id']) {
                return redirect()->back()->with('error', 'Access denied: assisted profile updates must stay within the Agri-Worker assigned barangay.');
            }
            $barangayId = (int) $worker['barangay_id'];
            $assignedBarangay = $locationModel->getBarangayDetails($barangayId);
            if (! $assignedBarangay) {
                return redirect()->back()->with('error', 'The Agri-Worker assigned barangay could not be found.');
            }
            $barangayName = $assignedBarangay['barangay_name'];
            $municipalityName = $assignedBarangay['municipality_name'];
            $provinceName = $assignedBarangay['province_name'];
        } else {
            $barangayId = $locationModel->findOrCreateBarangay($barangayName, $municipalityName, $provinceName);
        }

        $photoUpload = $this->storeProfilePhotoUpload();
        if ($photoUpload['error'] !== null) {
            return redirect()->back()->with('error', $photoUpload['error']);
        }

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
            'farm_name'        => $farmName,
            'pickup_landmarks' => $purok . ', ' . $barangayName . ', ' . $municipalityName,
        ]);

        $updated = $userModel->getFullUserById((int) $user['id']);
        if (! empty($user['switched_from_ag_worker'])) {
            $updated['switched_from_ag_worker'] = true;
            $updated['assisted_by_name'] = $user['assisted_by_name'] ?? 'Agri-Worker';
        }
        $this->setCurrentUser($updated);

        return redirect()->to(site_url('farmer/account'))->with('success', 'Farm profile updated!');
    }
}
