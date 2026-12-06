<?php
/** @var string $km @var array|null $plan */
$title = 'Car maintenance planner';
$description = 'Enter your mileage and see which car maintenance jobs are due: oil, brakes, tyres, filters, coolant, timing belt and more.';
$heading = 'Maintenance planner';
$eyebrow = 'Stay ahead of breakdowns';
$intro = 'Enter your current odometer reading to see what’s due now, what’s coming up, and what can wait.';
require __DIR__ . '/../partials/page-head.php';
$statusText = ['due' => 'Due now', 'soon' => 'Due soon', 'ok' => 'Not yet due'];
?>
<section class="section">
    <div class="container narrow">
        <form class="card planner-form" method="get" action="/maintenance">
            <label for="km">Current mileage (km)</label>
            <div class="input-group">
                <input id="km" name="km" type="number" inputmode="numeric" min="0" max="2000000" step="1" value="<?= e($km) ?>" placeholder="e.g. 48500" required>
                <button class="btn btn--primary" type="submit"><?= icon('gauge') ?> Show my plan</button>
            </div>
            <p class="hint">Intervals are typical for a petrol car in hot, dusty conditions. Your owner’s manual always takes priority.</p>
        </form>

        <?php if ($plan !== null): ?>
            <h2 class="planner-title">Your plan at <?= e(km($km)) ?></h2>
            <ul class="plan">
                <?php foreach ($plan as $row): ?>
                    <li class="plan__item plan__item--<?= e($row['status']) ?>">
                        <div>
                            <strong><?= e($row['item']) ?></strong>
                            <span class="muted">Every <?= e(number_format($row['interval_km'])) ?> km or <?= e($row['interval_months']) ?> months</span>
                        </div>
                        <div class="plan__right">
                            <span class="plan__status"><?= e($statusText[$row['status']]) ?></span>
                            <span class="muted"><?= $row['km_left'] === 0 ? 'Interval reached at ' . e(km($row['next_km'])) : 'Next at ' . e(km($row['next_km'])) . ' (' . e(number_format($row['km_left'])) . ' km to go)' ?></span>
                            <?php if ($row['status'] !== 'ok'): ?>
                                <a class="btn btn--sm btn--primary" href="/book?service=<?= e($row['service']) ?>">Book</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="callout">
                <?= icon('car') ?>
                <p><strong>Save your car and we’ll keep track for you.</strong> Your service history updates automatically after every visit.
                    <a href="/register">Create a free account</a></p>
            </div>
        <?php else: ?>
            <h2 class="planner-title">Recommended intervals</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Item</th><th scope="col">Every (km)</th><th scope="col">Or every</th></tr></thead>
                    <tbody>
                    <?php foreach ($site['maintenance'] as $m): ?>
                        <tr><td><?= e($m['item']) ?></td><td><?= e(number_format($m['km'])) ?></td><td><?= e($m['months']) ?> months</td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
