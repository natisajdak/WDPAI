<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Core\Clock;
use App\Http\Request;
use App\Http\Response;
use App\Service\ReportService;
use App\View\View;

/**
 * Raport miesięczny wykorzystania floty. Trasa z wyrażeniem regularnym:
 * /admin/reports/{year:\d{4}}/{month:0[1-9]|1[0-2]}, więc /admin/reports/2026/13 kończy się 404.
 */
final class ReportController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly ReportService $reports,
        private readonly Clock $clock,
    ) {
        parent::__construct($view);
    }

    /**
     * GET /admin/reports: bieżący miesiąc.
     */
    public function index(Request $request): Response
    {
        return $this->redirect('/admin/reports/' . $this->clock->now()->format('Y/m'));
    }

    public function monthly(Request $request): Response
    {
        return $this->render('admin/reports/monthly', [
            'titleKey' => 'report.title',
            'report' => $this->reports->monthly($this->user($request), (int) $request->param('year'), (int) $request->param('month')),
        ]);
    }
}
