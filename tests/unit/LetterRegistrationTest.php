<?php

use App\Models\OutgoingLetterModel;
use PHPUnit\Framework\TestCase;

final class LetterRegistrationTest extends TestCase
{
    public function testDecisionNumberUsesCalendarYearAndMinimumTwoDigits(): void
    {
        foreach ([1 => '01', 9 => '09', 10 => '10', 99 => '99', 100 => '100'] as $seq => $prefix) {
            $number = OutgoingLetterModel::decisionNumber($seq, 2026);
            self::assertSame($prefix . ' Tahun 2026', $number);
            self::assertTrue(OutgoingLetterModel::isDecisionNumber($number));
        }
        self::assertSame('01 Tahun 2027', OutgoingLetterModel::decisionNumber(1, 2027));
        self::assertTrue(OutgoingLetterModel::isDecisionNumber(' 1 TAHUN 2026 '));
        self::assertFalse(OutgoingLetterModel::isDecisionNumber(OutgoingLetterModel::buildLetterNumber(1, 2026)));
    }

    public function testOnlyIssuedLettersVerifyAsValid(): void
    {
        self::assertSame('not_found', OutgoingLetterModel::verificationStatus(null));
        self::assertSame('valid', OutgoingLetterModel::verificationStatus('active'));
        foreach (['registered', 'cancelled', 'revoked'] as $status) {
            self::assertSame($status, OutgoingLetterModel::verificationStatus($status));
        }
        self::assertNotSame('valid', OutgoingLetterModel::verificationStatus('expired'));
    }
}
