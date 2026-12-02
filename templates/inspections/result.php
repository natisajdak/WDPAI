<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\InspectionResult $result
 */
?>
<div class="alert alert--<?= $result->passed() ? 'success' : 'warning' ?>" role="status">
    <?= $this->t($result->passed() ? 'inspection.result.passed' : 'inspection.result.failed', ['date' => $this->dateTime($result->performedAt)]) ?>
</div>

<div class="table-wrap" tabindex="0">
<table class="data-table">
    <caption><?= $this->t('inspection.result.caption') ?></caption>
    <thead>
        <tr>
            <th scope="col"><?= $this->t('inspection.result.item') ?></th>
            <th scope="col"><?= $this->t('inspection.result.answer') ?></th>
            <th scope="col"><?= $this->t('inspection.comment') ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($result->answers as $answer): ?>
            <tr>
                <th scope="row">
                    <?= $this->t($answer['labelKey']) ?>
                    <?php if ($answer['isCritical']): ?>
                        <span class="badge badge--danger"><?= $this->t('inspection.critical') ?></span>
                    <?php endif; ?>
                </th>
                <td>
                    <span class="badge badge--<?= $answer['isOk'] ? 'success' : 'danger' ?>">
                        <?= $this->t($answer['isOk'] ? 'inspection.answer_ok' : 'inspection.answer_nok') ?>
                    </span>
                </td>
                <td><?= $this->e($answer['comment'] ?? '–') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($result->notes !== null): ?>
    <h2><?= $this->t('inspection.notes') ?></h2>
    <p><?= $this->e($result->notes) ?></p>
<?php endif; ?>
