<?php

declare(strict_types=1);

namespace test\unit\Ingenerator\PHPUtils\DateTime;

use DateInterval;
use DateTimeImmutable;
use Ingenerator\PHPUtils\DateTime\DateIntervalUtils;
use InvalidArgumentException;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DateIntervalUtilsTest extends TestCase
{
    #[TestWith(['P5M', '5 months'])]
    #[TestWith(['P1Y', '1 year'])]
    #[TestWith(['P10Y', '10 years'])]
    #[TestWith(['P3W', '21 days', 'NOTE: Weeks is always compiled-out to days in the object, cannot get back to it.'])]
    #[TestWith(['P3W2D', '23 days', 'NOTE: Weeks is always compiled-out to days in the object, cannot get back to it.'])]
    #[TestWith(['P1Y3M', '1 year and 3 months'])]
    #[TestWith(['P2Y3M2D', '2 years, 3 months and 2 days'])]
    #[TestWith(['PT4H', '4 hours'])]
    #[TestWith(['P3DT4H', '3 days and 4 hours'])]
    #[TestWith(['PT5M4S', '5 minutes and 4 seconds'])]
    public function testItCanParseToHumanString(string $interval_string, string $expect): void
    {
        $this->assertSame(
            $expect,
            DateIntervalUtils::toHuman(new DateInterval($interval_string))
        );
    }

    public static function provider_unsupported_human_intervals(): Iterator
    {
        $diff = fn (string $dt1, string $dt2) => new DateTimeImmutable($dt1)->diff(new DateTimeImmutable($dt2));
        yield 'with micros e.g. from a diff' => [$diff('now', 'now')];
        yield 'negative' => [$diff('2022-01-01 10:03:03', '2021-03-02 10:02:03')];
    }

    #[DataProvider('provider_unsupported_human_intervals')]
    public function testToHumanThrowsWithUnsupportedIntervals(DateInterval $interval): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateIntervalUtils::toHuman($interval);
    }

    /**
     * @return iterable<string, array{DateInterval, int}>
     */
    public static function provider_to_seconds(): iterable
    {
        $seconds_per_hour = 60 * 60;
        $seconds_per_day = $seconds_per_hour * 24;

        yield 'one second' => [new DateInterval('PT1S'), 1];
        yield '59 seconds' => [new DateInterval('PT59S'), 59];
        yield 'one minute' => [new DateInterval('PT60S'), 60];

        yield '59 minutes 59 seconds' => [
            new DateInterval('PT59M59S'),
            $seconds_per_hour - 1,
        ];

        yield 'one hour' => [
            new DateInterval('PT1H'),
            $seconds_per_hour,
        ];

        yield 'one day' => [
            new DateInterval('P1D'),
            $seconds_per_day,
        ];

        yield 'one hundred days' => [
            new DateInterval('P100D'),
            $seconds_per_day * 100,
        ];

        yield 'one year' => [
            new DateInterval('P1Y'),
            $seconds_per_day * 365,
        ];

        // Months use a standard number of hours per month so that the seconds is always consistent to the correct
        // proportion of the seconds in a year.
        $seconds_per_month = (int) ((365 * $seconds_per_day) / 12);
        yield 'one month' => [
            new DateInterval('P1M'),
            $seconds_per_month,
        ];

        yield 'two months' => [
            new DateInterval('P2M'),
            2 * $seconds_per_month,
        ];

        yield 'two months and 3 days' => [
            new DateInterval('P2M3D'),
            (2 * $seconds_per_month) + (3 * $seconds_per_day),
        ];

        yield '11 months and an extra hour' => [
            new DateInterval('P11MT1H'),
            (11 * $seconds_per_month) + $seconds_per_hour,
        ];

        yield 'twelve months (= 1 year)' => [
            new DateInterval('P12M'),
            365 * $seconds_per_day,
        ];
    }

    #[DataProvider('provider_to_seconds')]
    public function testToSecondsCalculatesCorrectNumberOfSeconds(DateInterval $interval, int $seconds): void
    {
        $original = clone $interval;
        $this->assertSame($seconds, DateIntervalUtils::toSeconds($interval));
        $this->assertEquals($original, $interval, 'Passed object is not mutated');
    }
}
