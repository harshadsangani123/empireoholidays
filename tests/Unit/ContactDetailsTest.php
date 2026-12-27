<?php

namespace Tests\Unit;

use App\Support\ContactDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContactDetailsTest extends TestCase
{
    #[DataProvider('whatsappNumbers')]
    public function test_whatsapp_numbers_are_normalised(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, ContactDetails::whatsapp($input));
    }

    public static function whatsappNumbers(): array
    {
        return [
            '10-digit Indian number' => ['9016393892', '919016393892'],
            'leading zero' => ['09016393892', '919016393892'],
            'country code and spaces' => ['+91 90163 93892', '919016393892'],
            'international prefix' => ['0091-9016393892', '919016393892'],
            'other country' => ['+44 7911 123456', '447911123456'],
            'old fake fallback' => ['1234567890', null],
            'old fake phone fallback' => ['+1 234 567 890', null],
            'fake with country code' => ['911234567890', null],
            'too short' => ['12345', null],
            'empty' => ['', null],
            'missing' => [null, null],
        ];
    }

    #[DataProvider('profileUrls')]
    public function test_platform_homepages_are_not_profiles(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, ContactDetails::profileUrl($input));
    }

    public static function profileUrls(): array
    {
        return [
            'homepage' => ['https://www.facebook.com/', null],
            'homepage without slash' => ['https://www.instagram.com', null],
            'homepage with query' => ['https://www.linkedin.com/?trk=x', null],
            'empty' => ['', null],
            'missing' => [null, null],
            'not a web link' => ['javascript:alert(1)', null],
            'profile' => ['https://www.instagram.com/example/', 'https://www.instagram.com/example/'],
        ];
    }

    public function test_fake_phone_is_removed_and_real_phone_is_kept(): void
    {
        $this->assertNull(ContactDetails::phone('+1 234 567 890'));
        $this->assertSame('+91 9016393892', ContactDetails::phone('+91 9016393892'));
    }
}
