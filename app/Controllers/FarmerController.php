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
        $allListings = $listingModel->getListingsByFarmer((int) $user['id'], 'all');
        $filteredListings = $typeFilter === 'all'
            ? $allListings
            : $listingModel->getListingsByFarmer((int) $user['id'], $typeFilter);

        $barangayPrices = $priceModel->getActivePricesForBarangay((int) $user['barangay_id']);
        $categories = $priceModel->getCategories();

        return $this->renderPortal('farmer/sell', [
            'pageTitle'      => 'My Farm Listings — A.N.I.H.A.N.',
            'activeNav'      => 'sell',
            'allListings'    => $allListings,
            'listings'       => $filteredListings,
            'typeFilter'     => $typeFilter,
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
        $categoryId = (int) $this->request->getPost('category_id');
        $productName = trim((string) $this->request->getPost('product_name'));
        $englishName = trim((string) $this->request->getPost('english_name'));
        $pricingMethod = trim((string) $this->request->getPost('pricing_method'));
        $totalQty = (int) $this->request->getPost('total_qty');
        $minOrderQty = (int) $this->request->getPost('min_order_qty');
        $maxOrderQty = (int) $this->request->getPost('max_order_qty');
        $startDate = trim((string) $this->request->getPost('selling_start_date'));
        $endDate = trim((string) $this->request->getPost('selling_end_date'));
        $pickupAddress = trim((string) $this->request->getPost('pickup_address'));
        $photoUrl = trim((string) $this->request->getPost('photo_url'));
        $details = trim((string) $this->request->getPost('details'));
        $livestockWeight = $this->request->getPost('livestock_weight_kg');

        if ($totalQty < 1 || $minOrderQty < 1) {
            return redirect()->back()->with('error', 'Total quantity and minimum order quantity must be at least 1.');
        }
        if ($maxOrderQty < $minOrderQty) {
            return redirect()->back()->with('error', 'Maximum order quantity must be greater than or equal to the minimum order quantity.');
        }
        if ($maxOrderQty > $totalQty) {
            return redirect()->back()->with('error', 'Maximum order quantity cannot exceed the total available quantity.');
        }

        if ($startDate === '' || $endDate === '' || $endDate < $startDate) {
            return redirect()->back()->with('error', 'Selling end date must be on or after the selling start date.');
        }

        // Authoritative Barangay Pricing Lookup (Agri-Worker set price for farmer's barangay)
        $unitPrice = (float) $this->request->getPost('unit_price');
        if ($barangayPriceId > 0) {
            $bp = $priceModel->findPriceWithCategory($barangayPriceId);
            if ($bp && (int) $bp['barangay_id'] === (int) $user['barangay_id']) {
                $unitPrice = (float) $bp['unit_price'];
                $pricingMethod = $bp['pricing_method'];
                $categoryId = (int) $bp['category_id'];
                if ($productName === '') {
                    $productName = $bp['product_name'];
                }
                if ($englishName === '' && ! empty($bp['english_name'])) {
                    $englishName = $bp['english_name'];
                }
            }
        }

        if ($unitPrice <= 0) {
            return redirect()->back()->with('error', 'Barangay unit price must be greater than zero. Ask your Agri-Worker to set the barangay price.');
        }

        $unitLabel = match ($pricingMethod) {
            'per_sack'          => 'sack',
            'per_kg_liveweight' => 'head',
            'per_egg'           => 'egg',
            default             => 'kg',
        };

        $weightVal = null;
        if ($pricingMethod === 'per_kg_liveweight') {
            $weightVal = (float) ($livestockWeight ?? 0);
            if ($weightVal <= 0) {
                return redirect()->back()->with('error', 'Please enter the livestock weight in kilograms (kg).');
            }
        }

        if ($photoUrl === '') {
            $photoUrl = match ($pricingMethod) {
                'per_kg_liveweight' => 'https://images.unsplash.com/photo-1516467508483-a7212febe31a?w=600&q=80',
                'per_egg'           => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&q=80',
                default             => 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80',
            };
        }

        $status = ($endDate < date('Y-m-d')) ? 'closed' : 'active';

        $payload = [
            'farmer_id'           => (int) $user['id'],
            'barangay_price_id'   => $barangayPriceId > 0 ? $barangayPriceId : null,
            'category_id'         => $categoryId ?: 1,
            'barangay_id'         => (int) $user['barangay_id'],
            'product_name'        => $productName,
            'english_name'        => $englishName ?: null,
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
            'tag_label'           => $status === 'closed' ? 'Ended' : 'Supplier Pickup',
            'details'             => $details,
            'status'              => $status,
            'closed_at'           => $status === 'closed' ? date('Y-m-d H:i:s') : null,
        ];

        if ($listingId > 0) {
            $existing = $listingModel->find($listingId);
            if (! $existing || (int) $existing['farmer_id'] !== (int) $user['id']) {
                return redirect()->back()->with('error', 'Listing not found.');
            }
            $payload['available_qty'] = min((int) $existing['available_qty'], $totalQty);
            if ($payload['available_qty'] === 0 && $totalQty > (int) $existing['total_qty']) {
                $payload['available_qty'] = $totalQty - (int) $existing['total_qty'];
            }
            $listingModel->update($listingId, $payload);
            return redirect()->to(site_url('farmer/sell'))->with('success', 'Listing updated successfully!');
        }

        $payload['available_qty'] = $totalQty;
        $listingModel->insert($payload);
        return redirect()->to(site_url('farmer/sell'))->with('success', 'New harvest/livestock listing published!');
    }

    public function toggleListing(int $listingId)
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $listing = $listingModel->find($listingId);
        if (! $listing || (int) $listing['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Listing not found.');
        }

        if ($listing['selling_end_date'] < date('Y-m-d')) {
            return redirect()->back()->with('error', 'Cannot reactivate a listing whose selling period has ended. Please update the selling end date.');
        }

        $newStatus = $listing['status'] === 'active' ? 'inactive' : 'active';
        $listingModel->update($listingId, ['status' => $newStatus]);
        return redirect()->to(site_url('farmer/sell'))->with('success', "Listing marked as {$newStatus}.");
    }

    public function deleteListing(int $listingId)
    {
        $user = $this->currentUser();
        $listingModel = new ListingModel();
        $listing = $listingModel->find($listingId);
        if (! $listing || (int) $listing['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Listing not found.');
        }

        $orderCount = (new OrderModel())->where('listing_id', $listingId)->countAllResults();
        if ($orderCount > 0) {
            $listingModel->update($listingId, ['status' => 'inactive']);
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
            'pageTitle'    => 'Incoming Supplier Pickup Orders — A.N.I.H.A.N.',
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

        $note = trim((string) $this->request->getPost('decision_note')) ?: 'Order accepted for scheduled supplier pickup.';
        $orderModel->update($orderId, [
            'order_status'         => 'accepted',
            'current_step'         => 2,
            'farmer_decision_note' => $note,
            'decided_at'           => date('Y-m-d H:i:s'),
        ]);
        $orderModel->addMessage($orderId, (int) $user['id'], "Farmer accepted Order #{$order['order_code']} for pickup on {$order['preferred_pickup_date']}. {$note}");

        return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} accepted!");
    }

    public function rejectOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $listingModel = new ListingModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['farmer_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Order not found.');
        }
        if (! in_array($order['order_status'], ['pending', 'accepted'], true) || (int) $order['current_step'] >= 5) {
            return redirect()->back()->with('error', 'Completed or already closed orders cannot be rejected.');
        }

        $reason = trim((string) $this->request->getPost('decision_note')) ?: 'Farmer declined the order on pickup review.';

        $db = \Config\Database::connect();
        $db->transStart();
        $orderModel->update($orderId, [
            'order_status'         => 'rejected',
            'farmer_decision_note' => $reason,
            'decided_at'           => date('Y-m-d H:i:s'),
        ]);
        $listing = $listingModel->find((int) $order['listing_id']);
        if ($listing) {
            $listingModel->update((int) $listing['id'], [
                'available_qty' => (int) $listing['available_qty'] + (int) $order['quantity_ordered'],
            ]);
        }
        $orderModel->addMessage($orderId, (int) $user['id'], "Order #{$order['order_code']} was rejected by the farmer. Reason: {$reason}. Stock restored.");
        $db->transComplete();

        return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} rejected and inventory restored.");
    }

    public function advanceOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['farmer_id'] !== (int) $user['id'] || $order['order_status'] !== 'accepted') {
            return redirect()->back()->with('error', 'Only accepted orders can advance.');
        }

        $step = (int) $order['current_step'];
        if ($step < 5) {
            $newStep = $step + 1;
            $update = ['current_step' => $newStep];
            if ($newStep === 5) {
                $update['order_status'] = 'completed';
                $update['completed_at'] = date('Y-m-d H:i:s');
            }
            $orderModel->update($orderId, $update);
            $labels = order_step_labels();
            $lbl = $labels[$newStep - 1] ?? 'Updated';
            $orderModel->addMessage($orderId, (int) $user['id'], "Status update: Order #{$order['order_code']} marked as \"{$lbl}\".");
            return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} advanced to \"{$lbl}\".");
        }

        return redirect()->to(site_url('farmer/orders'));
    }

    public function revertOrder(int $orderId)
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);

        if (! $order || (int) $order['farmer_id'] !== (int) $user['id'] || ! in_array($order['order_status'], ['accepted', 'completed'], true)) {
            return redirect()->back()->with('error', 'Cannot revert this order.');
        }

        $step = (int) $order['current_step'];
        if ($step > 2) {
            $newStep = $step - 1;
            $orderModel->update($orderId, [
                'current_step' => $newStep,
                'order_status' => 'accepted',
                'completed_at' => null,
            ]);
            $labels = order_step_labels();
            $lbl = $labels[$newStep - 1] ?? 'Previous';
            $orderModel->addMessage($orderId, (int) $user['id'], "Correction update: Reverted Order #{$order['order_code']} back to \"{$lbl}\".");
            return redirect()->to(site_url('farmer/orders'))->with('success', "Order #{$order['order_code']} reverted to \"{$lbl}\".");
        }

        return redirect()->to(site_url('farmer/orders'));
    }

    public function shop()
    {
        $listingModel = new ListingModel();
        $cat = (string) ($this->request->getGet('cat') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $listings = $listingModel->getActiveMarketplaceListings([
            'type' => $cat,
            'q'    => $q,
        ]);

        return $this->renderPortal('farmer/shop', [
            'pageTitle' => 'Market Hub & Barangay Prices — A.N.I.H.A.N.',
            'activeNav' => 'shop',
            'listings'  => $listings,
            'cat'       => $cat,
            'q'         => $q,
        ]);
    }

    public function chat()
    {
        $user = $this->currentUser();
        $orderModel = new OrderModel();
        $orders = $orderModel->getOrdersForFarmer((int) $user['id']);
        $activeOrderId = (int) ($this->request->getGet('order_id') ?: ($orders[0]['id'] ?? 0));
        $activeOrder = $activeOrderId > 0 ? $orderModel->getOrderWithDetails($activeOrderId) : null;
        if ($activeOrder && (int) $activeOrder['farmer_id'] !== (int) $user['id']) {
            $activeOrder = null;
        }
        $messages = $activeOrder ? $orderModel->getOrderMessages((int) $activeOrder['id']) : [];

        return $this->renderPortal('farmer/chat', [
            'pageTitle'   => 'Messages & Supplier Chat — A.N.I.H.A.N.',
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
        if (! $order || (int) $order['farmer_id'] !== (int) $user['id'] || $message === '') {
            return redirect()->back()->with('error', 'Unable to send message.');
        }

        $orderModel->addMessage($orderId, (int) $user['id'], $message);
        return redirect()->to(site_url('farmer/chat?order_id=' . $orderId));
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
        $rsbsa = trim((string) $this->request->getPost('rsbsa_number'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));
        $barangayName = trim((string) $this->request->getPost('barangay_name'));
        $municipalityName = trim((string) $this->request->getPost('municipality_name'));
        $provinceName = trim((string) $this->request->getPost('province_name'));
        $avatarUrl = trim((string) $this->request->getPost('avatar_url'));

        $barangayId = $locationModel->findOrCreateBarangay($barangayName, $municipalityName, $provinceName);

        $userFields = [
            'full_name'     => $fullName,
            'email'         => $email,
            'mobile_number' => $mobile,
            'barangay_id'   => $barangayId,
            'purok_street'  => $purok,
        ];
        if ($avatarUrl !== '') {
            $userFields['avatar_url'] = $avatarUrl;
        }

        $userModel->updateProfileDetails((int) $user['id'], $userFields, [
            'farm_name'        => $farmName,
            'rsbsa_number'     => $rsbsa,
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
