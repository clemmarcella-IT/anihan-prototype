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

        $supplyFilter = (string) ($this->request->getGet('supply') ?? 'all');
        $accounts = $userModel->getAllAccounts();
        $pending = array_filter($accounts, fn ($a) => $a['status'] === 'pending_approval');
        $supplyAnalytics = $listingModel->getSupplyStatusAnalytics($supplyFilter);
        $orders = $orderModel->getAllMunicipalOrders();
        $turnover = array_reduce($orders, fn ($s, $o) => $s + (! in_array($o['order_status'], ['rejected', 'cancelled'], true) ? (float) $o['total_amount'] : 0), 0.0);

        return $this->renderPortal('admin/dashboard', [
            'pageTitle'       => 'LGU Admin Surveillance Dashboard — A.N.I.H.A.N.',
            'activeNav'       => 'dashboard',
            'accountCount'    => count($accounts),
            'pendingCount'    => count($pending),
            'listingCount'    => $supplyAnalytics['counts']['all'],
            'turnover'        => $turnover,
            'supplyFilter'    => $supplyFilter,
            'supplyAnalytics' => $supplyAnalytics,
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
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $filter = (string) ($this->request->getGet('filter') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $allAccounts = $userModel->getAllAccounts();
        $filterArgs = ['q' => $q];

        if (in_array($filter, ['farmer', 'supplier', 'ag_worker', 'lgu_admin'], true)) {
            $filterArgs['role_code'] = $filter;
        } elseif ($filter === 'lowTech') {
            $filterArgs['low_tech'] = true;
        } elseif (in_array($filter, ['active', 'pending_approval', 'suspended', 'disapproved'], true)) {
            $filterArgs['status'] = $filter;
        }

        $filtered = $userModel->getAllAccounts($filterArgs);

        return $this->renderPortal('admin/accounts', [
            'pageTitle'   => 'Manage Municipal Accounts — LGU Admin — A.N.I.H.A.N.',
            'activeNav'   => 'accounts',
            'allAccounts' => $allAccounts,
            'accounts'    => $filtered,
            'filter'      => $filter,
            'q'           => $q,
            'barangays'   => $locationModel->getAllBarangaysWithHierarchy(),
        ]);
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
            return redirect()->back()->with('error', 'Deleted account not found or cannot be restored.');
        }

        return redirect()->to(site_url('admin/accounts/deleted'))->with('success', 'Account restored and available in the municipal registry.');
    }

    public function updateAccountStatus(int $userId)
    {
        $newStatus = trim((string) $this->request->getPost('status'));
        if (! in_array($newStatus, ['active', 'pending_approval', 'suspended', 'disapproved'], true)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $userModel = new UserModel();
        $target = $userModel->getFullUserById($userId);
        if (! $target) {
            return redirect()->back()->with('error', 'Account not found.');
        }

        $userModel->update($userId, ['status' => $newStatus]);
        return redirect()->to(site_url('admin/accounts'))->with('success', "{$target['full_name']} status updated to {$newStatus}.");
    }

    public function saveAccount()
    {
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $userId = (int) $this->request->getPost('user_id');
        $roleCode = trim((string) $this->request->getPost('role_code')) ?: 'farmer';
        $fullName = trim((string) $this->request->getPost('full_name'));
        $email = trim((string) $this->request->getPost('email'));
        $mobile = trim((string) $this->request->getPost('mobile_number'));
        $status = trim((string) $this->request->getPost('status')) ?: 'active';
        $purok = trim((string) $this->request->getPost('purok_street'));
        $barangayIdPost = (int) $this->request->getPost('barangay_id');
        $barangayName = trim((string) $this->request->getPost('barangay_name'));
        $notes = trim((string) $this->request->getPost('notes'));
        $password = (string) $this->request->getPost('password');

        if ($fullName === '' || $email === '') {
            return redirect()->back()->with('error', 'Full name and email are required.');
        }

        $barangayId = ($barangayIdPost > 0 && $locationModel->getBarangayDetails($barangayIdPost))
            ? $barangayIdPost
            : $locationModel->findOrCreateBarangay($barangayName ?: 'Kalawag III (Poblacion)', 'Isulan', 'Sultan Kudarat');
        $roleId = $userModel->getRoleIdByCode($roleCode) ?: 1;

        if ($userId > 0) {
            $userModel->updateProfileDetails($userId, [
                'full_name'     => $fullName,
                'role_id'       => $roleId,
                'email'         => $email,
                'mobile_number' => $mobile,
                'status'        => $status,
                'barangay_id'   => $barangayId,
                'purok_street'  => $purok,
                'notes'         => $notes,
            ]);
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
            'purok_street'  => $purok ?: 'Purok 1',
            'status'        => $status,
            'is_low_tech'   => 0,
            'notes'         => $notes ?: "LGU Provisioned {$roleCode}",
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
        $statusFilter = (string) ($this->request->getGet('status') ?? 'all');
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        $allOrders = $orderModel->getAllMunicipalOrders('all', '');
        $orders = $orderModel->getAllMunicipalOrders($statusFilter, $q);

        return $this->renderPortal('admin/orders', [
            'pageTitle'    => 'Municipal Distribution Monitor — A.N.I.H.A.N.',
            'activeNav'    => 'orders',
            'allOrders'    => $allOrders,
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
            'q'            => $q,
        ]);
    }
}
