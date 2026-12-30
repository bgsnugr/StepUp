<?php

namespace App\Casts;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class UtcDateTime implements CastsAttributes
{
    public function get(
        Model $_model,
        string $_key,
        mixed $value,
        array $_attributes
    ): ?Carbon {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value, 'UTC')
            ->setTimezone(config('app.timezone'));
    }

    public function set(
        Model $model,
        string $_key,
        mixed $value,
        array $_attributes
    ): ?string {
        if ($value === null) {
            return null;
        }

        $date = $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse($value, config('app.timezone'));

        return $date->utc()->format($model->getDateFormat());
    }
}
