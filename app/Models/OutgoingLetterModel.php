<?php

namespace App\Models;

use CodeIgniter\Model;

class OutgoingLetterModel extends Model
{
    public const REGISTER_TYPES = ['register_sk' => 'Surat Keputusan', 'register_surat' => 'Registrasi Surat Biasa'];
    public const REGISTER_STATUS = ['registered' => 'Terdaftar', 'active' => 'Terbit', 'cancelled' => 'Dibatalkan', 'revoked' => 'Dicabut'];

    public static function isDecisionNumber(string $number): bool
    {
        return (bool) preg_match('/^\d+\s+tahun\s+\d{4}$/i', trim($number));
    }

    public static function verificationStatus(?string $status): string
    {
        return match ($status) {
            null => 'not_found',
            'active' => 'valid',
            'registered', 'cancelled' => $status,
            default => 'revoked',
        };
    }

    public static function decisionNumber(int $sequence, int $year): string
    {
        return sprintf('%02d Tahun %04d', $sequence, $year);
    }

    public function estimateSequence(int $year, bool $sk): int
    {
        $max = $this->db->table($this->table)->selectMax('sequence_number')
            ->where($sk ? 'letter_type' : 'letter_type !=', 'register_sk')
            ->where('YEAR(issued_at)', $year)->get()->getRowArray();
        $counter = $sk ? null : $this->db->table('letter_number_sequences')->where('year', $year)->get()->getRowArray();
        return max((int) ($max['sequence_number'] ?? 0), (int) ($counter['last_sequence'] ?? 0)) + 1;
    }

    public function reserveNumber(array $data, string $manual, int $padding): int
    {
        $year = (int) substr($data['issued_at'], 0, 4);
        $sk = $data['letter_type'] === 'register_sk';
        $db = $this->db;
        $db->transBegin();
        try {
            // Kunci satu baris per tahun sampai nomor tersimpan. SK tidak menaikkan penghitung biasa.
            $db->query('INSERT INTO letter_number_sequences (year, last_sequence, updated_at)
                VALUES (?, 0, NOW()) ON DUPLICATE KEY UPDATE last_sequence = last_sequence', [$year]);
            if ($sk) {
                $seq = $manual === '' ? $this->estimateSequence($year, true) : (int) $manual;
                $number = self::decisionNumber($seq, $year);
                while ($manual === '' && $this->where('letter_number', $number)->first()) {
                    $number = self::decisionNumber(++$seq, $year);
                }
            } elseif ($manual !== '') {
                preg_match('/^\d{1,9}(?!\d)/', $manual, $match);
                $seq = (int) ($match[0] ?? 0);
                $number = $manual;
                $db->query('UPDATE letter_number_sequences SET last_sequence = GREATEST(last_sequence, ?), updated_at = NOW() WHERE year = ?', [$seq, $year]);
            } else {
                do {
                    $seq = $this->getNextSequenceNumber($year);
                    $number = self::buildLetterNumber($seq, $year, $padding, $data['classification_code']);
                } while ($this->where('letter_number', $number)->first());
            }
            if ($this->where('letter_number', $number)->first()) {
                throw new \DomainException('Nomor tersebut sudah digunakan. Silakan pilih nomor lain.');
            }
            $id = $this->insert($data + ['letter_number' => $number, 'sequence_number' => $seq]);
            if (!$id || !$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('Registrasi gagal disimpan.');
            }
            return (int) $id;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    protected $table         = 'outgoing_letters';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'qr_code_id',
        'sequence_number',
        'letter_number',
        'issued_at',
        'letter_type',
        'classification_code',
        'subject',
        'sifat',
        'recipient_type',
        'recipient_ref_id',
        'recipient_name',
        'recipient_detail',
        'is_multi_recipient',
        'recipients',
        'letter_data',
        'use_kop',
        'template_id',
        'is_external',
        'external_notes',
        'reference_incoming_id',
        'pdf_url',
        'pdf_path',
        'file_size_bytes',
        'status',
        'revoked_at',
        'revoke_reason',
        'principal_name_snapshot',
        'principal_nip_snapshot',
        'created_by',
    ];

    /**
     * Get filtered + paginated outgoing letters
     */
    public function getFiltered(array $params = []): array
    {
        $builder = $this->db->table('outgoing_letters');

        // Whitelist kolom pengurutan yang aman
        $allowedSort = [
            'issued_at'       => 'issued_at',
            'letter_number'   => 'sequence_number',
            'sequence_number' => 'sequence_number',
            'recipient_name'  => 'recipient_name',
            'subject'         => 'subject',
            'letter_type'     => 'letter_type',
            'status'          => 'status',
            'created_at'      => 'created_at',
        ];

        $sortBy = $params['sort_by'] ?? 'issued_at';
        $order  = strtoupper($params['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $sortColumn = $allowedSort[$sortBy] ?? 'issued_at';

        $builder->orderBy($sortColumn, $order);

        // Pengurutan sekunder untuk menjamin konsistensi baris data
        if ($sortColumn !== 'sequence_number' && $sortColumn !== 'id') {
            $builder->orderBy('sequence_number', $order);
        }

        if (!empty($params['search'])) {
            $s = $params['search'];
            $builder->groupStart();
            $builder->like('letter_number', $s);
            $builder->orLike('recipient_name', $s);
            $builder->orLike('subject', $s);
            $builder->groupEnd();
        }
        if (!empty($params['date_from'])) {
            $builder->where('issued_at >=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $builder->where('issued_at <=', $params['date_to']);
        }
        if (($params['letter_type'] ?? '') === 'ordinary') {
            $builder->where('letter_type !=', 'register_sk');
        } elseif (!empty($params['letter_type'])) {
            $builder->where('letter_type', $params['letter_type']);
        }
        if (!empty($params['status'])) {
            $builder->where('status', $params['status']);
        }

        $limit  = (int) ($params['limit'] ?? 50);
        $page   = (int) ($params['page'] ?? 1);
        $offset = ($page - 1) * $limit;

        $total = $builder->countAllResults(false);
        $data  = $builder->limit($limit, $offset)->get()->getResultArray();

        return compact('data', 'total', 'page', 'limit');
    }

    /**
     * Get next sequence number (atomic via DB transaction & collision-free)
     */
    public function getNextSequenceNumber(int $year): int
    {
        $db = $this->db;
        $db->query("INSERT INTO letter_number_sequences (year, last_sequence, updated_at)
                    VALUES (?, 1, NOW())
                    ON DUPLICATE KEY UPDATE
                        last_sequence = last_sequence + 1,
                        updated_at    = NOW()", [$year]);

        $row = $db->table('letter_number_sequences')
                  ->where('year', $year)
                  ->get()->getRowArray();

        $seq = (int) ($row['last_sequence'] ?? 1);

        // Ensure seq is at least MAX(sequence_number) + 1 from outgoing_letters for this year
        $maxRow = $db->table('outgoing_letters')
                     ->selectMax('sequence_number')
                     ->where('letter_type !=', 'register_sk')
                     ->where('YEAR(issued_at)', $year)
                     ->get()->getRowArray();

        $maxSeq = (int) ($maxRow['sequence_number'] ?? 0);
        if ($maxSeq >= $seq) {
            $seq = $maxSeq + 1;
            $db->table('letter_number_sequences')
               ->where('year', $year)
               ->update(['last_sequence' => $seq, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // Double check letter_number uniqueness in outgoing_letters
        $settings = new \App\Models\SettingsModel();
        $padding  = (int) ($settings->getValue('letter_number_padding') ?? 3);

        while (true) {
            $letterNo = self::buildLetterNumber($seq, $year, $padding);
            $exists   = $db->table('outgoing_letters')->where('letter_number', $letterNo)->countAllResults();
            if ($exists == 0) {
                break;
            }
            $seq++;
            $db->table('letter_number_sequences')
               ->where('year', $year)
               ->update(['last_sequence' => $seq, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        return $seq;
    }

    /**
     * Convert integer month to Roman numeral
     */
    public static function monthToRoman(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $map[$month] ?? 'I';
    }

    /**
     * Build formatted letter number: [seq]/[code]/[year] or customizable
     */
    public static function buildLetterNumber(int $seq, int $year, int $padding = 3, ?string $code = null, ?int $month = null): string
    {
        $code = !empty($code) ? trim($code) : 'PK.01.01';
        $seqPadded = str_pad((string) $seq, $padding, '0', STR_PAD_LEFT);

        return $seqPadded . '/' . $code . '/' . $year;
    }

    /**
     * Get quick stats for dashboard
     */
    public function getStats(): array
    {
        $db = $this->db;
        return [
            'bulan_ini' => $db->table('outgoing_letters')
                ->where('MONTH(issued_at)', date('m'))
                ->where('YEAR(issued_at)', date('Y'))
                ->where('status', 'active')
                ->countAllResults(),
            'tahun_ini' => $db->table('outgoing_letters')
                ->where('YEAR(issued_at)', date('Y'))
                ->where('status', 'active')
                ->countAllResults(),
            'total' => $db->table('outgoing_letters')
                ->countAllResults(),
        ];
    }

    /**
     * Find by QR code ID (for public verification)
     */
    public function findByQrCode(string $qrCodeId): ?array
    {
        return $this->where('qr_code_id', $qrCodeId)
                    ->select('id, letter_number, letter_type, recipient_name, subject, issued_at, status, revoke_reason, created_at')
                    ->first();
    }

    /**
     * Decode JSON fields automatically
     */
    public function decodeJson(array $row): array
    {
        foreach (['recipient_detail', 'recipients', 'letter_data'] as $field) {
            if (!empty($row[$field]) && is_string($row[$field])) {
                $row[$field] = json_decode($row[$field], true);
            }
        }
        return $row;
    }
}
