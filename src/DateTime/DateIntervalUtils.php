<?php

declare(strict_types=1);

namespace Ingenerator\PHPUtils\DateTime;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

use function array_diff;
use function array_filter;
use function array_intersect_key;
use function array_keys;
use function array_pop;
use function count;
use function implode;

class DateIntervalUtils
{
    private const array SUPPORTED_HUMAN_COMPONENTS = [
        'y' => 'year',
        'm' => 'month',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    ];

    public static function toHuman(DateInterval $interval): string
    {
        $components = array_filter((array) $interval);

        $supported_components = array_intersect_key(self::SUPPORTED_HUMAN_COMPONENTS, $components);

        if (count($supported_components) !== count($components)) {
            $key_list = implode(', ', array_diff(array_keys($components), array_keys($supported_components)));
            throw new InvalidArgumentException(
                'Cannot humanise a DateInterval with unsupported components: '.$key_list,
            );
        }

        $parts = [];
        foreach ($supported_components as $key => $human_value) {
            $qty = $interval->$key ?? null;
            $parts[] = sprintf('%s %s%s', $qty, $human_value, $qty > 1 ? 's' : '');
        }

        $last_part = array_pop($parts);
        $second_last = array_pop($parts);

        return implode(
            '',
            [
                implode(', ', $parts),
                $parts !== [] ? ', ' : '',
                $second_last,
                $second_last ? ' and ' : '',
                $last_part,
            ],
        );
    }

    /**
     * Calculates the number of seconds represented by the given DateInterval.
     *
     * NB: If the DateInterval contains a `month` component, the result will be based on every month being 730 hours
     * (2,628,000) seconds.
     *
     * This method is intended for cases where you explicitly need a consistent number of seconds (for example for rate
     * limiting, TTL, or time-bucket algorithms that take a configurable time period). Generally, you would only provide
     * DateInterval with an hours, minutes and/or seconds component for these usecases.
     *
     * It is not recommended for pure "calculate interval to/from a time" cases - particularly because if the interval
     * contains day, month or year components the resultant number of seconds will not allow for daylight saving time
     * boundaries or variable length months. Therefore `time() + DateIntervalUtils::toSeconds($interval)` will not
     * produce the same result as `new DateTimeImmutable()->add($interval)`.
     */
    public static function toSeconds(DateInterval $interval): int
    {
        $interval = clone $interval;
        if ($interval->m) {
            // Adding a DateInterval with a `month` component would produce a varying number of seconds depending on
            // the length of the month (e.g. "P2M" from January 2026 will be 31 + 28 days, "P3M" would be 31 + 28 + 31).
            // Convert it into a fixed time period by using the average 730 hours per month.
            $interval->h += ($interval->m * 730);
            $interval->m = 0;
        }

        $start = new DateTimeImmutable('2026-01-01 00:00:00.000000 +00:00');
        $end = $start->add($interval);

        return $end->getTimestamp() - $start->getTimestamp();
    }
}
