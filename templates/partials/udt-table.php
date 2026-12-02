<?php
/**
 * Historia badań UDT wózka (strona wózka i panel kierownika).
 *
 * @var \App\View\View $this
 * @var list<\App\Domain\Entity\TechnicalInspection> $inspections
 */
?>
<?php if ($inspections === []): ?>
    <p class="empty-state"><?= $this->t('forklift.udt_none') ?></p>
<?php else: ?>
    <div class="table-wrap" tabindex="0">
    <table class="data-table">
        <caption class="visually-hidden"><?= $this->t('forklift.udt_history') ?></caption>
        <thead>
            <tr>
                <th scope="col"><?= $this->t('forklift.udt.protocol') ?></th>
                <th scope="col"><?= $this->t('forklift.udt.date') ?></th>
                <th scope="col"><?= $this->t('forklift.udt.valid_until') ?></th>
                <th scope="col"><?= $this->t('forklift.udt.notes') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inspections as $inspection): ?>
                <tr>
                    <th scope="row"><?= $this->e($inspection->protocolNumber) ?></th>
                    <td><?= $this->date($inspection->inspectionDate) ?></td>
                    <td><?= $this->date($inspection->validUntil) ?></td>
                    <td><?= $this->e($inspection->notes ?? '–') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
