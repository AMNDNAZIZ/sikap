<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\Finance\FinancePaymentService;
use App\Models\SettingsModel;

class PublicPayment extends BaseController
{
    protected FinancePaymentService $paymentService;
    protected SettingsModel $settingsModel;

    public function __construct()
    {
        $this->paymentService = new FinancePaymentService();
        $this->settingsModel = new SettingsModel();
        helper(['finance']);
    }

    public function index()
    {
        $nis = trim((string) $this->request->getGet('nis'));
        $school = (new \App\Models\SchoolModel())->first() ?: [];
        $schoolPhone     = $school['phone'] ?? get_setting('school_phone', '');
        $infoCallCenter  = (string) get_setting('finance_info_call_center', $schoolPhone);
        $supportContacts = finance_get_support_contacts($infoCallCenter);
        $archiveLinks    = finance_get_archive_links();

        $data = [
            'title'             => 'Informasi Pembayaran & Tagihan',
            'nis'               => $nis,
            'school'            => $school,
            'school_name'       => $school['name'] ?? get_setting('school_name', 'ESPATA'),
            'school_logo'       => $school['logo'] ?? get_setting('school_logo', ''),
            'school_website'    => $school['website'] ?? '',
            'prakata'           => get_setting('finance_prakata', ''),
            'info_rekening'     => get_setting('finance_info_rekening', ''),
            'info_call_center'  => $infoCallCenter,
            'support_contacts'  => $supportContacts,
            'archive_links'     => $archiveLinks,
            'mode'              => get_setting('payment_source_mode', 'internal'),
        ];

        if (empty($nis)) {
            return view('pages/cek_tagihan', $data);
        }

        // Cek mode sumber data (internal vs external API)
        if ($data['mode'] === 'external') {
            $apiUrl = trim((string) get_setting('payment_api_url', ''));
            $apiKey = trim((string) get_setting('payment_api_key', ''));

            if (empty($apiUrl) || empty($apiKey)) {
                return view('pages/cek_tagihan', [
                    ...$data,
                    'error' => 'Integrasi API pembayaran eksternal belum dikonfigurasi lengkap oleh administrator sekolah.',
                ]);
            }

            $extData = $this->fetchExternalPaymentData($apiUrl, $apiKey, $nis);
            if (!empty($extData['error'])) {
                return view('pages/cek_tagihan', [
                    ...$data,
                    'notfound' => true,
                    'error'    => $extData['error'],
                ]);
            }

            $payload = $extData['data'] ?? [];
            return view('pages/cek_tagihan', [
                ...$data,
                'siswa'   => $payload['siswa'] ?? null,
                'summary' => $payload['summary'] ?? null,
                'bulanan' => $payload['bulanan'] ?? [],
                'bebas'   => $payload['bebas'] ?? [],
            ]);
        }

        // Mode INTERNAL (Default)
        $payload = $this->paymentService->getStudentPaymentPayloadByNis($nis);
        if (!$payload) {
            return view('pages/cek_tagihan', [
                ...$data,
                'notfound' => true,
            ]);
        }

        return view('pages/cek_tagihan', [
            ...$data,
            'siswa'   => $payload['siswa'],
            'summary' => $payload['summary'],
            'bulanan' => $payload['bulanan'],
            'bebas'   => $payload['bebas'],
        ]);
    }

    private function fetchExternalPaymentData(string $apiUrl, string $apiKey, string $nis): array
    {
        $url = rtrim($apiUrl, '/') . '/api/payment-info?nis=' . urlencode($nis);

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->get($url, [
                'headers' => [
                    'Accept'    => 'application/json',
                    'X-API-Key' => $apiKey,
                ],
                'timeout'     => 12,
                'http_errors' => false,
            ]);

            $statusCode = $response->getStatusCode();
            $rawBody    = (string) $response->getBody();
            $body       = json_decode($rawBody, true);

            if ($statusCode === 200 && !empty($body['success'])) {
                return ['data' => $body['data'] ?? $body, 'error' => null];
            }

            return ['data' => null, 'error' => $body['messages']['error'] ?? $body['message'] ?? 'Data tidak ditemukan'];
        } catch (\Throwable $e) {
            return ['data' => null, 'error' => 'Gagal menghubungi server pembayaran eksternal: ' . $e->getMessage()];
        }
    }
}
