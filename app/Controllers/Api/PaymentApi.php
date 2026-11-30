<?php

namespace App\Controllers\Api;

use CodeIgniter\Controller;
use CodeIgniter\API\ResponseTrait;
use App\Services\Finance\FinancePaymentService;

class PaymentApi extends Controller
{
    use ResponseTrait;

    /**
     * Validasi API Key
     */
    private function validateApiKey(): bool
    {
        // Mendukung finance_inbound_api_key (mode baru internal) atau payment_api_key (backward-compat)
        $expectedKey = trim((string) get_setting('finance_inbound_api_key', get_setting('payment_api_key', '')));

        if (empty($expectedKey)) {
            return false;
        }

        $providedKey = trim($this->request->getHeaderLine('X-API-Key'));
        return !empty($providedKey) && hash_equals($expectedKey, $providedKey);
    }

    /**
     * GET /api/payment-info?nis=xxx
     */
    public function paymentInfo()
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API Key tidak valid atau belum dikonfigurasi.');
        }

        // Test mode check
        if ($this->request->getGet('test')) {
            return $this->respond([
                'success' => true,
                'message' => 'API Key valid. Layanan pembayaran ESPATA aktif.',
            ]);
        }

        $nis = $this->request->getGet('nis');
        if (empty($nis)) {
            return $this->fail('Parameter nis diperlukan.', 400);
        }

        $paymentService = new FinancePaymentService();
        $payload = $paymentService->getStudentPaymentPayloadByNis(trim((string)$nis));

        if (!$payload) {
            return $this->failNotFound('Siswa dengan NIS ' . $nis . ' tidak ditemukan atau belum aktif di tahun ajaran ini.');
        }

        return $this->respond([
            'success' => true,
            'data'    => $payload,
        ]);
    }
}
