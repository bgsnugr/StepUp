<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UtcOrderDate
{
    public static function format(?string $utcDateTime): ?string
    {
        if ($utcDateTime === null) {
            return null;
        }

        return Carbon::parse($utcDateTime, 'UTC')
            ->setTimezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y, H:i') . ' WIB';
    }

    public static function utcRange(Carbon $startDate, Carbon $endDate): array
    {
        return [
            $startDate->copy()->startOfDay()->setTimezone('UTC'),
            $endDate->copy()->endOfDay()->setTimezone('UTC'),
        ];
    }

    public static function periodExpression(
        string $period,
        string $column
    ): string {
        $driver = DB::connection()->getDriverName();
        $localDateTime = $driver === 'sqlite'
            ? "datetime({$column}, '+7 hours')"
            : "CONVERT_TZ({$column}, '+00:00', '+07:00')";

        if ($period === 'daily') {
            return "DATE({$localDateTime})";
        }

        if ($period === 'monthly') {
            return $driver === 'sqlite'
                ? "strftime('%Y-%m', {$localDateTime})"
                : "DATE_FORMAT({$localDateTime}, '%Y-%m')";
        }

        throw new InvalidArgumentException('Periode tanggal pesanan tidak valid.');
    }
}
