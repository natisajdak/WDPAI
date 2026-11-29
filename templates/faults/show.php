<?php
/**
 * @var \App\View\View $this
 * @var \App\Domain\ReadModel\FaultView $fault
 * @var bool $canHandle
 */
?>
<article class="fault-details" aria-labelledby="fault-title">
    <p><a href="/faults"><?= $this->t('fault.back_to_list') ?></a></p>

    <h1 id="fault-title"><?= $this->e($fault->title) ?></h1>
    <?= $this->partial('partials/fault-badges', ['fault' => $fault]) ?>

    <dl class="details-list">
        <div>
            <dt><?= $this->t('forklift.code') ?></dt>
            <dd><a href="<?= $this->url('/forklifts/' . $fault->forkliftId) ?>"><?= $this->e($fault->forkliftCode) ?></a></dd>
        </div>
        <div><dt><?= $this->t('fault.reporter') ?></dt><dd><?= $this->e($fault->reporterName ?? '–') ?></dd></div>
        <div><dt><?= $this->t('fault.created_at') ?></dt><dd><?= $this->dateTime($fault->createdAt) ?></dd></div>
        <?php if ($fault->inspectionReservationId !== null): ?>
            <div>
                <dt><?= $this->t('fault.source') ?></dt>
                <dd><a href="<?= $this->url('/reservations/' . $fault->inspectionReservationId . '/inspection') ?>"><?= $this->t('fault.source_inspection') ?></a></dd>
            </div>
        <?php endif; ?>
    </dl>

    <section aria-labelledby="fault-description-title">
        <h2 id="fault-description-title"><?= $this->t('fault.description') ?></h2>
        <p class="fault-details__description"><?= nl2br($this->e($fault->description)) ?></p>
    </section>

    <?php if ($fault->photos !== []): ?>
        <section aria-labelledby="fault-photos-title">
            <h2 id="fault-photos-title"><?= $this->t('fault.photos') ?></h2>
            <ul class="photo-gallery">
                <?php foreach ($fault->photos as $index => $photo): ?>
                    <li>
                        <a href="<?= $this->url('/fault-photos/' . $photo->id) ?>">
                            <img src="<?= $this->url('/fault-photos/' . $photo->id) ?>" loading="lazy" width="240"
                                 alt="<?= $this->t('fault.photo_alt', ['number' => $index + 1, 'title' => $fault->title]) ?>">
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section aria-labelledby="fault-resolution-title" data-fault-resolution <?= $fault->status->isClosed() ? '' : 'hidden' ?>>
        <h2 id="fault-resolution-title"><?= $this->t('fault.resolution') ?></h2>
        <dl class="details-list">
            <div><dt><?= $this->t('fault.resolved_by') ?></dt><dd data-fault-resolver><?= $this->e($fault->resolverName ?? '–') ?></dd></div>
            <div><dt><?= $this->t('fault.resolved_at') ?></dt><dd data-fault-resolved-at><?= $this->dateTime($fault->resolvedAt) ?></dd></div>
            <div><dt><?= $this->t('fault.resolution_note') ?></dt><dd data-fault-note><?= $this->e($fault->resolutionNote ?? '–') ?></dd></div>
        </dl>
    </section>

    <?php if ($canHandle): ?>
        <?= $this->partial('faults/status-form', ['fault' => $fault]) ?>
    <?php endif; ?>
</article>
