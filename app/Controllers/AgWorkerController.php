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
        $user = $this->currentUser();
        $userModel = new UserModel();
        $listingModel = new ListingModel();
        $locationModel = new LocationModel();

        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $allMyFarmers = $userModel->getAllAccounts([
            'role_code'             => 'farmer',
            'low_tech'              => true,
            'registered_by_user_id' => (int) $user['id'],
        ]);

        $filteredFarmers = $userModel->getAllAccounts(array_filter([
            'role_code'             => 'farmer',
            'low_tech'              => true,
            'registered_by_user_id' => (int) $user['id'],
            'status'                => $statusFilter !== 'all' ? $statusFilter : null,
            'q'                     => $q !== '' ? $q : null,
        ]));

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
            'barangays'      => $locationModel->getAllBarangaysWithHierarchy(),
        ]);
    }

    public function registerFarmer()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $fullName = trim((string) $this->request->getPost('full_name'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));
        $barangayId = (int) $this->request->getPost('barangay_id');
        $commodities = trim((string) $this->request->getPost('commodities'));
        $rsbsa = trim((string) $this->request->getPost('rsbsa_number'));
        $notes = trim((string) $this->request->getPost('notes'));

        if ($fullName === '' || $mobile === '') {
            return redirect()->back()->with('error', 'Farmer full name and mobile number are required.');
        }

        if ($barangayId <= 0 || ! $locationModel->getBarangayDetails($barangayId)) {
            $barangayId = (int) ($user['barangay_id'] ?? 1);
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
        $worker = $this->currentUser();
        $userModel = new UserModel();
        $farmer = $userModel->getFullUserById($farmerId);

        if (! $farmer || $farmer['role_code'] !== 'farmer') {
            return redirect()->back()->with('error', 'Farmer account not found.');
        }
        if ((int) ($farmer['registered_by_user_id'] ?? 0) !== (int) $worker['id'] || (int) ($farmer['is_low_tech'] ?? 0) !== 1) {
            return redirect()->back()->with('error', 'Access denied: You can only access low-literacy farmer accounts that you created.');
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

    public function pricing()
    {
        $priceModel = new BarangayPriceModel();
        $locationModel = new LocationModel();

        $barangayId = (int) ($this->request->getGet('barangay_id') ?? 0);
        $productType = (string) ($this->request->getGet('type') ?? 'all');

        return $this->renderPortal('ag_worker/pricing', [
            'pageTitle'   => 'Barangay Product Pricing — Agri-Worker — A.N.I.H.A.N.',
            'activeNav'   => 'pricing',
            'prices'      => $priceModel->getPricesWithDetails($barangayId > 0 ? $barangayId : null, $productType),
            'barangays'   => $locationModel->getAllBarangaysWithHierarchy(),
            'categories'  => $priceModel->getCategories(),
            'barangayId'  => $barangayId,
            'productType' => $productType,
        ]);
    }

    public function savePrice()
    {
        $worker = $this->currentUser();
        $priceModel = new BarangayPriceModel();

        $priceId = (int) $this->request->getPost('price_id');
        $barangayId = (int) $this->request->getPost('barangay_id');
        $categoryId = (int) $this->request->getPost('category_id');
        $productName = trim((string) $this->request->getPost('product_name'));
        $pricingMethod = trim((string) $this->request->getPost('pricing_method'));
        $unitPrice = (float) $this->request->getPost('unit_price');
        $effectiveDate = trim((string) $this->request->getPost('effective_date')) ?: date('Y-m-d');

        if ($barangayId <= 0 || $categoryId <= 0 || $productName === '' || $unitPrice <= 0) {
            return redirect()->back()->with('error', 'Barangay, category, product name, and a positive price are required.');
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
            $priceModel->update($priceId, $data);
            return redirect()->to(site_url('ag-worker/pricing?barangay_id=' . $barangayId))
                ->with('success', "Updated barangay price for {$productName}.");
        }

        // Upsert on same barangay + product_name + pricing_method
        $existing = $priceModel->where('barangay_id', $barangayId)
            ->where('product_name', $productName)
            ->where('pricing_method', $pricingMethod)
            ->first();

        if ($existing) {
            $priceModel->update((int) $existing['id'], $data);
            return redirect()->to(site_url('ag-worker/pricing?barangay_id=' . $barangayId))
                ->with('success', "Updated existing barangay price for {$productName}.");
        }

        $priceModel->insert($data);
        return redirect()->to(site_url('ag-worker/pricing?barangay_id=' . $barangayId))
            ->with('success', "Saved barangay price for {$productName}!");
    }

    public function deletePrice(int $priceId)
    {
        $priceModel = new BarangayPriceModel();
        $price = $priceModel->find($priceId);
        if (! $price) {
            return redirect()->back()->with('error', 'Price record not found.');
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
        $user = $this->currentUser();
        $orderModel = new OrderModel();

        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $allMyOrders = $orderModel->getOrdersForAgWorker((int) $user['id'], 'all', '');
        $orders = $orderModel->getOrdersForAgWorker((int) $user['id'], $statusFilter, $q);

        return $this->renderPortal('ag_worker/orders', [
            'pageTitle'    => 'Distribution Monitor — Registered Farmers — A.N.I.H.A.N.',
            'activeNav'    => 'orders',
            'allMyOrders'  => $allMyOrders,
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
            'q'            => $q,
        ]);
    }
}
