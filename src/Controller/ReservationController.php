<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Clock;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\ReservationConflictException;
use App\Domain\Query\ReservationScope;
use App\Http\Exception\BadRequestException;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\Ability;
use App\Security\Authorization;
use App\Security\SessionInterface;
use App\Service\ReservationService;
use App\View\View;

final class ReservationController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly ReservationService $reservations,
        private readonly Authorization $authorization,
        private readonly SessionInterface $session,
        private readonly Translator $translator,
        private readonly Clock $clock,
    ) {
        parent::__construct($view);
    }

    /**
     * GET /reservations?scope=upcoming|history|cancelled
     */
    public function index(Request $request): Response
    {
        $scope = ReservationScope::tryFrom($request->query('scope') ?? ReservationScope::Upcoming->value)
            ?? throw new BadRequestException('error.invalid_filter');
        $user = $this->user($request);

        return $this->render('reservations/index', [
            'titleKey' => 'reservations.title',
            'scope' => $scope,
            'scopes' => ReservationScope::cases(),
            'reservations' => $this->reservations->list($user, $scope),
            'showOperator' => $this->authorization->can($user, Ability::ViewAllReservations),
            'now' => $this->clock->now(),
        ]);
    }

    /**
     * POST /reservations/{id}/cancel
     */
    public function cancel(Request $request): Response
    {
        try {
            $this->reservations->cancel($this->user($request), $request->idParam());
            $this->session->flash('success', $this->translator->trans('reservation.cancelled'));
        } catch (ReservationConflictException $e) {
            $this->session->flash('error', $this->translator->trans($e->messageKey));
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        return $this->redirect('/reservations');
    }
}
