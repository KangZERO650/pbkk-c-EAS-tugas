<?php

namespace Tests\Unit;

use App\Validation\PhoneRules;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Lapis 1: Unit Test murni untuk aturan validasi nomor telepon (+xx yyyy & 08yyyy).
 */
final class PhoneValidationTest extends CIUnitTestCase
{
    public function testValidPhoneNumbersPass(): void
    {
        $rules = new PhoneRules();
        $validNumbers = [
            '081234567890',
            '0811111111',
            '081234567890123',
            '+62 81234567890',
            '+1 4155550132',
            '+81 9012345678',
            '+852 91234567',
        ];

        foreach ($validNumbers as $phone) {
            $error = null;
            $this->assertTrue(
                $rules->valid_phone($phone, $error),
                "Nomor valid seharusnya diterima: {$phone}"
            );
            $this->assertNull($error);
        }
    }

    public function testInvalidPhoneNumbersAreRejected(): void
    {
        $rules = new PhoneRules();
        $invalidNumbers = [
            // Non-08 lokal
            '02112345678',
            '07123456789',
            '09123456789',
            // Internasional tanpa +
            '628123456789',
            '62 8123456789',
            // Internasional tanpa spasi
            '+628123456789',
            // Kode negara diawali 0
            '+01 8123456789',
            '+08123456789',
            // Angka 0 setelah kode negara
            '+62 08123456789',
            // Karakter non-digit / pemisah terlarang
            '0812-3456-7890',
            '0812 3456 7890',
            '0812abcd5678',
            '+62 812-3456-7890',
            '(0812)3456789',
            // Panjang di luar batas
            '0812345',
            '0812345678901234',
            '+62 12345',
            '+62 12345678901234',
            // Spasi ganda / hanya spasi
            '+62  8123456789',
            '   ',
        ];

        foreach ($invalidNumbers as $phone) {
            $error = null;
            $this->assertFalse(
                $rules->valid_phone($phone, $error),
                "Nomor tidak valid seharusnya ditolak: {$phone}"
            );
            $this->assertSame(PhoneRules::ERROR_MESSAGE, $error);
        }
    }

    public function testNormalizeAndValidationServiceIntegration(): void
    {
        $this->assertNull(PhoneRules::normalize(null));
        $this->assertNull(PhoneRules::normalize(''));
        $this->assertNull(PhoneRules::normalize('   '));
        $this->assertSame('+62 81234567890', PhoneRules::normalize('  +62 81234567890  '));

        $validation = service('validation');
        $validation->setRules(['phone' => 'permit_empty|max_length[30]|valid_phone']);

        $this->assertTrue($validation->run(['phone' => '']));
        $validation->reset()->setRules(['phone' => 'permit_empty|max_length[30]|valid_phone']);
        $this->assertTrue($validation->run(['phone' => null]));
        $validation->reset()->setRules(['phone' => 'permit_empty|max_length[30]|valid_phone']);
        $this->assertTrue($validation->run(['phone' => '+62 81234567890']));
        $validation->reset()->setRules(['phone' => 'permit_empty|max_length[30]|valid_phone']);
        $this->assertFalse($validation->run(['phone' => '02112345678']));
        $this->assertSame(PhoneRules::ERROR_MESSAGE, $validation->getError('phone'));
    }
}
