<?php

namespace App\Filters;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Memastikan seluruh rute modul pembayaran & keuangan hanya dapat diakses
 * apabila status sekolah di school_profile adalah 'swasta'.
 */
class PrivateSchoolFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (function_exists('helper')) {
            helper('authorization');
        }

        if (function_exists('is_school_swasta') && is_school_swasta()) {
            // Jika rute admin/finance/*, pastikan pengguna berhak mengakses keuangan (bukan 'none')
            $path = trim($request->getUri()->getPath(), '/');
            if (str_starts_with($path, 'admin/finance')) {
                if (function_exists('helper')) {
                    helper('finance');
                }
                if (function_exists('can_access_finance') && !can_access_finance()) {
                    if ($request->isAJAX() || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json')) {
                        return service('response')
                            ->setStatusCode(403)
                            ->setJSON([
                                'success' => false,
                                'error'   => 'Anda tidak memiliki kewenangan untuk mengakses modul keuangan sekolah.',
                                'message' => 'Anda tidak memiliki kewenangan untuk mengakses modul keuangan sekolah.',
                            ]);
                    }
                    return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki kewenangan untuk mengakses modul keuangan sekolah.');
                }
            }
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');

        // Endpoint API eksternal atau cek tagihan publik harus tampak tidak tersedia bagi sekolah negeri
        if (str_starts_with($path, 'api/') || str_starts_with($path, 'cek-tagihan')) {
            if (str_starts_with($path, 'api/') || $request->isAJAX()) {
                return service('response')
                    ->setStatusCode(404)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Fitur pembayaran hanya tersedia untuk sekolah berstatus Swasta.',
                    ]);
            }
            throw PageNotFoundException::forPageNotFound();
        }

        if ($request->isAJAX() || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json')) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'Modul Keuangan & Pembayaran hanya tersedia untuk sekolah berstatus Swasta.',
                ]);
        }

        if (session()->get('logged_in')) {
            return redirect()->to('/dashboard')->with('error', 'Modul Keuangan & Pembayaran hanya tersedia untuk sekolah berstatus Swasta.');
        }

        throw PageNotFoundException::forPageNotFound();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
