<?php

namespace App\Modules\Polls\Support;

use App\Support\DisplayTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The optional deadline of a poll: a datetime-local field ("2030-05-01T18:00") in
 * Europe/Berlin, stored in UTC.
 */
final class DeadlineInput
{
    public const FORMAT = 'Y-m-d\TH:i';

    /**
     * @param  string|null  $current  the stored value as formatted by value(); unchanged values skip the "in the future" check
     * @return list<mixed>
     */
    public static function rules(?string $current = null): array
    {
        return [
            'nullable',
            'string',
            'date_format:'.self::FORMAT,
            function (string $attribute, mixed $value, Closure $fail) use ($current) {
                if (! is_string($value) || $value === $current) {
                    return;
                }
                $deadline = self::parse($value);
                if ($deadline === null) {
                    return;
                }
                if (! $deadline->isFuture()) {
                    $fail(__('Das Ende der Abstimmung muss in der Zukunft liegen.'));
                } elseif ($deadline->year >= 2100) {
                    $fail(__('Bitte wähle ein früheres Datum.'));
                }
            },
        ];
    }

    public static function parse(?string $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        $deadline = DateTimeImmutable::createFromFormat('!'.self::FORMAT, $value, new DateTimeZone(DisplayTime::zone()));
        if ($deadline === false || $deadline->format(self::FORMAT) !== $value) {
            return null;
        }

        return CarbonImmutable::instance($deadline)->utc();
    }

    /**
     * Value for the datetime-local field.
     */
    public static function value(?CarbonInterface $deadline): string
    {
        return $deadline !== null ? DisplayTime::local($deadline)->format(self::FORMAT) : '';
    }
}
