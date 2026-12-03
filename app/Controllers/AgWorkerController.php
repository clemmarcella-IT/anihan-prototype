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

        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $barangayId = (int) ($user['barangay_id'] ?? 0);

        $farmerFilters = [
            'role_code'             => 'farmer',
            'low_tech'              => true,
            'barangay_id'           => $barangayId,
        ];
        $allMyFarmers = $userModel->getAllAccounts($farmerFilters);

        $filteredFilters = $farmerFilters;
        if ($statusFilter !== 'all') {
            $filteredFilters['status'] = $statusFilter;
        }
        if ($q !== '') {
            $filteredFilters['q'] = $q;
        }
        $filteredFarmers = $userModel->getAllAccounts($filteredFilters);

        foreach ($filteredFarmers as &$f) {
            $f['listing_count'] = count($listingModel->getListingsByFarmer((int) $f['id']));
        }
        unset($f);

        $activeFarmers = array_filter($allMyFarmers, fn ($f) => $f['status'] === 'active');
        $pendingFarmers = array_filter($allMyFarmers, fn ($f) => $f['status'] === 'pending_approval');

        $totalListings = 0;
        foreach ($allMyFarmers as $f) {
            $totalListings += count($listingModel->getListingsByFarmer((int) $f['id']));
        }

        return $this->renderPortal('ag_worker/dashboard', [
            'pageTitle'      => 'Agri-Worker Portal — Assisted Farmers — A.N.I.H.A.N.',
            'activeNav'      => 'farmers',
            'allMyFarmers'   => $allMyFarmers,
            'farmers'        => $filteredFarmers,
            'activeCount'    => count($activeFarmers),
            'pendingCount'   => count($pendingFarmers),
            'totalListings'  => $totalListings,
            'statusFilter'   => $statusFilter,
            'q'              => $q,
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
        $rsbsa = trim((string) $this->request->getPost('rsbsa_number'));
        $notes = trim((string) $this->request->getPost('notes'));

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

        $fullNote = ($commodities !== '' ? "Commodities: {$commodities}. " : '') . ($notes ?: 'Low-tech grower assisted by Agri-Worker');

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
            'status'                => 'pending_approval',
            'is_low_tech'           => 1,
            'registered_by_user_id' => (int) $user['id'],
            'notes'                 => $fullNote,
        ], [
            'farm_name'        => $fullName . "'s Farmstead",
            'rsbsa_number'     => $rsbsa ?: null,
            'pickup_landmarks' => $purok,
        ]);

        return redirect()->to(site_url('ag-worker'))
            ->with('success', "Low-tech farmer account for {$fullName} (Pass Code: {$passCode}) created and submitted for LGU Admin approval.");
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
        if ($farmer['status'] !== 'active') {
            return redirect()->back()->with('error', 'Only Active (LGU-approved) farmers can be assisted for product listings.');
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
            'categories'  => $priceModel->getCategories(),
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

        if ($barangayId <= 0) {
            return redirect()->back()->with('error', 'Your Agri-Worker account must have an assigned barangay before setting prices.');
        }
        if ($categoryId <= 0 || $productName === '' || $unitPrice <= 0) {
            return redirect()->back()->with('error', 'Category, product name, and a positive price are required.');
        }

        if (! in_array($pricingMethod, ['per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg'], true)) {
            $pricingMethod = 'per_kg';
        }

        $unitLabel = match ($pricingMethod) {
            'per_sack'          => 'sack',
            'per_kg_liveweight' => 'head',
            'per_egg'           => 'egg',
            default             => 'kg',
        };

        // For livestock, Agri-Worker sets the per-kilo price only; Farmer sets livestock weight (kg) per listing.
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

    private function currentWorker(): ?array
    {
        $sessionUser = $this->currentUser();
        if (! $sessionUser) {
            return null;
        }

        $worker = (new UserModel())->getFullUserById((int) $sessionUser['id']);
        if (! $worker || $worker['role_code'] !== 'ag_worker') {
            return null;
        }

        $this->setCurrentUser($worker);
        return $worker;
    }
}
