<?php
/** @var list<array> $entries @var list<string> $actions @var string $action */
$title = 'Audit log';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin · Privacy</p><h1>Audit log</h1></div>
            <form class="search-inline" method="get" action="/admin/audit">
                <label class="visually-hidden" for="action">Action</label>
                <select id="action" name="action">
                    <option value="">All actions</option>
                    <?php foreach ($actions as $a): ?><option <?= $a === $action ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn--primary" type="submit">Filter</button>
            </form>
        </div>
        <p class="lead-sm">Sign-ins, exports, deletions and other changes involving personal data, newest first. IP addresses are shortened. Entries are kept for <?= e($site['retention']['audit_log_months']) ?> months.</p>
        <?php if ($entries === []): ?>
            <div class="empty"><?= icon('shield') ?><p>Nothing recorded yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">About</th><th scope="col">Details</th><th scope="col">IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($entries as $a): ?>
                        <tr>
                            <td class="nowrap"><?= e(fmt_datetime($a['created_at'])) ?></td>
                            <td><?= e($a['user_name'] ?? ($a['user_id'] ? 'User #' . $a['user_id'] : 'System / visitor')) ?></td>
                            <td class="nowrap"><?= e($a['action']) ?></td>
                            <td><?= e($a['subject'] ?? '') ?></td>
                            <td class="mono"><?= e($a['details'] ?? '') ?></td>
                            <td class="mono"><?= e($a['ip'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
