<?php

namespace App\Models;

use App\Enums\RegistrationMode;
use Illuminate\Database\Eloquent\Model;

/**
 * Who can get an account, edited in the admin area. A single row (id = 1).
 * Other code reads it through App\Support\Registration.
 *
 * @property int $id
 * @property RegistrationMode $mode
 * @property string|null $host_name
 */
class RegistrationSetting extends Model
{
    protected $fillable = ['mode', 'host_name'];

    protected function casts(): array
    {
        return ['mode' => RegistrationMode::class];
    }

    public static function current(): self
    {
        return self::query()->find(1) ?? self::query()->forceCreate(['id' => 1])->refresh();
    }
}
