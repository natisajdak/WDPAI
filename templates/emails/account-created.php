<?php
/**
 * @var \App\View\View $this
 * @var string $name
 * @var string $link
 * @var int $hours
 */
?>
<h1><?= $this->t('mail.account_created.heading', ['name' => $name]) ?></h1>
<p><?= $this->t('mail.account_created.intro') ?></p>
<p><a class="button" href="<?= $this->e($link) ?>"><?= $this->t('mail.account_created.button') ?></a></p>
<p class="muted"><?= $this->t('mail.account_created.expiry', ['hours' => $hours]) ?></p>
