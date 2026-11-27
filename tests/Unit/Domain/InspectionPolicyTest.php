<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Enum\ReservationStatus;
use App\Domain\Policy\InspectionPolicy;
use App\Domain\ReadModel\InspectionResult;
use App\Domain\ValueObject\InspectionAnswer;
use App\Domain\ValueObject\TimeRange;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InspectionPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ReservationStatus, ?string}>
     */
    public static function moments(): iterable
    {
        yield '31 min przed startem' => ['2026-10-20 07:29', ReservationStatus::Active, 'inspection.blocked.too_early'];
        yield 'dokładnie 30 min przed' => ['2026-10-20 07:30', ReservationStatus::Active, null];
        yield 'w trakcie rezerwacji' => ['2026-10-20 12:00', ReservationStatus::Active, null];
        yield 'po końcu' => ['2026-10-20 16:00', ReservationStatus::Active, 'inspection.blocked.ended'];
        yield 'anulowana' => ['2026-10-20 09:00', ReservationStatus::Cancelled, 'inspection.blocked.not_active'];
    }

    #[DataProvider('moments')]
    public function testInspectionWindow(string $now, ReservationStatus $status, ?string $expected): void
    {
        $period = new TimeRange(new DateTimeImmutable('2026-10-20 08:00'), new DateTimeImmutable('2026-10-20 16:00'));

        self::assertSame($expected, InspectionPolicy::blockReason($status, $period, new DateTimeImmutable($now)));
    }

    public function testFailedAnswerRequiresComment(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InspectionAnswer(1, false, '   ');
    }

    public function testResultPassesOnlyWhenAllAnswersAreOk(): void
    {
        $answer = static fn (bool $ok): array => ['labelKey' => 'checklist.brakes', 'isCritical' => true, 'isOk' => $ok, 'comment' => null];
        $at = new DateTimeImmutable('2026-10-20 07:50');

        self::assertTrue((new InspectionResult(1, 1, $at, null, [$answer(true), $answer(true)]))->passed());
        self::assertFalse((new InspectionResult(1, 1, $at, null, [$answer(true), $answer(false)]))->passed());
    }
}
