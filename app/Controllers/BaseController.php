<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $session;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->session = service('session');
    }

    protected function currentUser(): ?array
    {
        return $this->session->get('user') ?: null;
    }

    protected function setCurrentUser(array $user): void
    {
        $this->session->set('user', $user);
    }

    protected function renderPortal(string $view, array $data = []): string
    {
        $user = $this->currentUser();
        $data['user'] = $user;
        $data['assistedBanner'] = ! empty($user['switched_from_ag_worker']);
        return view('layouts/portal_header', $data)
             . view($view, $data)
             . view('layouts/portal_footer', $data);
    }
}
