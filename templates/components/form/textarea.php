<?php
/**
 * Pole tekstowe wielowierszowe z etykietą i komunikatem błędu.
 *
 * @var \App\View\View $this
 * @var string $name
 * @var string $labelKey
 * @var string|null $value
 * @var string|null $error
 * @var bool|null $required
 * @var int|null $maxLength
 * @var int|null $rows
 * @var bool|null $hidden ukryte do czasu, aż JS uzna je za potrzebne (np. opis przy „NIE OK”)
 * @var array<string, string>|null $wrapperAttributes atrybuty kontenera, np. data-comment-for
 */

$value ??= '';
$error ??= null;
$required ??= false;
$maxLength ??= null;
$rows ??= 3;
$hidden ??= false;
$wrapperAttributes ??= [];

$id = 'field-' . $name;
?>
<div class="form-field<?= $error !== null ? ' form-field--invalid' : '' ?>"
     <?php foreach ($wrapperAttributes as $attribute => $attributeValue): ?><?= $this->e($attribute) ?>="<?= $this->e($attributeValue) ?>" <?php endforeach; ?>
     <?= $hidden ? 'hidden' : '' ?>>
    <label for="<?= $this->e($id) ?>">
        <?= $this->t($labelKey) ?>
        <?php if ($required): ?><span class="form-field__required" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <textarea
        id="<?= $this->e($id) ?>"
        name="<?= $this->e($name) ?>"
        rows="<?= $this->e($rows) ?>"
        <?php if ($maxLength !== null): ?>maxlength="<?= $this->e($maxLength) ?>"<?php endif; ?>
        <?php if ($required): ?>required<?php endif; ?>
        <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="<?= $this->e($id) ?>-error"<?php endif; ?>
    ><?= $this->e($value) ?></textarea>
    <?php if ($error !== null): ?>
        <p class="form-field__error" id="<?= $this->e($id) ?>-error"><?= $this->e($error) ?></p>
    <?php endif; ?>
</div>
