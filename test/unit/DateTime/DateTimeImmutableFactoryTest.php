<?php

declare(strict_types=1);

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 *
 * @licence   BSD-3-Clause
 */

namespace test\unit\Ingenerator\PHPUtils\DateTime;

use DateTime;
use DateTimeImmutable;
use Ingenerator\PHPUtils\DateTime\DateString;
use Ingenerator\PHPUtils\DateTime\DateTimeImmutableFactory;
use InvalidArgumentException;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

use function date_default_timezone_get;
use function date_default_timezone_set;

final class DateTimeImmutableFactoryTest extends TestCase
{
    #[TestWith(['2017-07-09 10:01:02', '2017-07-09T10:01:02.000000+01:00'])]
    public function testItFactoriesCorrectObjectFromValidYmdhisInDefaultTz(string $input, string $expect): void
    {
        $actual = $this->runWithDefaultTZ(fn (): DateTimeImmutable => DateTimeImmutableFactory::fromYmdHis($input));
        $this->assertSame('Europe/London', $actual->getTimezone()->getName());
        $this->assertSame($expect, $actual->format('Y-m-d\TH:i:s.uP'));
    }

    #[TestWith([''])]
    #[TestWith(['yesterday'])]
    #[TestWith(['2017-11-10'])]
    #[TestWith(['2017-11-10 26:10:10'])]
    #[TestWith(['2017-14-10'])]
    #[TestWith(['10/11/2017'])]
    public function testItThrowsFromInvalidYmdhisInput(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateTimeImmutableFactory::fromYmdHis($input);
    }

    #[TestWith(['2017-07-09', '2017-07-09T00:00:00.000000+01:00'])]
    public function testItFactoriesCorrectObjectFromValidYmdInDefaultTz(string $input, string $expect): void
    {
        $actual = $this->runWithDefaultTZ(fn (): DateTimeImmutable => DateTimeImmutableFactory::fromYmd($input));
        $this->assertSame('Europe/London', $actual->getTimezone()->getName());
        $this->assertSame($expect, $actual->format('Y-m-d\TH:i:s.uP'));
    }

    #[TestWith([''])]
    #[TestWith(['yesterday'])]
    #[TestWith(['2017-11-10 26:10:10'])]
    #[TestWith(['2017-14-10'])]
    #[TestWith(['10/11/2017'])]
    public function testItThrowsFromInvalidYmdInput(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateTimeImmutableFactory::fromYmd($input);
    }

    #[TestWith(['2017-07-09', '2017-07-09T00:00:00.000000+01:00'])]
    #[TestWith(['', null])]
    #[TestWith([null, null])]
    public function testItFactoriesOptionalValidYmd(?string $input, ?string $expect): void
    {
        $actual = $this->runWithDefaultTZ(fn (): ?DateTimeImmutable => DateTimeImmutableFactory::fromOptionalYmd($input));
        if ($expect === null) {
            $this->assertNull($actual, 'Should return null');
        } else {
            $this->assertInstanceOf(DateTimeImmutable::class, $actual);
            $this->assertSame('Europe/London', $actual->getTimezone()->getName());
            $this->assertSame($expect, $actual->format('Y-m-d\TH:i:s.uP'));
        }
    }

    #[TestWith(['yesterday'])]
    #[TestWith(['2017-11-10 26:10:10'])]
    #[TestWith(['2017-14-10'])]
    #[TestWith(['10/11/2017'])]
    public function testItThrowsFromInvalidOptionalYmdInput(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateTimeImmutableFactory::fromOptionalYmd($input);
    }

    public function testItFactoriesFromUnixTimestampInDefaultTz(): void
    {
        $actual = $this->runWithDefaultTZ(fn (): DateTimeImmutable => DateTimeImmutableFactory::atUnixSeconds(1600947830));
        $this->assertSame('Europe/London', $actual->getTimezone()->getName());
        $this->assertSame('2020-09-24T12:43:50+01:00', $actual->format(DateTime::ATOM));
    }

    #[TestWith([1598008554.643, '2020-08-21T12:15:54.643000+01:00'])]
    #[TestWith(['1598008554.64321424', '2020-08-21T12:15:54.643214+01:00'])]
    #[TestWith([1274437650, '2010-05-21T11:27:30.000000+01:00'])]
    #[TestWith([1274437650, '2010-05-21T11:27:30.000000+01:00'])]
    #[TestWith([1274437650.0, '2010-05-21T11:27:30.000000+01:00'])]
    public function testItFactoriesFromMicrotimeInDefaultTz(int|float|string $val, string $expect): void
    {
        $actual = $this->runWithDefaultTZ(fn (): DateTimeImmutable => DateTimeImmutableFactory::atMicrotime($val));
        $this->assertSame('Europe/London', $actual->getTimezone()->getName());
        $this->assertSame($expect, $actual->format('Y-m-d\TH:i:s.uP'));
    }

    #[TestWith(['2020-03-04 10:11:12', 'Y-m-d H:i:s', '2020-03-04T10:11:12.000000+00:00'])]
    #[TestWith(['2020-08-21 12:15:54.643214+01:00', 'Y-m-d H:i:s.uP', '2020-08-21T12:15:54.643214+01:00'])]
    public function testItFactoriesFromStrictDateFormat(string $val, string $format, string $expect): void
    {
        $actual = DateTimeImmutableFactory::fromStrictFormat($val, $format);
        $this->assertInstanceOf(DateTimeImmutable::class, $actual);
        $this->assertSame($expect, $actual->format('Y-m-d\TH:i:s.uP'));
    }

    #[TestWith(['01-02-2020 10:20:30', 'Y-m-d H:i:s'])]
    #[TestWith(['2021-02-23 15:16:17', 'Y-m-d\TH:i:s.uP'])]
    public function testItThrowsFromStrictDateFormat(string $val, string $format): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("`$val` is not a valid date/time in the format `$format`");
        DateTimeImmutableFactory::fromStrictFormat($val, $format);
    }

    /**
     * @return Iterator<string, array<string>>
     */
    public static function provider_from_iso_ms(): Iterator
    {
        yield '6 millis in +00:00' => ['2023-02-02T10:03:02.123456+00:00', '2023-02-02T10:03:02.123456+00:00'];
        yield '6 millis in +01:00' => ['2024-01-10T12:23:42.456789+01:00', '2024-01-10T12:23:42.456789+01:00'];
        yield '6 millis in -06:30' => ['2023-04-30T15:56:15.987654-06:30', '2023-04-30T15:56:15.987654-06:30'];
        yield '6 millis, Zulu time' => ['2023-02-02T10:03:02.123456Z', '2023-02-02T10:03:02.123456+00:00'];
        yield '6 millis, zulu time' => ['2023-02-02T10:03:02.123456z', '2023-02-02T10:03:02.123456+00:00'];
        yield 'without millis in +01:00' => ['2023-04-30T15:56:15+01:00', '2023-04-30T15:56:15.000000+01:00'];
        yield 'without millis in zulu' => ['2023-04-30T15:56:15Z', '2023-04-30T15:56:15.000000+00:00'];
        yield '3-digit millis in zulu' => ['2023-04-30T15:56:15.123Z', '2023-04-30T15:56:15.123000+00:00'];
        yield '9-digit millis in zulu' => ['2023-04-30T15:56:15.1234561239Z', '2023-04-30T15:56:15.123456+00:00'];
        yield '8-digit millis numeric tz' => ['2023-04-30T15:56:15.12345642-03:30', '2023-04-30T15:56:15.123456-03:30'];
        // We don't want to round, because if this represents "now" we don't want to risk getting even a ms into the
        // future. Also, lower-precision clocks don't round time, they wait till the next full tick and roll over
        yield 'extra millis are truncated' => ['2023-04-30T15:56:15.1234566-03:30', '2023-04-30T15:56:15.123456-03:30'];
    }

    #[DataProvider('provider_from_iso_ms')]
    public function testItFactoriesFromIsoFormat(string $input, string $expect): void
    {
        $actual = DateTimeImmutableFactory::fromIso($input);
        $this->assertSame($expect, DateString::isoMS($actual));
    }

    /**
     * @return Iterator<string, array<string>>
     */
    public static function provider_throws_from_invalid_iso(): Iterator
    {
        yield 'missing T separator' => ['2023-04-30 15:56:15.12345642-03:30'];
        yield 'named timezone' => ['2023-04-30T15:56:15.12345642 Europe/London'];
        yield 'nonsense date' => ['2023-02-31T15:56:15.12345642+00:00'];
        yield 'nonsense date, zulu' => ['2023-02-31T15:56:15.12345642Z'];
        yield 'nonsense time' => ['2023-02-28T45:23:59+00:00'];
    }

    #[DataProvider('provider_throws_from_invalid_iso')]
    public function testItThrowsFromInvalidIsoFormat(string $input): void
    {
        $this->expectExceptionMessage("`$input` cannot be parsed as a valid ISO date-time");
        $this->expectException(InvalidArgumentException::class);
        DateTimeImmutableFactory::fromIso($input);
    }

    public function testItCanFactoryWithZeroMicros(): void
    {
        $result = DateTimeImmutableFactory::zeroMicros(
            DateTimeImmutableFactory::fromIso('2023-01-03T10:02:03.123456+01:00')
        );
        $this->assertSame('2023-01-03T10:02:03.000000+01:00', DateString::isoMS($result));
    }

    public function testZeroMicrosUsesCurrentTimeByDefault(): void
    {
        $before = DateTimeImmutableFactory::fromYmdHis(date('Y-m-d H:i:s'));
        $result = DateTimeImmutableFactory::zeroMicros();
        $after = new DateTimeImmutable();
        $this->assertSame('000000', $result->format('u'), 'Micros are zero');
        $this->assertLessThanOrEqual($after, $result, 'Should be before now');
        $this->assertGreaterThanOrEqual($before, $result, 'Should be after start of test (ignoring micros)');
    }

    public function testItCanFactoryWithZeroTime(): void
    {
        $result = DateTimeImmutableFactory::zeroTime(
            DateTimeImmutableFactory::fromIso('2023-01-03T10:02:03.123456+01:00')
        );
        $this->assertSame('2023-01-03T00:00:00.000000+01:00', DateString::isoMS($result));
    }

    public function testZeroTimeUsesCurrentTimeByDefault(): void
    {
        $before = new DateTimeImmutable('00:00:00.000000');
        $result = DateTimeImmutableFactory::zeroTime();
        $after = new DateTimeImmutable('00:00:00.000000');

        $this->assertSame('00:00:00.000000', $result->format('H:i:s.u'), 'Time is midnight');
        $this->assertLessThanOrEqual($after, $result, 'Should be after start of test');
        $this->assertGreaterThanOrEqual($before, $result, 'Should be before end of test (ignoring time)');
    }

    /**
     * @template T of mixed
     *
     * @param callable():T $callable
     *
     * @return T
     */
    private function runWithDefaultTZ(callable $callable, string $tz = 'Europe/London'): mixed
    {
        $old_default = date_default_timezone_get();
        try {
            date_default_timezone_set($tz);

            return $callable();
        } finally {
            date_default_timezone_set($old_default);
        }
    }
}
