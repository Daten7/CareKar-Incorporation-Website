<?php
/** @var list<array> $entries @var array<string,int> $totals @var string $from @var string $to @var int|null $staffId @var list<array> $staff */
$title = 'Timesheets';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
$csvQuery = http_build_query(array_filter(['from' => $from, 'to' => $to, 'staff' => $staffId, 'format' => 'csv'], static fn ($v) => $v !== null && $v !== ''));
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin</p><h1>Timesheets</h1></div>
            <a class="btn btn--ghost" href="/admin/timesheets?<?= e($csvQuery) ?>"><?= icon('download') ?> Export CSV</a>
        </div>

        <form class="filters card" method="get" action="/admin/timesheets">
            <div class="field"><label for="from">From</label><input id="from" name="from" type="date" value="<?= e($from) ?>"></div>
            <div class="field"><label for="to">To</label><input id="to" name="to" type="date" value="<?= e($to) ?>"></div>
            <div class="field">
                <label for="staff">Staff member</label>
                <select id="staff" name="staff">
                    <option value="">Everyone</option>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= e($s['id']) ?>" <?= $staffId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filters__actions"><button class="btn btn--primary" type="submit">Show</button></div>
        </form>

        <?php if ($totals !== []): ?>
            <div class="kpis kpis--small">
                <?php foreach ($totals as $name => $minutes): ?>
                    <div class="kpi"><span><?= e($name) ?></span><strong><?= e(fmt_minutes($minutes)) ?></strong></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($entries === []): ?>
            <div class="empty"><?= icon('clock') ?><p>No clock-ins between <?= e(fmt_date($from, 'j M')) ?> and <?= e(fmt_date($to, 'j M Y')) ?>.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Staff</th><th scope="col">Date</th><th scope="col">In</th><th scope="col">Out</th><th scope="col">Duration</th></tr></thead>
                    <tbody>
                    <?php foreach ($entries as $e): ?>
                        <tr>
                            <td><?= e($e['name']) ?></td>
                            <td><?= e(fmt_date($e['clock_in'], 'D j M')) ?></td>
                            <td><?= e(fmt_date($e['clock_in'], 'H:i')) ?></td>
                            <td><?= $e['clock_out'] ? e(fmt_date($e['clock_out'], 'H:i')) : '<span class="badge badge--in_progress">On shift</span>' ?></td>
                            <td><?= e(fmt_minutes((int) $e['minutes'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
