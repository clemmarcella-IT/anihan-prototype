<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\Exceptions\HTTPException;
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

    protected function storeProfilePhotoUpload(): array
    {
        $file = $this->request->getFile('profile_photo');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['url' => null, 'error' => null];
        }

        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE || $file->getSize() > 2 * 1024 * 1024) {
            return ['url' => null, 'error' => 'Profile photos must be 2 MB or smaller.'];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return ['url' => null, 'error' => 'The profile photo could not be uploaded. Please try again.'];
        }

        $image = @getimagesize($file->getTempName());
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (! is_array($image) || ! isset($extensions[$image['mime'] ?? ''])) {
            return ['url' => null, 'error' => 'Choose a valid JPG, PNG, or WebP image.'];
        }

        $directory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profiles';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return ['url' => null, 'error' => 'Profile photo storage is unavailable. Please try again later.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$image['mime']];
        try {
            $file->move($directory, $filename);
        } catch (HTTPException $exception) {
            return ['url' => null, 'error' => 'The profile photo could not be saved. Please try again.'];
        }

        return ['url' => base_url('uploads/profiles/' . $filename), 'error' => null];
    }

    protected function storeProductPhotoUploads(): array
    {
        $files = $this->request->getFileMultiple('product_photos') ?? [];
        $files = array_values(array_filter($files, static fn ($file) => $file->getError() !== UPLOAD_ERR_NO_FILE));
        if (count($files) > 3) {
            return ['paths' => [], 'error' => 'Choose no more than 3 product photos.'];
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $preparedFiles = [];
        foreach ($files as $file) {
            if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE || $file->getSize() > 2 * 1024 * 1024) {
                return ['paths' => [], 'error' => 'Each product photo must be 2 MB or smaller.'];
            }
            if (! $file->isValid() || $file->hasMoved()) {
                return ['paths' => [], 'error' => 'A product photo could not be uploaded. Please try again.'];
            }

            $image = @getimagesize($file->getTempName());
            if (! is_array($image) || ! isset($extensions[$image['mime'] ?? ''])) {
                return ['paths' => [], 'error' => 'Choose valid JPG, PNG, or WebP product photos.'];
            }
            $preparedFiles[] = [$file, $extensions[$image['mime']]];
        }

        if ($preparedFiles === []) {
            return ['paths' => [], 'error' => null];
        }

        $directory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return ['paths' => [], 'error' => 'Product photo storage is unavailable. Please try again later.'];
        }

        $paths = [];
        foreach ($preparedFiles as [$file, $extension]) {
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            try {
                $file->move($directory, $filename);
            } catch (HTTPException $exception) {
                return ['paths' => [], 'error' => 'A product photo could not be saved. Please try again.'];
            }
            $paths[] = 'uploads/products/' . $filename;
        }

        return ['paths' => $paths, 'error' => null];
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
