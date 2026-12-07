<?php
/** @var list<array{date: string, name: string, source: string, closed: bool, id: ?int, bookings: int, weekday_open: bool}> $items */
$title = 'Calendar';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin</p><h1>Holidays &amp; closures</h1></div>
        </div>
        <p class="lead-sm">Opening hours: <?= e(hours_summary($site['hours'])) ?>. Customers can’t book on the days below.
            Statutory public holidays are added automatically every year; add Eid dates, holidays the Government declares or moves, and your own closures here.</p>

        <div class="admin-grid">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Reason</th><th scope="col">Type</th><th scope="col">Bookings</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="nowrap"><?= e(fmt_date($item['date'], 'D j M Y')) ?></td>
                            <td><?= e($item['name']) ?><?= !$item['weekday_open'] && $item['closed'] ? ' <span class="muted">(already a closing day)</span>' : '' ?></td>
                            <td>
                                <?php if ($item['source'] === 'statutory'): ?><span class="badge badge--statutory">Public holiday</span>
                                <?php elseif ($item['closed']): ?><span class="badge badge--override">Closed</span>
                                <?php else: ?><span class="badge badge--completed">Open</span><?php endif; ?>
                            </td>
                            <td><?php if ($item['bookings'] > 0): ?><a class="badge badge--overdue" href="/admin/bookings?from=<?= e($item['date']) ?>&amp;to=<?= e($item['date']) ?>"><?= e($item['bookings']) ?> to move</a><?php else: ?>–<?php endif; ?></td>
                            <td>
                                <?php if ($item['id'] !== null): ?>
                                    <form method="post" action="/admin/calendar/<?= e($item['id']) ?>/delete" data-confirm="Remove this entry?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn--sm btn--ghost" type="submit">Remove</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <aside>
                <form class="card form" id="add" method="post" action="/admin/calendar" novalidate>
                    <?= csrf_field() ?>
                    <h2 class="h4">Add a day</h2>
                    <div class="field">
                        <label for="day">Date</label>
                        <input id="day" name="day" type="date" min="<?= e(now()->format('Y-m-d')) ?>" value="<?= e(old('day')) ?>" required<?= invalid_attr('day') ?>>
                        <?= field_error('day') ?>
                    </div>
                    <div class="field">
                        <label for="kind">The workshop is…</label>
                        <select id="kind" name="kind"<?= invalid_attr('kind') ?>>
                            <option value="closed" <?= old('kind') !== 'open' ? 'selected' : '' ?>>Closed (holiday or closure)</option>
                            <option value="open" <?= old('kind') === 'open' ? 'selected' : '' ?>>Open (holiday moved to another day)</option>
                        </select>
                        <?= field_error('kind') ?>
                    </div>
                    <div class="field">
                        <label for="reason">Reason</label>
                        <input id="reason" name="reason" value="<?= e(old('reason')) ?>" maxlength="160" placeholder="e.g. Eid al-Fitr" required<?= invalid_attr('reason') ?>>
                        <?= field_error('reason') ?>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Save</button>
                </form>
                <div class="card">
                    <h2 class="h4">Good to know</h2>
                    <ul class="stack-sm">
                        <li>Eid al-Fitr and Eid al-Adha follow the moon: confirm the dates when the Government announces them.</li>
                        <li>A holiday on a Saturday or Sunday is also observed on the following Monday.</li>
                        <li>When the Government moves a midweek holiday to a Friday or Monday, add the new day as <em>Closed</em> and the original day as <em>Open</em>.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>
