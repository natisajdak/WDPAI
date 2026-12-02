<?php
/** @var \App\View\View $this */

use App\Security\Ability;

$user = $this->currentUser();

$links = [];
if ($user !== null) {
    $links = [
        ['/dashboard', 'nav.dashboard'],
        ['/forklifts', 'nav.forklifts'],
        ['/reservations', 'nav.reservations'],
        ['/faults', 'nav.faults'],
    ];
    if ($this->can(Ability::ViewReports)) {
        $links[] = ['/admin/reports', 'nav.reports'];
    }
    if ($this->can(Ability::ManageUsers)) {
        $links[] = ['/admin/users', 'nav.users'];
        $links[] = ['/admin/cron-runs', 'nav.cron'];
    }
}
?>
<header class="site-header">
    <div class="site-header__inner container">
        <a class="brand" href="/">
            <svg class="brand__logo" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
                <rect width="32" height="32" rx="6" fill="#f2b705"/>
                <path d="M6 8h2v14h4v-6h7l2 6h1V8h2v16H6z" fill="#1b2229"/>
                <circle cx="10" cy="25" r="2.5" fill="#1b2229"/>
                <circle cx="20" cy="25" r="2.5" fill="#1b2229"/>
            </svg>
            <?= $this->t('app.name') ?>
        </a>

        <button type="button" class="nav-toggle" data-module="nav-toggle" aria-expanded="false" aria-controls="site-menu">
            <?= $this->t('nav.menu') ?>
        </button>

        <div class="site-menu" id="site-menu" data-open="false">
            <?php if ($links !== []): ?>
                <nav class="main-nav" aria-label="<?= $this->t('nav.main_label') ?>">
                    <ul>
                        <?php foreach ($links as [$href, $labelKey]): ?>
                            <li>
                                <a href="<?= $this->url($href) ?>" <?= $this->isCurrentSection($href) ? 'aria-current="page"' : '' ?>>
                                    <?= $this->t($labelKey) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>

            <div class="site-tools">
                <?php if ($user !== null): ?>
                    <div class="user-menu">
                        <span class="user-menu__name"><?= $this->e($user->fullName()) ?></span>
                        <span class="badge"><?= $this->t($user->role->labelKey()) ?></span>
                        <form method="post" action="/logout">
                            <?= $this->csrfField() ?>
                            <button type="submit"><?= $this->t('nav.logout') ?></button>
                        </form>
                    </div>
                <?php endif; ?>

                <?= $this->partial('partials/lang-switch') ?>

                <button type="button" class="theme-toggle" data-module="theme-toggle" aria-pressed="false">
                    <svg class="theme-toggle__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" fill="currentColor"/>
                    </svg>
                    <?= $this->t('theme.dark') ?>
                </button>
            </div>
        </div>
    </div>
</header>
