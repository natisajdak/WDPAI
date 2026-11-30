<?php
/**
 * @var \App\View\View $this
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var list<\App\Domain\Enum\Role> $roles
 * @var list<string> $locales
 */

$roleOptions = [];
foreach ($roles as $role) {
    $roleOptions[$role->value] = $this->translate($role->labelKey());
}

$localeOptions = [];
foreach ($locales as $locale) {
    $localeOptions[$locale] = $this->translate('lang.' . $locale);
}
?>
<section aria-labelledby="user-create-title">
    <p><a href="/admin/users"><?= $this->t('admin.users.back') ?></a></p>

    <h1 id="user-create-title"><?= $this->t('admin.users.create_title') ?></h1>
    <p><?= $this->t('admin.users.create_intro') ?></p>

    <?php if ($errors !== []): ?>
        <div class="alert alert--error" role="alert"><?= $this->t('error.validation') ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/users" novalidate>
        <?= $this->csrfField() ?>

        <?= $this->partial('components/form/field', [
            'name' => 'first_name',
            'labelKey' => 'admin.users.first_name',
            'value' => (string) ($old['first_name'] ?? ''),
            'error' => $errors['first_name'] ?? null,
            'required' => true,
            'autocomplete' => 'off',
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'last_name',
            'labelKey' => 'admin.users.last_name',
            'value' => (string) ($old['last_name'] ?? ''),
            'error' => $errors['last_name'] ?? null,
            'required' => true,
            'autocomplete' => 'off',
        ]) ?>

        <?= $this->partial('components/form/field', [
            'name' => 'email',
            'type' => 'email',
            'labelKey' => 'auth.field.email',
            'value' => (string) ($old['email'] ?? ''),
            'error' => $errors['email'] ?? null,
            'required' => true,
            'autocomplete' => 'off',
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'role',
            'labelKey' => 'admin.users.col.role',
            'options' => $roleOptions,
            'selected' => $old['role'] ?? null,
            'error' => $errors['role'] ?? null,
        ]) ?>

        <?= $this->partial('components/form/select', [
            'name' => 'locale',
            'labelKey' => 'admin.users.col.locale',
            'options' => $localeOptions,
            'selected' => $old['locale'] ?? null,
            'error' => $errors['locale'] ?? null,
        ]) ?>

        <button type="submit" class="button button--primary"><?= $this->t('admin.users.create_submit') ?></button>
    </form>
</section>
