<?php

namespace App\Libraries;

/**
 * FinanceWaGateway - Fonnte API Gateway untuk Modul Keuangan ESPATA
 */
class FinanceWaGateway
{
    protected string $token;
    protected string $sender;

    public function __construct(?string $token = null, ?string $sender = null)
    {
        $this->token  = $token ?? (string) get_setting('finance_wa_token', '');
        $this->sender = $sender ?? (string) get_setting('finance_wa_sender', '');
    }

    /**
     * Factory instance
     */
    public static function instance(): self
    {
        return new self();
    }

    /**
     * Format nomor WA ke 62xxx
     */
    public function formatNomor(string $nomor): string
    {
        return finance_format_wa_phone($nomor);
    }

    /**
     * Kirim pesan WhatsApp via Fonnte API
     */
    public function send(string $to, string $message): array
    {
        if (empty($this->token)) {
            return [
                'status'  => false,
                'message' => 'Token WhatsApp (Fonnte) belum dikonfigurasi di Pengaturan Pembayaran.',
            ];
        }

        $formattedTo = $this->formatNomor($to);
        if (empty($formattedTo)) {
            return [
                'status'  => false,
                'message' => 'Nomor WhatsApp tujuan tidak valid / kosong.',
            ];
        }

        $postFields = http_build_query([
            'target'      => $formattedTo,
            'message'     => $message,
            'countryCode' => '62',
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $this->token,
            ],
            CURLOPT_TIMEOUT        => 15,
        ]);

        $response  = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError) {
            log_message('error', 'FinanceWaGateway curl error: ' . $curlError);
            return [
                'status'  => false,
                'message' => 'Koneksi ke gateway WA gagal: ' . $curlError,
            ];
        }

        $result = json_decode($response, true);
        if (!is_array($result)) {
            return [
                'status'  => false,
                'message' => 'Respon gateway WA tidak valid: ' . $response,
            ];
        }

        if (isset($result['status']) && $result['status'] === true) {
            return [
                'status'  => true,
                'message' => 'Pesan berhasil dikirim via Fonnte.',
                'data'    => $result,
            ];
        }

        return [
            'status'  => false,
            'message' => $result['reason'] ?? $result['message'] ?? 'Gagal mengirim pesan via Fonnte.',
            'data'    => $result,
        ];
    }
}
