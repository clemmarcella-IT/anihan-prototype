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
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
