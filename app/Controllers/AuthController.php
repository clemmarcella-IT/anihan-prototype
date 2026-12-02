<?php

namespace App\Controllers;

use App\Models\ListingModel;
use App\Models\LocationModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function index()
    {
        $listingModel = new ListingModel();
        $userModel = new UserModel();
        $locationModel = new LocationModel();

        $activeListings = $listingModel->getActiveMarketplaceListings();
        $allAccounts = $userModel->getAllAccounts();
        $farmerCount = count(array_filter($allAccounts, fn ($u) => $u['role_code'] === 'farmer' && $u['status'] === 'active'));
        $supplierCount = count(array_filter($allAccounts, fn ($u) => $u['role_code'] === 'supplier' && $u['status'] === 'active'));

        return view('landing/index', [
            'user'           => $this->currentUser(),
            'heroListings'   => array_slice($activeListings, 0, 3),
            'activeCount'    => count($activeListings),
            'farmerCount'    => $farmerCount,
            'supplierCount'  => $supplierCount,
            'barangays'      => $locationModel->getAllBarangaysWithHierarchy(),
        ]);
    }

    public function login()
    {
        $identifier = trim((string) $this->request->getPost('identifier'));
        $password = (string) $this->request->getPost('password');
        $roleCode = trim((string) $this->request->getPost('role_code'));

        if ($identifier === '' || $password === '') {
            return redirect()->to(site_url('/'))->with('error', 'Please enter your email/mobile number and password.');
        }

        $userModel = new UserModel();
        $user = $userModel->findForLogin($identifier, $roleCode !== '' ? $roleCode : null);
        if (! $user) {
            // Try matching across roles in case user selected another role tab
            $user = $userModel->findForLogin($identifier, null);
        }

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->to(site_url('/'))->with('error', 'Invalid credentials. Please check your email/mobile and password.');
        }

        if ($user['status'] !== 'active') {
            $statusMsg = match ($user['status']) {
                'pending_approval' => 'Your account is pending LGU Municipal Admin approval.',
                'suspended'        => 'Your account has been suspended. Please contact the LGU Agriculture Office.',
                'disapproved'      => 'Your account registration was disapproved. Please contact the LGU Agriculture Office.',
                default            => 'Your account is not active.',
            };
            return redirect()->to(site_url('/'))->with('error', $statusMsg);
        }

        $this->session->remove('ag_worker_backup');
        $this->setCurrentUser($user);

        return redirect()->to(site_url(role_home_path($user['role_code'])))
            ->with('success', 'Welcome back, ' . $user['full_name'] . '!');
    }

    public function register()
    {
        $roleCode = trim((string) $this->request->getPost('role_code'));
        if (! in_array($roleCode, ['farmer', 'supplier', 'ag_worker'], true)) {
            $roleCode = 'farmer';
        }

        $fullName = trim((string) $this->request->getPost('full_name'));
        $identifier = trim((string) $this->request->getPost('identifier'));
        $password = (string) $this->request->getPost('password');
        $purok = trim((string) $this->request->getPost('purok'));
        $barangayName = trim((string) $this->request->getPost('barangay'));
        $municipalityName = trim((string) $this->request->getPost('municipality'));
        $provinceName = trim((string) $this->request->getPost('province'));
        $notes = trim((string) $this->request->getPost('notes'));

        if ($fullName === '' || $identifier === '' || strlen($password) < 4) {
            return redirect()->to(site_url('/'))->with('error', 'Full name, email/mobile, and a password (min 4 chars) are required.');
        }

        $isEmail = str_contains($identifier, '@');
        $email = $isEmail
            ? strtolower($identifier)
            : strtolower(preg_replace('/[^a-z0-9]/i', '', $fullName)) . random_int(10, 99) . '@anihan.ph';
        $mobile = $isEmail ? '0917-' . random_int(100, 999) . '-' . random_int(1000, 9999) : $identifier;

        $userModel = new UserModel();
        if ($userModel->where('email', $email)->countAllResults() > 0) {
            return redirect()->to(site_url('/'))->with('error', 'An account with that email already exists. Please log in.');
        }

        $locationModel = new LocationModel();
        $barangayIdPost = (int) $this->request->getPost('barangay_id');
        if ($barangayIdPost > 0 && $locationModel->getBarangayDetails($barangayIdPost)) {
            $barangayId = $barangayIdPost;
        } else {
            $barangayId = $locationModel->findOrCreateBarangay(
                $barangayName ?: 'Bambad',
                'Isulan',
                'Sultan Kudarat'
            );
        }

        $roleId = $userModel->getRoleIdByCode($roleCode);
        $userCode = $userModel->generateUserCode($roleCode);

        $avatar = match ($roleCode) {
            'supplier'  => 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=200&q=80',
            'ag_worker' => 'https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=200&q=80',
            default     => 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80',
        };

        $userId = $userModel->createUserWithProfile([
            'user_code'     => $userCode,
            'role_id'       => $roleId,
            'full_name'     => $fullName,
            'email'         => $email,
            'mobile_number' => $mobile,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'pass_code'     => (string) random_int(100000, 999999),
            'avatar_url'    => $avatar,
            'barangay_id'   => $barangayId,
            'purok_street'  => $purok ?: 'Purok 1',
            'status'        => 'active',
            'is_low_tech'   => 0,
            'notes'         => $notes ?: null,
        ], [
            'farm_name'     => $fullName . "'s Farmstead",
            'business_name' => $fullName . ' Supply',
            'rsbsa_number'  => $notes ?: null,
        ]);

        $newUser = $userModel->getFullUserById($userId);
        $this->setCurrentUser($newUser);

        return redirect()->to(site_url(role_home_path($roleCode)))
            ->with('success', 'Registration complete! Welcome to A.N.I.H.A.N., ' . $fullName . '.');
    }

    public function logout()
    {
        $this->session->destroy();
        return redirect()->to(site_url('/'))->with('success', 'You have been logged out.');
    }

    public function returnToAgWorker()
    {
        $backup = $this->session->get('ag_worker_backup');
        if (! $backup || empty($backup['id'])) {
            return redirect()->to(site_url('/'));
        }
        $userModel = new UserModel();
        $worker = $userModel->getFullUserById((int) $backup['id']);
        if (! $worker) {
            return redirect()->to(site_url('/'));
        }
        $this->session->remove('ag_worker_backup');
        $this->setCurrentUser($worker);

        return redirect()->to(site_url('ag-worker'))
            ->with('success', 'Returned to Agri-Worker Extension Portal.');
    }
}
