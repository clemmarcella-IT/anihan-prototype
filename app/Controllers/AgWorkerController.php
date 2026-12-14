<?php

namespace App\Controllers;

use App\Models\BarangayPriceModel;
use App\Models\ListingModel;
use App\Models\LocationModel;
use App\Models\OrderModel;
use App\Models\UserModel;

class AgWorkerController extends BaseController
{
    public function index()
    {
        $user = $this->currentWorker();
        if (! $user) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $userModel = new UserModel();
        $listingModel = new ListingModel();
        $orderModel = new OrderModel();
        $adminContacts = $userModel->getAllAccounts([
            'role_code' => 'lgu_admin',
            'status'    => 'active',
        ]);

        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $orderFilter = (string) ($this->request->getGet('order_filter') ?? 'all');
        if (! in_array($orderFilter, ['all', 'pending'], true)) {
            $orderFilter = 'all';
        }
        $barangayId = (int) ($user['barangay_id'] ?? 0);

        $farmerFilters = [
            'role_code'             => 'farmer',
            'low_tech'              => true,
            'barangay_id'           => $barangayId,
        ];
        $allMyFarmers = $userModel->getAllAccounts($farmerFilters);

        $filteredFilters = $farmerFilters;
        if ($q !== '') {
            $filteredFilters['q'] = $q;
        }
        $filteredFarmers = $userModel->getAllAccounts($filteredFilters);

        $pendingOrderCounts = $orderModel->getPendingOrderCountsForFarmers(array_column($allMyFarmers, 'id'));
        foreach ($filteredFarmers as &$f) {
            $f['listing_count'] = count($listingModel->getListingsByFarmer((int) $f['id']));
            $f['pending_order_count'] = $pendingOrderCounts[(int) $f['id']] ?? 0;
        }
        unset($f);
        if ($orderFilter === 'pending') {
            $filteredFarmers = array_values(array_filter(
                $filteredFarmers,
                static fn ($farmer) => $farmer['pending_order_count'] > 0
            ));
        }

        $totalListings = 0;
        foreach ($allMyFarmers as $f) {
            $totalListings += count($listingModel->getListingsByFarmer((int) $f['id']));
        }

        return $this->renderPortal('ag_worker/dashboard', [
            'pageTitle'      => 'Agri-Worker Portal — Assisted Farmers — A.N.I.H.A.N.',
            'activeNav'      => 'farmers',
            'allMyFarmers'   => $allMyFarmers,
            'farmers'        => $filteredFarmers,
            'totalListings'  => $totalListings,
            'q'              => $q,
            'orderFilter'    => $orderFilter,
            'totalPendingOrders' => array_sum($pendingOrderCounts),
            'adminContacts'  => $adminContacts,
        ]);
    }

    public function registerFarmer()
    {
        $user = $this->currentWorker();
        if (! $user) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $fullName = trim((string) $this->request->getPost('full_name'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));
        $barangayId = (int) ($user['barangay_id'] ?? 0);
        $commodities = trim((string) $this->request->getPost('commodities'));

        if ($fullName === '' || $mobile === '') {
            return redirect()->back()->with('error', 'Farmer full name and mobile number are required.');
        }

        if ($barangayId <= 0 || ! $locationModel->getBarangayDetails($barangayId)) {
            return redirect()->back()->with('error', 'Your Agri-Worker account must have an assigned barangay before registering farmers.');
        }

        $roleId = $userModel->getRoleIdByCode('farmer');
        $userCode = $userModel->generateUserCode('farmer');
        $passCode = (string) random_int(100000, 999999);
        $email = strtolower(preg_replace('/[^a-z0-9]/i', '', $fullName)) . random_int(10, 99) . '@anihan.ph';

        $userModel->createUserWithProfile([
            'user_code'             => $userCode,
            'role_id'               => $roleId,
            'full_name'             => $fullName,
            'email'                 => $email,
            'mobile_number'         => $mobile,
            'password_hash'         => password_hash('password123', PASSWORD_BCRYPT),
            'pass_code'             => $passCode,
            'avatar_url'            => 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80',
            'barangay_id'           => $barangayId,
            'purok_street'          => $purok ?: 'Purok 1',
            'status'                => 'active',
            'is_low_tech'           => 1,
            'registered_by_user_id' => (int) $user['id'],
            'notes'                 => $commodities !== '' ? "Commodities: {$commodities}" : null,
        ], [
            'farm_name'        => $fullName . "'s Farmstead",
            'pickup_landmarks' => $purok,
        ]);

        return redirect()->to(site_url('ag-worker'))
            ->with('success', "Low-tech farmer account for {$fullName} (Pass Code: {$passCode}) created and ready to manage.");
    }

    public function assistFarmer(int $farmerId)
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $userModel = new UserModel();
        $farmer = $userModel->getFullUserById($farmerId);

        if (! $farmer || $farmer['role_code'] !== 'farmer') {
            return redirect()->back()->with('error', 'Farmer account not found.');
        }
        if ((int) ($worker['barangay_id'] ?? 0) <= 0
            || (int) ($farmer['barangay_id'] ?? 0) !== (int) $worker['barangay_id']
            || (int) ($farmer['is_low_tech'] ?? 0) !== 1) {
            return redirect()->back()->with('error', 'Access denied: You can only assist low-literacy farmers in your assigned barangay.');
        }
        if ($farmer['status'] === 'pending_approval') {
            $userModel->update($farmerId, ['status' => 'active']);
            $farmer['status'] = 'active';
        } elseif ($farmer['status'] !== 'active') {
            return redirect()->back()->with('error', 'This farmer account is not available for assisted listings.');
        }

        $this->session->set('ag_worker_backup', [
            'id'        => (int) $worker['id'],
            'full_name' => $worker['full_name'],
        ]);

        $farmer['switched_from_ag_worker'] = true;
        $farmer['assisted_by_name'] = $worker['full_name'];
        $this->setCurrentUser($farmer);

        return redirect()->to(site_url('farmer/sell'))
            ->with('success', "Now assisting {$farmer['full_name']} ({$farmer['barangay_name']}).");
    }

    public function account()
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }

        return $this->renderPortal('ag_worker/account', [
            'pageTitle' => 'Agri-Worker Profile — A.N.I.H.A.N.',
            'activeNav' => 'account',
            'profile'   => $worker,
        ]);
    }

    public function updateAccount()
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }

        $fullName = trim((string) $this->request->getPost('full_name'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));
        $userModel = new UserModel();

        if ($fullName === '' || $email === '' || $mobile === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Enter a name, valid email address, and mobile number.');
        }
        if (! $userModel->isEmailAvailable($email, (int) $worker['id'])) {
            return redirect()->back()->with('error', 'That email address is already in use.');
        }

        $photoUpload = $this->storeProfilePhotoUpload();
        if ($photoUpload['error'] !== null) {
            return redirect()->back()->with('error', $photoUpload['error']);
        }

        $userFields = [
            'full_name'     => $fullName,
            'email'         => $email,
            'mobile_number' => $mobile,
            'purok_street'  => $purok,
        ];
        if ($photoUpload['url'] !== null) {
            $userFields['avatar_url'] = $photoUpload['url'];
        }

        $userModel->updateProfileDetails((int) $worker['id'], $userFields);
        $updated = $userModel->getFullUserById((int) $worker['id']);
        $this->setCurrentUser($updated);

        return redirect()->to(site_url('ag-worker/account'))->with('success', 'Agri-Worker profile updated.');
    }

    public function pricing()
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $priceModel = new BarangayPriceModel();
        $barangayId = (int) ($worker['barangay_id'] ?? 0);
        $productType = (string) ($this->request->getGet('type') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        if ($barangayId <= 0) {
            return redirect()->back()->with('error', 'Your Agri-Worker account must have an assigned barangay to view pricing.');
        }

        return $this->renderPortal('ag_worker/pricing', [
            'pageTitle'   => 'Barangay Product Pricing — Agri-Worker — A.N.I.H.A.N.',
            'activeNav'   => 'pricing',
            'prices'      => $priceModel->getPricesWithDetails($barangayId, $productType, $q),
            'categories'  => $priceModel->getPricingTypeCategories(),
            'productType' => $productType,
            'q'           => $q,
        ]);
    }

    public function savePrice()
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $priceModel = new BarangayPriceModel();

        $priceId = (int) $this->request->getPost('price_id');
        $barangayId = (int) ($worker['barangay_id'] ?? 0);
        $categoryId = (int) $this->request->getPost('category_id');
        $productName = trim((string) $this->request->getPost('product_name'));
        $pricingMethod = trim((string) $this->request->getPost('pricing_method'));
        $unitPrice = (float) $this->request->getPost('unit_price');
        $effectiveDate = trim((string) $this->request->getPost('effective_date')) ?: date('Y-m-d');
        $category = $priceModel->findCategory($categoryId);

        if ($barangayId <= 0) {
            return redirect()->back()->with('error', 'Your Agri-Worker account must have an assigned barangay before setting prices.');
        }
        if (! $category || $productName === '' || $unitPrice <= 0) {
            return redirect()->back()->with('error', 'Category, product name, and a positive price are required.');
        }

        $allowedMethods = match ($category['product_type']) {
            'crop'      => ['per_kg', 'per_sack'],
            'livestock' => ['per_kg_liveweight'],
            'eggs'      => ['per_egg'],
            default     => [],
        };
        if (! in_array($pricingMethod, $allowedMethods, true)) {
            return redirect()->back()->with('error', 'Choose a pricing method that matches the selected product category.');
        }

        $unitLabel = match ($pricingMethod) {
            'per_sack'          => 'sack',
            'per_kg_liveweight' => 'head',
            'per_egg'           => 'tray',
            default             => 'kg',
        };

        $weightVal = null;

        $data = [
            'barangay_id'       => $barangayId,
            'category_id'       => $categoryId,
            'product_name'      => $productName,
            'english_name'      => null,
            'pricing_method'    => $pricingMethod,
            'unit_label'        => $unitLabel,
            'unit_price'        => $unitPrice,
            'default_weight_kg' => $weightVal,
            'set_by_worker_id'  => (int) $worker['id'],
            'effective_date'    => $effectiveDate,
            'is_active'         => 1,
        ];

        if ($priceId > 0) {
            $existingPrice = $priceModel->find($priceId);
            if (! $existingPrice || (int) $existingPrice['barangay_id'] !== $barangayId) {
                return redirect()->to(site_url('ag-worker/pricing'))
                    ->with('error', 'Access denied: You can only edit prices for your assigned barangay.');
            }
            $priceModel->update($priceId, $data);
            return redirect()->to(site_url('ag-worker/pricing'))
                ->with('success', "Updated barangay price for {$productName}.");
        }

        // Upsert on same barangay + product_name + pricing_method
        $existing = $priceModel->where('barangay_id', $barangayId)
            ->where('product_name', $productName)
            ->where('pricing_method', $pricingMethod)
            ->first();

        if ($existing) {
            $priceModel->update((int) $existing['id'], $data);
            return redirect()->to(site_url('ag-worker/pricing'))
                ->with('success', "Updated existing barangay price for {$productName}.");
        }

        $priceModel->insert($data);
        return redirect()->to(site_url('ag-worker/pricing'))
            ->with('success', "Saved barangay price for {$productName}!");
    }

    public function deletePrice(int $priceId)
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $barangayId = (int) ($worker['barangay_id'] ?? 0);
        $priceModel = new BarangayPriceModel();
        $price = $priceModel->find($priceId);
        if (! $price) {
            return redirect()->back()->with('error', 'Price record not found.');
        }
        if ($barangayId <= 0 || (int) $price['barangay_id'] !== $barangayId) {
            return redirect()->back()->with('error', 'Access denied: You can only manage prices for your assigned barangay.');
        }

        $listingCount = (new ListingModel())->where('barangay_price_id', $priceId)->countAllResults();
        if ($listingCount > 0) {
            $priceModel->update($priceId, ['is_active' => 0]);
            return redirect()->to(site_url('ag-worker/pricing'))->with('success', 'Price rule is used by listings and was archived.');
        }

        $priceModel->delete($priceId);
        return redirect()->to(site_url('ag-worker/pricing'))->with('success', 'Barangay price rule deleted.');
    }

    public function orders()
    {
        $user = $this->currentWorker();
        if (! $user) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }
        $orderModel = new OrderModel();

        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $barangayId = (int) ($user['barangay_id'] ?? 0);
        $allMyOrders = $orderModel->getOrdersForBarangay($barangayId, 'all', '');
        $orders = $orderModel->getOrdersForBarangay($barangayId, $statusFilter, $q);

        return $this->renderPortal('ag_worker/orders', [
            'pageTitle'    => 'Distribution Monitor — Assigned Barangay — A.N.I.H.A.N.',
            'activeNav'    => 'orders',
            'allMyOrders'  => $allMyOrders,
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
            'q'            => $q,
        ]);
    }

    public function acceptOrder(int $orderId)
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);
        if (! $order || ! $this->workerCanManageOrder($worker, $order)) {
            return redirect()->back()->with('error', 'Order not found in your assigned barangay.');
        }
        if ($order['order_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be accepted.');
        }

        $database = \Config\Database::connect();
        $database->transBegin();

        $note = 'Agri-Worker accepted the order after contacting the farmer.';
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
        $orderModel->addMessage($orderId, (int) $worker['id'], "Agri-Worker accepted Order #{$order['order_code']} for pickup on {$order['preferred_pickup_date']}. {$note}");
        $database->transComplete();
        if (! $database->transStatus()) {
            return redirect()->back()->with('error', 'The order could not be accepted. Please try again.');
        }

        return redirect()->to(site_url('ag-worker/orders'))->with('success', "Order #{$order['order_code']} accepted.");
    }

    public function rejectOrder(int $orderId)
    {
        $worker = $this->currentWorker();
        if (! $worker) {
            return redirect()->to(site_url('/'))->with('error', 'Your Agri-Worker account is no longer available.');
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getOrderWithDetails($orderId);
        if (! $order || ! $this->workerCanManageOrder($worker, $order)) {
            return redirect()->back()->with('error', 'Order not found in your assigned barangay.');
        }
        if ($order['order_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be rejected.');
        }

        $reason = trim((string) $this->request->getPost('decision_note')) ?: 'Agri-Worker rejected the order after reviewing it.';
        $database = \Config\Database::connect();
        $database->transBegin();
        $database->table('orders')
            ->where('id', $orderId)
            ->where('order_status', 'pending')
            ->update([
                'order_status'         => 'rejected',
                'farmer_decision_note' => $reason,
                'decided_at'           => date('Y-m-d H:i:s'),
            ]);
        if ($database->affectedRows() !== 1) {
            $database->transRollback();
            return redirect()->back()->with('error', 'This order is no longer pending and cannot be rejected.');
        }
        if (! (new ListingModel())->releaseOrderStock((int) $order['listing_id'], (int) $order['quantity_ordered'])) {
            $database->transRollback();
            return redirect()->back()->with('error', 'The order was not rejected because its stock could not be restored.');
        }
        $orderModel->addMessage($orderId, (int) $worker['id'], "Agri-Worker rejected Order #{$order['order_code']}. Reason: {$reason}. Reserved quantity is available again.");
        $database->transCommit();

        if (! $database->transStatus()) {
            return redirect()->back()->with('error', 'The order could not be rejected. Please try again.');
        }

        return redirect()->to(site_url('ag-worker/orders'))->with('success', "Order #{$order['order_code']} rejected; its quantity is available for ordering again.");
    }

    private function workerCanManageOrder(array $worker, array $order): bool
    {
        $farmer = (new UserModel())->getFullUserById((int) $order['farmer_id']);

        return $farmer !== null
            && $farmer['role_code'] === 'farmer'
            && (int) ($farmer['is_low_tech'] ?? 0) === 1
            && (int) ($farmer['barangay_id'] ?? 0) === (int) ($worker['barangay_id'] ?? 0);
    }

    private function currentWorker(): ?array
    {
        $sessionUser = $this->currentUser();
        if (! $sessionUser) {
            return null;
        }

        $worker = (new UserModel())->getFullUserById((int) $sessionUser['id']);
        if (! $worker || $worker['role_code'] !== 'ag_worker' || $worker['status'] !== 'active') {
            return null;
        }

        $this->setCurrentUser($worker);
        return $worker;
    }
}
