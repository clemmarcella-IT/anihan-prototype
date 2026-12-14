<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $user = $session->get('user');

        if (! $user || empty($user['id'])) {
            return redirect()->to(site_url('/'))->with('error', 'Please log in to continue.');
        }

        if ((new UserModel())->isSoftDeletedAccount((int) $user['id'])) {
            $session->remove(['user', 'ag_worker_backup']);
            return redirect()->to(site_url('/'))->with('error', 'This account has been deleted. Please contact the LGU administrator.');
        }

        if (! empty($arguments)) {
            $allowedRoles = is_array($arguments) ? $arguments : [$arguments];
            if (! in_array($user['role_code'] ?? '', $allowedRoles, true)) {
                return redirect()->to(site_url(role_home_path($user['role_code'] ?? '')))
                    ->with('error', 'You do not have access to that portal.');
            }

            if (($user['role_code'] ?? '') === 'farmer' && in_array('farmer', $allowedRoles, true)) {
                $backup = $session->get('ag_worker_backup');
                $worker = ! empty($backup['id'])
                    ? (new UserModel())->getFullUserById((int) $backup['id'])
                    : null;

                if (! $worker || $worker['role_code'] !== 'ag_worker'
                    || $worker['status'] !== 'active'
                    || (int) $worker['barangay_id'] !== (int) $user['barangay_id']
                    || (int) ($user['is_low_tech'] ?? 0) !== 1) {
                    $session->remove(['user', 'ag_worker_backup']);
                    return redirect()->to(site_url('/'))
                        ->with('error', 'Farmer accounts can only be accessed by an active Agri-Worker in their barangay.');
                }
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
