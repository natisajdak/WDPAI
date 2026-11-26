<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\AbstractController;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\Exception\ReservationRuleException;
use App\Http\Exception\ConflictException;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Service\ReservationService;
use App\Validation\Rule\DateFormat;
use App\Validation\Rule\IntRange;
use App\Validation\Rule\Required;
use App\Validation\ValidationException;
use App\Validation\Validator;
use App\View\View;
use DateTimeImmutable;

/**
 * POST /api/reservations (JSON, token CSRF w nagłówku X-CSRF-Token).
 * Odpowiedzi: 201 utworzono, 401 brak sesji, 403 rola bez prawa rezerwacji, 404 brak wózka,
 * 409 termin zajęty lub wózek niedostępny, 422 niepoprawne dane.
 */
final class ReservationApiController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly ReservationService $reservations,
        private readonly Validator $validator,
        private readonly Translator $translator,
    ) {
        parent::__construct($view);
    }

    public function store(Request $request): Response
    {
        $result = $this->validator->validate($request->all(), [
            'forklift_id' => [new Required(), new IntRange(1, PHP_INT_MAX)],
            'starts_at' => [new Required(), new DateFormat(DateFormat::DATETIME_LOCAL)],
            'ends_at' => [new Required(), new DateFormat(DateFormat::DATETIME_LOCAL)],
        ]);
        $result->throwIfInvalid();
        $data = $result->validated();

        try {
            $reservation = $this->reservations->create(
                $this->user($request),
                (int) $data['forklift_id'],
                $this->parseLocal((string) $data['starts_at']),
                $this->parseLocal((string) $data['ends_at']),
            );
        } catch (ReservationRuleException $e) {
            throw new ValidationException([$e->field => $this->translator->trans($e->messageKey, $e->params)]);
        } catch (ReservationConflictException $e) {
            throw new ConflictException($e->messageKey);
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        return $this->json([
            'id' => $reservation->id,
            'forklift_id' => $reservation->forkliftId,
            'starts_at' => $reservation->period->start->format(DATE_ATOM),
            'ends_at' => $reservation->period->end->format(DATE_ATOM),
            'status' => $reservation->status->value,
            'message' => $this->translator->trans('reservation.created'),
        ], 201)->withHeader('Location', '/reservations');
    }

    /**
     * Wartość z pola datetime-local to czas lokalny bez strefy, więc interpretujemy ją w strefie aplikacji.
     */
    private function parseLocal(string $value): DateTimeImmutable
    {
        return DateTimeImmutable::createFromFormat('!' . DateFormat::DATETIME_LOCAL, $value)
            ?: throw new ValidationException(['starts_at' => $this->translator->trans('validation.date')]);
    }
}
