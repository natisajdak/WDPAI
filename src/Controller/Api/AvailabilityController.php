<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\AbstractController;
use App\Core\Clock;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Service\ForkliftService;
use App\Service\ReservationService;
use App\Validation\Rule\DateFormat;
use App\Validation\ValidationException;
use App\Validation\Validator;
use App\View\View;
use DateTimeImmutable;

/**
 * GET /api/forklifts/{id}/availability?date=YYYY-MM-DD: zajęte godziny wózka w danym dniu (oś dostępności).
 */
final class AvailabilityController extends AbstractController
{
    private const DAYS_BACK = 7;
    private const DAYS_AHEAD = 14;

    public function __construct(
        View $view,
        private readonly ForkliftService $forklifts,
        private readonly ReservationService $reservations,
        private readonly Validator $validator,
        private readonly Translator $translator,
        private readonly Clock $clock,
    ) {
        parent::__construct($view);
    }

    public function show(Request $request): Response
    {
        $forklift = $this->forklifts->find($request->idParam()) ?? throw new NotFoundException('error.forklift_not_found');
        $day = $this->day($request->query('date'));

        $busy = [];

        foreach ($this->reservations->busySlots($this->user($request), $forklift->id, $day) as $slot) {
            $busy[] = [
                'from' => $slot->period->start->format('H:i'),
                // Rezerwacja trwająca do północy (lub dłużej) kończy się na osi o 24:00, a nie 00:00.
                'to' => $slot->period->end->format('Y-m-d') > $day->format('Y-m-d') ? '24:00' : $slot->period->end->format('H:i'),
                'starts_at' => $slot->period->start->format(DATE_ATOM),
                'ends_at' => $slot->period->end->format(DATE_ATOM),
                'mine' => $slot->mine,
            ];
        }

        return $this->json([
            'forklift' => [
                'id' => $forklift->id,
                'code' => $forklift->internalCode,
                'status' => $forklift->status->value,
                'bookable' => $forklift->isBookable(),
                'udt_valid_until' => $forklift->udtValidUntil?->format('Y-m-d'),
            ],
            'date' => $day->format('Y-m-d'),
            'busy' => $busy,
        ]);
    }

    /**
     * Dzień z parametru ?date= (domyślnie dziś), w zakresie od tygodnia wstecz do dwóch tygodni naprzód.
     */
    private function day(?string $raw): DateTimeImmutable
    {
        $today = $this->clock->now()->setTime(0, 0);

        if ($raw === null || $raw === '') {
            return $today;
        }

        $this->validator->validate(['date' => $raw], ['date' => [new DateFormat(DateFormat::DATE)]])->throwIfInvalid();
        $day = new DateTimeImmutable($raw);

        if ($day < $today->modify(sprintf('-%d days', self::DAYS_BACK)) || $day > $today->modify(sprintf('+%d days', self::DAYS_AHEAD))) {
            throw new ValidationException(['date' => $this->translator->trans('availability.error.date_range', [
                'back' => self::DAYS_BACK,
                'ahead' => self::DAYS_AHEAD,
            ])]);
        }

        return $day;
    }
}
