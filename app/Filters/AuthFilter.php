<?php

namespace App\Filters;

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
