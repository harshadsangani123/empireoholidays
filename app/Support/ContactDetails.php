<?php

namespace App\Support;

use App\Models\CmsPage;

/**
 * Contact details saved in the admin panel, cleaned for public use.
 * Anything missing or fake is returned as null so the page can hide it.
 */
class ContactDetails
{
    private const PLACEHOLDER_NUMBER = '1234567890';

    /**
     * @return array{phone: ?string, email: ?string, whatsapp: ?string, business_hours: ?string, address: ?string, social: array<string, ?string>}
     */
    public static function current(): array
    {
        // Prefer the contact page, then fall back to any footer page.
        $page = CmsPage::published()->where('page_type', 'contact')->first()
            ?? CmsPage::published()->where('page_type', 'footer')->first();

        $field = function (string $key) use ($page): ?string {
            $value = $page?->getContentField($key);

            return is_string($value) && trim($value) !== '' ? trim($value) : null;
        };

        return [
            'phone' => self::phone($field('phone')),
            'email' => $field('email'),
            'whatsapp' => self::whatsapp($field('whatsapp')),
            'business_hours' => $field('business_hours'),
            'address' => $field('address'),
            'social' => [
                'facebook' => self::profileUrl($field('facebook')),
                'instagram' => self::profileUrl($field('instagram')),
                'linkedin' => self::profileUrl($field('linkedin')),
            ],
        ];
    }

    public static function phone(?string $number): ?string
    {
        $digits = self::digits($number);

        return $digits === '' || self::isPlaceholder($digits) ? null : $number;
    }

    /**
     * Number in the format wa.me needs: country code first, digits only.
     */
    public static function whatsapp(?string $number): ?string
    {
        $digits = ltrim(self::digits($number), '0');

        if (self::isPlaceholder($digits)) {
            return null;
        }

        // Indian mobile number without its country code.
        if (preg_match('/^[6-9]\d{9}$/', $digits)) {
            return '91'.$digits;
        }

        return preg_match('/^\d{11,15}$/', $digits) ? $digits : null;
    }

    /**
     * Null for an empty link, or one that only opens the platform's homepage.
     */
    public static function profileUrl(?string $url): ?string
    {
        if (! $url || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        return trim((string) parse_url($url, PHP_URL_PATH), '/') === '' ? null : $url;
    }

    private static function digits(?string $number): string
    {
        return preg_replace('/\D/', '', (string) $number);
    }

    private static function isPlaceholder(string $digits): bool
    {
        return in_array($digits, [self::PLACEHOLDER_NUMBER, '91'.self::PLACEHOLDER_NUMBER], true);
    }
}
