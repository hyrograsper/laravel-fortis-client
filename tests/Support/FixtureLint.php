<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Tests\Support;

/**
 * Fails public fixtures that carry anything that looks like a real Fortis id,
 * credential, email address or card number.
 */
final class FixtureLint
{
    /**
     * Fake 24-hex ids that fixtures may use. Never add a real id here.
     */
    public const array ALLOWED_IDS = [
        '0000000000000000000000a1',
        '0000000000000000000000a2',
        '0000000000000000000000a3',
        '0000000000000000000000a4',
        '0000000000000000000000a5',
        '0000000000000000000000b1',
        '0000000000000000000000c1',
        '0000000000000000000000c2',
    ];

    /**
     * @return list<string>
     */
    public static function violations(string $contents): array
    {
        $violations = [];

        preg_match_all('/(?<![0-9a-f])[0-9a-f]{24}(?![0-9a-f])/i', $contents, $ids);

        foreach ($ids[0] as $id) {
            if (! in_array(mb_strtolower($id), self::ALLOWED_IDS, true)) {
                $violations[] = "24-hex id not on the allow-list: {$id}";
            }
        }

        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $contents, $emails);

        foreach ($emails[0] as $email) {
            $violations[] = "email address: {$email}";
        }

        preg_match_all('/(?<!\d)\d{13,19}(?!\d)/', $contents, $numbers);

        foreach ($numbers[0] as $number) {
            $violations[] = "card-number-shaped digits: {$number}";
        }

        preg_match_all('/"([^"\\\\]{20,})"/', $contents, $strings);

        foreach ($strings[1] as $string) {
            if (self::looksLikeASecret($string)) {
                $violations[] = "key-shaped string: {$string}";
            }
        }

        return $violations;
    }

    private static function looksLikeASecret(string $value): bool
    {
        if (preg_match('/^[0-9a-f]{24}$/i', $value) === 1) {
            return false;
        }

        if (str_starts_with($value, 'eyJ')) {
            return true;
        }

        return preg_match('/^[A-Za-z0-9_\-+\/=.]+$/', $value) === 1
            && preg_match('/[A-Za-z]/', $value) === 1
            && preg_match('/\d/', $value) === 1;
    }
}
