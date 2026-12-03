<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Cron\CronJobRegistry;
use App\Cron\CronRunner;
use App\Cron\CronRunRepositoryInterface;
use App\Cron\CronRunStatus;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\SessionInterface;
use App\View\View;

/**
 * Log zadań cyklicznych (/admin/cron-runs) i ręczne uruchomienie zadania, np. na potrzeby demo.
 */
final class CronRunController extends AbstractController
{
    private const RECENT_RUNS = 50;

    public function __construct(
        View $view,
        private readonly CronJobRegistry $jobs,
        private readonly CronRunner $runner,
        private readonly CronRunRepositoryInterface $runs,
        private readonly Translator $translator,
        private readonly SessionInterface $session,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        return $this->render('admin/cron/index', [
            'titleKey' => 'cron.title',
            'jobs' => $this->jobs->all(),
            'runs' => $this->runs->recent(self::RECENT_RUNS),
        ]);
    }

    /**
     * POST /admin/cron-runs/{job}/run: to samo zadanie, które uruchamia supercronic, z tym samym zapisem w logu.
     */
    public function run(Request $request): Response
    {
        $job = $this->jobs->find($request->param('job')) ?? throw new NotFoundException();
        $run = $this->runner->run($job);

        $this->session->flash(
            $run->status === CronRunStatus::Success ? 'success' : 'error',
            $this->translator->trans('cron.run_finished', ['job' => $job->name(), 'message' => $run->summary($this->translator)]),
        );

        return $this->redirect('/admin/cron-runs');
    }
}
