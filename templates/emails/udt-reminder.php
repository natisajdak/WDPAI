<?php
/**
 * @var \App\View\View $this
 * @var string $name
 * @var list<array{expiry: \App\Domain\ReadModel\UdtExpiry, threshold: int, daysLeft: int}> $items
 * @var string $link
 */
?>
<h1><?= $this->t('mail.udt_reminder.heading', ['name' => $name]) ?></h1>
<p><?= $this->t('mail.udt_reminder.intro') ?></p>
<table cellpadding="6" border="1" style="border-collapse: collapse">
    <thead>
        <tr>
            <th scope="col"><?= $this->t('forklift.code') ?></th>
            <th scope="col"><?= $this->t('forklift.model') ?></th>
            <th scope="col"><?= $this->t('forklift.udt_valid_until') ?></th>
            <th scope="col"><?= $this->t('mail.udt_reminder.days_left') ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $this->e($item['expiry']->forkliftCode) ?></td>
                <td><?= $this->e($item['expiry']->forkliftModel) ?></td>
                <td><?= $this->date($item['expiry']->validUntil) ?></td>
                <td><?= $this->e($item['daysLeft']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<p><?= $this->t('mail.udt_reminder.action') ?></p>
<p><a class="button" href="<?= $this->e($link) ?>"><?= $this->t('mail.udt_reminder.open') ?></a></p>
