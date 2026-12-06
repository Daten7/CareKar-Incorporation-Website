<?php
/** @var list<array> $staff @var int $me @var int $minPassword */
$title = 'Staff';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Admin</p><h1>Staff accounts</h1></div></div>

        <div class="admin-grid">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($staff as $s): ?>
                        <tr>
                            <td><?= e($s['name']) ?><?= (int) $s['id'] === $me ? ' <span class="muted">(you)</span>' : '' ?></td>
                            <td><?= e($s['email']) ?></td>
                            <td><?= e(ucfirst((string) $s['role'])) ?></td>
                            <td><?= (int) $s['is_active'] ? '<span class="badge badge--completed">Active</span>' : '<span class="badge badge--cancelled">Deactivated</span>' ?></td>
                            <td>
                                <?php if ((int) $s['id'] !== $me): ?>
                                    <form method="post" action="/admin/staff/<?= e($s['id']) ?>/toggle" data-confirm="<?= (int) $s['is_active'] ? 'Deactivate ' . e($s['name']) . '? They will no longer be able to sign in.' : 'Re-activate ' . e($s['name']) . '?' ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn--sm <?= (int) $s['is_active'] ? 'btn--ghost-danger' : 'btn--ghost' ?>" type="submit"><?= (int) $s['is_active'] ? 'Deactivate' : 'Re-activate' ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form class="card form" id="add-staff" method="post" action="/admin/staff" novalidate>
                <?= csrf_field() ?>
                <h2 class="h4">Add a staff member</h2>
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="<?= e(old('name')) ?>" maxlength="120" required<?= invalid_attr('name') ?>>
                    <?= field_error('name') ?>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" maxlength="190" required<?= invalid_attr('email') ?>>
                    <?= field_error('email') ?>
                </div>
                <div class="field">
                    <label for="phone">Phone <span class="optional">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="<?= e(old('phone')) ?>" maxlength="20"<?= invalid_attr('phone') ?>>
                    <?= field_error('phone') ?>
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="staff" <?= old('role') !== 'admin' ? 'selected' : '' ?>>Technician / staff</option>
                        <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>>Admin (full access)</option>
                    </select>
                </div>
                <div class="field">
                    <label for="password">Temporary password</label>
                    <input id="password" name="password" type="text" autocomplete="off" minlength="<?= e($minPassword) ?>" required<?= invalid_attr('password') ?>>
                    <p class="hint">At least <?= e($minPassword) ?> characters. Share it privately; they can change it under Settings.</p>
                    <?= field_error('password') ?>
                </div>
                <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Create account</button>
            </form>
        </div>
    </div>
</section>
