<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class CustomerIdentity
{
    public static function normalizeName(mixed $value): mixed
    {
        if (! \is_string($value)) {
            return $value;
        }

        $trimmed = preg_replace('/[\p{Z}\s]+/u', ' ', trim($value));

        return trim($trimmed ?? trim($value));
    }

    public static function normalizeEmail(mixed $value): mixed
    {
        return \is_string($value)
            ? mb_strtolower(trim($value), 'UTF-8')
            : $value;
    }

    public static function normalizePhone(mixed $value): mixed
    {
        if (! \is_string($value)) {
            return $value;
        }

        if (preg_match('/^[0-9+\-\s()]*$/', $value) !== 1) {
            return $value;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if ($digits === '') {
            return trim($value) === '' ? null : $value;
        }

        if (str_starts_with($digits, '0062')) {
            $nationalNumber = substr($digits, 4);

            return str_starts_with($nationalNumber, '0')
                ? $nationalNumber
                : '0'.$nationalNumber;
        }

        if (str_starts_with($digits, '62')) {
            $nationalNumber = substr($digits, 2);

            return str_starts_with($nationalNumber, '0')
                ? $nationalNumber
                : '0'.$nationalNumber;
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    public static function nameKey(string $value): string
    {
        return mb_strtolower((string) self::normalizeName($value), 'UTF-8');
    }

    public static function emailKey(string $value): string
    {
        return (string) self::normalizeEmail($value);
    }

    public static function phoneKey(?string $value): ?string
    {
        $normalized = self::normalizePhone($value);

        return \is_string($normalized) && $normalized !== ''
            ? $normalized
            : null;
    }

    public static function duplicateMessages(array $identity, ?int $ignoreId = null): array
    {
        $messages = [];

        if (isset($identity['nama']) && \is_string($identity['nama'])) {
            $name = self::nameKey($identity['nama']);

            if (self::identityExists('LOWER(nama)', $name, $ignoreId)) {
                $messages['nama'] = 'Nama lengkap sudah digunakan oleh akun lain.';
            }
        }

        if (isset($identity['email']) && \is_string($identity['email'])) {
            $email = self::emailKey($identity['email']);

            if (self::identityExists('LOWER(email)', $email, $ignoreId)) {
                $messages['email'] = 'Email sudah terdaftar. Gunakan email lain.';
            }
        }

        if (isset($identity['no_hp']) && \is_string($identity['no_hp'])) {
            $phone = self::phoneKey($identity['no_hp']);

            if ($phone !== null && self::identityExists('no_hp', $phone, $ignoreId)) {
                $messages['no_hp'] = 'Nomor HP sudah digunakan oleh akun lain.';
            }
        }

        return $messages;
    }

    private static function identityExists(
        string $column,
        string $value,
        ?int $ignoreId
    ): bool {
        $query = DB::table('users');

        if ($ignoreId !== null) {
            $query->where('id_user', '<>', $ignoreId);
        }

        return $query
            ->whereRaw($column.' = ?', [$value])
            ->exists();
    }
}
