<?php

namespace App\Controllers;

use App\Models\InterventionModel;
use App\Models\ListingModel;
use App\Models\LocationModel;
use App\Models\OrderModel;
use App\Models\UserModel;

class AdminController extends BaseController
{
    public function account()
    {
        $user = $this->currentUser();
        $profile = (new UserModel())->getFullUserById((int) $user['id']);
        if (! $profile || $profile['role_code'] !== 'lgu_admin') {
            return redirect()->to(site_url('/'))->with('error', 'Your admin account is no longer available.');
        }
        $this->setCurrentUser($profile);

        return $this->renderPortal('admin/account', [
            'pageTitle' => 'Admin Profile — A.N.I.H.A.N.',
            'activeNav' => 'account',
            'profile'   => $profile,
        ]);
    }

    public function updateProfile()
    {
        $user = $this->currentUser();
        $userModel = new UserModel();
        $profile = $userModel->getFullUserById((int) $user['id']);
        if (! $profile || $profile['role_code'] !== 'lgu_admin') {
            return redirect()->to(site_url('/'))->with('error', 'Your admin account is no longer available.');
        }

        $fullName = trim((string) $this->request->getPost('full_name'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $purok = trim((string) $this->request->getPost('purok_street'));

        if ($fullName === '' || $email === '' || $mobile === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Enter a name, valid email address, and mobile number.');
        }
        if (! $userModel->isEmailAvailable($email, (int) $profile['id'])) {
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

        $userModel->updateProfileDetails((int) $profile['id'], $userFields);
        $this->setCurrentUser($userModel->getFullUserById((int) $profile['id']));

        return redirect()->to(site_url('admin/account'))->with('success', 'Admin profile updated.');
    }

    public function index()
    {
        $userModel = new UserModel();
        $listingModel = new ListingModel();
        $orderModel = new OrderModel();
        $interventionModel = new InterventionModel();
        $locationModel = new LocationModel();

        $supplyFilter = (string) ($this->request->getGet('supply') ?? 'all');
        $accounts = $userModel->getAllAccounts();
        $activeWorkers = $userModel->getAllAccounts([
            'role_code' => 'ag_worker',
            'status'    => 'active',
        ]);
        $workerCounts = [];
        foreach ($activeWorkers as $worker) {
            $barangayId = (int) $worker['barangay_id'];
            $workerCounts[$barangayId] = ($workerCounts[$barangayId] ?? 0) + 1;
        }
        $agWorkerCoverage = array_map(
            static fn (array $barangay): array => [
                'barangay_name' => $barangay['barangay_name'],
                'worker_count'  => $workerCounts[(int) $barangay['id']] ?? 0,
            ],
            $locationModel->getAllBarangaysWithHierarchy()
        );
        $supplyAnalytics = $listingModel->getSupplyStatusAnalytics($supplyFilter);
        $orders = $orderModel->getAllMunicipalOrders();
        $turnover = array_reduce($orders, fn ($s, $o) => $s + (! in_array($o['order_status'], ['rejected', 'cancelled'], true) ? (float) $o['total_amount'] : 0), 0.0);

        return $this->renderPortal('admin/dashboard', [
            'pageTitle'       => 'LGU Admin Surveillance Dashboard — A.N.I.H.A.N.',
            'activeNav'       => 'dashboard',
            'accountCount'    => count($accounts),
            'listingCount'    => $supplyAnalytics['counts']['all'],
            'turnover'        => $turnover,
            'supplyFilter'    => $supplyFilter,
            'supplyAnalytics' => $supplyAnalytics,
            'agWorkerCoverage' => $agWorkerCoverage,
            'interventions'   => $interventionModel->getRecent(8),
        ]);
    }

    public function triggerIntervention()
    {
        $user = $this->currentUser();
        $commodity = trim((string) $this->request->getPost('commodity_name')) ?: 'Kamatis & Kalabasa';
        $alertType = trim((string) $this->request->getPost('alert_type'));
        if (! in_array($alertType, ['oversupply', 'low_supply', 'general'], true)) {
            $alertType = 'general';
        }
        $actionType = trim((string) $this->request->getPost('action_type')) ?: 'Kadiwa Mobile Hub';
        $notes = trim((string) $this->request->getPost('notes')) ?: 'Authorized by LGU Municipal Agriculture Office.';

        (new InterventionModel())->insert([
            'admin_id'       => (int) $user['id'],
            'barangay_id'    => (int) ($this->request->getPost('barangay_id') ?: 1),
            'commodity_name' => $commodity,
            'alert_type'     => $alertType,
            'action_type'    => $actionType,
            'notes'          => $notes,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', "Municipal intervention logged: {$actionType} for {$commodity}.");
    }

    public function accounts()
    {
        $roleFilter = (string) ($this->request->getGet('filter') ?? '');
        $legacyRoleRoutes = [
            'ag_worker' => 'ag-workers',
            'supplier'  => 'customers',
            'farmer'    => 'farmers',
        ];
        if (isset($legacyRoleRoutes[$roleFilter])) {
            $query = trim((string) ($this->request->getGet('q') ?? ''));
            $url = site_url('admin/accounts/' . $legacyRoleRoutes[$roleFilter]);
            return redirect()->to($url . ($query !== '' ? '?q=' . urlencode($query) : ''));
        }

        return $this->renderAccountsPage(null);
    }

    public function accountsByRole(string $roleSlug)
    {
        $category = $this->accountCategoryDefinitions()[$roleSlug] ?? null;
        if ($category === null) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'That account category is not available.');
        }

        $category['slug'] = $roleSlug;
        return $this->renderAccountsPage($category);
    }

    private function renderAccountsPage(?array $selectedCategory)
    {
        $userModel = new UserModel();
        $locationModel = new LocationModel();
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $barangays = $locationModel->getAllBarangaysWithHierarchy();
        $barangayId = 0;

        if ($selectedCategory && $selectedCategory['role_code'] === 'farmer') {
            $rawBarangayId = $this->request->getGet('barangay_id');
            if ($rawBarangayId !== null) {
                $requestedBarangayId = is_scalar($rawBarangayId)
                    ? filter_var((string) $rawBarangayId, FILTER_VALIDATE_INT)
                    : false;
                $validBarangayIds = array_map('intval', array_column($barangays, 'id'));
                if ($requestedBarangayId === false
                    || $requestedBarangayId < 0
                    || ($requestedBarangayId > 0 && ! in_array($requestedBarangayId, $validBarangayIds, true))) {
                    return redirect()->to(site_url('admin/accounts/farmers'))
                        ->with('error', 'Choose a valid Isulan barangay.');
                }
                $barangayId = (int) $requestedBarangayId;
            }
        }

        $allAccounts = $userModel->getAllAccounts();
        $accountCategories = [];
        foreach ($this->accountCategoryDefinitions() as $slug => $category) {
            $category['slug'] = $slug;
            $category['count'] = 0;
            $accountCategories[$category['role_code']] = $category;
        }

        foreach ($allAccounts as $account) {
            if (isset($accountCategories[$account['role_code']])) {
                $accountCategories[$account['role_code']]['count']++;
            }
        }

        $accounts = [];
        if ($selectedCategory !== null) {
            $filterArgs = [
                'role_code' => $selectedCategory['role_code'],
                'q'         => $q,
            ];
            if ($selectedCategory['role_code'] === 'farmer' && $barangayId > 0) {
                $filterArgs['barangay_id'] = $barangayId;
            }
            $accounts = $userModel->getAllAccounts($filterArgs);
        }

        return $this->renderPortal('admin/accounts', [
            'pageTitle'     => $selectedCategory
                ? 'Manage ' . $selectedCategory['title'] . ' — LGU Admin — A.N.I.H.A.N.'
                : 'Manage Municipal Accounts — LGU Admin — A.N.I.H.A.N.',
            'activeNav'     => 'accounts',
            'allAccounts'   => $allAccounts,
            'accounts'      => $accounts,
            'accountCategories' => array_values($accountCategories),
            'selectedCategory' => $selectedCategory,
            'barangayId'    => $barangayId,
            'q'             => $q,
            'barangays'     => $barangays,
            'occupiedBarangayIds' => array_map(
                'intval',
                array_column($userModel->getAllAccounts(['role_code' => 'ag_worker']), 'barangay_id')
            ),
        ]);
    }

    private function accountCategoryDefinitions(): array
    {
        return [
            'ag-workers' => ['title' => 'Agri-Workers', 'singular' => 'Agri-Worker', 'role_code' => 'ag_worker'],
            'customers'  => ['title' => 'Customers', 'singular' => 'Customer', 'role_code' => 'supplier'],
            'farmers'    => ['title' => 'Farmers', 'singular' => 'Farmer', 'role_code' => 'farmer'],
        ];
    }

    public function deletedAccounts()
    {
        return $this->renderPortal('admin/deleted_accounts', [
            'pageTitle'       => 'Deleted Accounts — LGU Admin — A.N.I.H.A.N.',
            'activeNav'       => 'accounts',
            'deletedAccounts' => (new UserModel())->getDeletedAccounts(),
        ]);
    }

    public function restoreAccount(int $userId)
    {
        if (! (new UserModel())->restoreAccount($userId)) {
            return redirect()->back()->with('error', 'Deleted account could not be restored. It may be ineligible or another Agri-Worker may already be assigned to its barangay.');
        }

        return redirect()->to(site_url('admin/accounts/deleted'))->with('success', 'Account restored and available in the municipal registry.');
    }

    public function saveAccount()
    {
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $userId = (int) $this->request->getPost('user_id');
        $roleCode = trim((string) $this->request->getPost('role_code')) ?: 'ag_worker';
        $fullName = trim((string) $this->request->getPost('full_name'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $rawBarangayId = $this->request->getPost('barangay_id');
        $barangayIdPost = is_scalar($rawBarangayId)
            ? filter_var((string) $rawBarangayId, FILTER_VALIDATE_INT)
            : false;
        $password = (string) $this->request->getPost('password');

        if ($fullName === '' || $email === '') {
            return redirect()->back()->with('error', 'Full name and email are required.');
        }
        $existing = $userId > 0 ? $userModel->getFullUserById($userId) : null;
        if ($userId > 0 && ! $existing) {
            return redirect()->back()->with('error', 'Account not found.');
        }
        if ($existing && $existing['role_code'] === 'farmer') {
            return redirect()->back()->with('error', 'Farmer accounts are view-only in the admin portal.');
        }
        $allowedRoleCodes = $userId === 0
            ? ['ag_worker']
            : ['farmer', 'supplier', 'ag_worker'];
        if (! in_array($roleCode, $allowedRoleCodes, true)
            || ($userId > 0 && $roleCode !== $existing['role_code'])) {
            return redirect()->back()->with('error', 'Admins can create Agri-Worker accounts only, and existing account roles cannot be changed here.');
        }
        if ($roleCode === 'farmer' && $existing && $existing['role_code'] !== 'farmer') {
            return redirect()->back()->with('error', 'Farmer accounts can only be created by an Agri-Worker.');
        }

        $barangays = $locationModel->getAllBarangaysWithHierarchy();
        $barangay = null;
        if ($barangayIdPost !== false && $barangayIdPost > 0) {
            foreach ($barangays as $candidate) {
                if ((int) $candidate['id'] === $barangayIdPost) {
                    $barangay = $candidate;
                    break;
                }
            }
        }
        if ($barangay === null) {
            return redirect()->back()->with('error', 'Choose a valid Isulan barangay.');
        }
        $barangayId = (int) $barangay['id'];
        if ($roleCode === 'ag_worker'
            && $userModel->hasAgWorkerInBarangay($barangayId, $userId > 0 ? $userId : null)) {
            return redirect()->back()->with(
                'error',
                'An Agri-Worker is already registered for ' . $barangay['barangay_name'] . '. Select a barangay without an assigned Agri-Worker.'
            );
        }
        $roleId = $userModel->getRoleIdByCode($roleCode);
        if ($roleId === null) {
            return redirect()->back()->with('error', 'The selected account role is not configured.');
        }

        if ($userId > 0) {
            $userFields = [
                'full_name'     => $fullName,
                'role_id'       => $roleId,
                'email'         => $email,
                'mobile_number' => $mobile,
                'barangay_id'   => $barangayId,
            ];
            $userModel->updateProfileDetails($userId, $userFields);
            return redirect()->to(site_url('admin/accounts'))->with('success', "Account updated for {$fullName}.");
        }

        $userCode = $userModel->generateUserCode($roleCode);
        $userModel->createUserWithProfile([
            'user_code'     => $userCode,
            'role_id'       => $roleId,
            'full_name'     => $fullName,
            'email'         => $email,
            'mobile_number' => $mobile ?: '0917-000-0000',
            'password_hash' => password_hash($password !== '' ? $password : 'password123', PASSWORD_BCRYPT),
            'pass_code'     => (string) random_int(100000, 999999),
            'avatar_url'    => $roleCode === 'supplier'
                ? 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=200&q=80'
                : 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80',
            'barangay_id'   => $barangayId,
            'purok_street'  => null,
            'status'        => 'active',
            'is_low_tech'   => 0,
        ]);

        return redirect()->to(site_url('admin/accounts'))->with('success', "Account enrolled for {$fullName} ({$userCode}).");
    }

    public function deleteAccount(int $userId)
    {
        $me = $this->currentUser();
        if ((int) $me['id'] === $userId) {
            return redirect()->back()->with('error', 'You cannot delete your own admin account.');
        }

        $userModel = new UserModel();
        $target = $userModel->getFullUserById($userId);
        if (! $target) {
            return redirect()->back()->with('error', 'Account not found.');
        }
        if ($target['role_code'] === 'lgu_admin') {
            return redirect()->back()->with('error', 'Admin accounts are protected and cannot be deleted.');
        }
        if ($target['role_code'] === 'farmer') {
            return redirect()->back()->with('error', 'Farmer accounts are view-only in the admin portal.');
        }

        if (! $userModel->softDeleteAccount($userId)) {
            return redirect()->back()->with('error', 'Account could not be deleted.');
        }

        return redirect()->to(site_url('admin/accounts'))->with('success', "Account for {$target['full_name']} was moved to deleted accounts.");
    }

    public function graphs()
    {
        $listingModel = new ListingModel();
        $supplyFilter = (string) ($this->request->getGet('supply') ?? 'all');
        $supplyAnalytics = $listingModel->getSupplyStatusAnalytics($supplyFilter);

        return $this->renderPortal('admin/graphs', [
            'pageTitle'       => 'Supply Surveillance & Harvest Timeline — A.N.I.H.A.N.',
            'activeNav'       => 'graphs',
            'supplyFilter'    => $supplyFilter,
            'supplyAnalytics' => $supplyAnalytics,
            'listings'        => $supplyAnalytics['items'],
        ]);
    }

    public function orders()
    {
        $orderModel = new OrderModel();
        $locationModel = new LocationModel();
        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $barangays = $locationModel->getAllBarangaysWithHierarchy();
        $rawBarangayId = $this->request->getGet('barangay_id');
        $barangayId = 0;
        if ($rawBarangayId !== null && $rawBarangayId !== '') {
            $validatedBarangayId = is_scalar($rawBarangayId)
                ? filter_var((string) $rawBarangayId, FILTER_VALIDATE_INT)
                : false;
            if ($validatedBarangayId === false || $validatedBarangayId < 0) {
                return redirect()->to(site_url('admin/orders'))->with('error', 'Choose a valid barangay.');
            }
            $barangayId = $validatedBarangayId;
        }

        $selectedBarangay = null;
        foreach ($barangays as $barangay) {
            if ((int) $barangay['id'] === $barangayId) {
                $selectedBarangay = $barangay;
                break;
            }
        }
        if ($barangayId > 0 && $selectedBarangay === null) {
            return redirect()->to(site_url('admin/orders'))->with('error', 'That barangay is not available in the municipal monitor.');
        }
        $barangayFilter = $selectedBarangay ? $barangayId : null;

        $allOrders = $orderModel->getAllMunicipalOrders('all', '', $barangayFilter);
        $orders = $orderModel->getAllMunicipalOrders($statusFilter, $q, $barangayFilter);

        return $this->renderPortal('admin/orders', [
            'pageTitle'       => 'Municipal Distribution Monitor — A.N.I.H.A.N.',
            'activeNav'       => 'orders',
            'allOrders'       => $allOrders,
            'orders'          => $orders,
            'statusFilter'    => $statusFilter,
            'q'               => $q,
            'barangays'       => $barangays,
            'barangayId'      => $barangayId,
            'selectedBarangay' => $selectedBarangay,
        ]);
    }
}
