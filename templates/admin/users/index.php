<?php
/**
 * @var \App\View\View $this
 * @var list<\App\Domain\Entity\User> $users
 */

$currentUserId = $this->currentUser()?->id;
?>
<section aria-labelledby="users-title">
    <h1 id="users-title"><?= $this->t('admin.users.title') ?></h1>

    <p><a class="button button--primary" href="/admin/users/new"><?= $this->t('admin.users.create_action') ?></a></p>

    <div class="table-wrap" tabindex="0">
    <table class="data-table">
        <caption><?= $this->t('admin.users.caption', ['count' => count($users)]) ?></caption>
        <thead>
            <tr>
                <th scope="col"><?= $this->t('admin.users.col.name') ?></th>
                <th scope="col"><?= $this->t('admin.users.col.email') ?></th>
                <th scope="col"><?= $this->t('admin.users.col.role') ?></th>
                <th scope="col"><?= $this->t('admin.users.col.locale') ?></th>
                <th scope="col"><?= $this->t('admin.users.col.status') ?></th>
                <th scope="col"><?= $this->t('admin.users.col.last_login') ?></th>
                <th scope="col"><?= $this->t('reservations.col.actions') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <th scope="row"><?= $this->e($user->fullName()) ?></th>
                    <td><?= $this->e($user->email) ?></td>
                    <td><?= $this->t($user->role->labelKey()) ?></td>
                    <td><?= $this->t('lang.' . $user->locale) ?></td>
                    <td>
                        <?= $this->t($user->isActive ? 'admin.users.active' : 'admin.users.inactive') ?>
                        <?php if ($user->isActive && $user->passwordHash === null): ?>
                            <span class="badge badge--info"><?= $this->t('admin.users.awaiting_password') ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= $this->dateTime($user->lastLoginAt) ?></td>
                    <td>
                        <?php if ($user->id !== $currentUserId): ?>
                            <form method="post" action="<?= $this->url('/admin/users/' . $user->id . '/toggle-active') ?>">
                                <?= $this->csrfField() ?>
                                <button type="submit" class="button button--ghost"
                                        aria-label="<?= $this->t($user->isActive ? 'admin.users.deactivate_label' : 'admin.users.activate_label', ['name' => $user->fullName()]) ?>">
                                    <?= $this->t($user->isActive ? 'admin.users.deactivate' : 'admin.users.activate') ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <?= $this->t('admin.users.you') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
