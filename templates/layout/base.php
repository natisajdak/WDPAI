<?php
/**
 * @var \App\View\View $this
 * @var string $content
 * @var string|null $titleKey klucz tłumaczenia tytułu strony
 */
?>
<!doctype html>
<html lang="<?= $this->e($this->locale()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="<?= $this->csrfToken() ?>">
    <title><?= isset($titleKey) ? $this->t($titleKey) . ' · ' : '' ?><?= $this->t('app.name') ?></title>
    <?php /* Motyw ustawiamy przed wczytaniem CSS, żeby strona nie mignęła jasnym tłem (FOUC). Kolejność: zapisany wybór, potem ustawienie systemu. */ ?>
    <script nonce="<?= $this->cspNonce() ?>">
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('theme'); } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.classList.add('js');
        })();
    </script>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= $this->asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= $this->asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= $this->asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= $this->asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= $this->asset('css/pages.css') ?>">
</head>
<body>
    <a class="skip-link" href="#main"><?= $this->t('nav.skip_to_content') ?></a>

    <?= $this->partial('partials/header') ?>

    <main id="main" class="container" tabindex="-1">
        <?= $this->partial('partials/flash') ?>
        <?= $content ?>
    </main>

    <?= $this->partial('partials/footer') ?>

    <script type="application/json" id="i18n-data"><?= $this->jsTranslations() ?></script>
    <script type="module" src="<?= $this->asset('js/main.js') ?>"></script>
</body>
</html>
