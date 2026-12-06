<?php
/** @var array|null $vehicle */
$editing = $vehicle !== null;
$title = $editing ? 'Edit car' : 'Add a car';
$noindex = true;
$v = static fn (string $key): string => old($key, $vehicle[$key] ?? '');
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container narrow">
        <p class="eyebrow">My garage</p>
        <h1><?= e($title) ?></h1>
        <form class="card form" method="post" action="<?= $editing ? '/account/vehicles/' . e($vehicle['id']) : '/account/vehicles' ?>" novalidate>
            <?= csrf_field() ?>
            <div class="field-row">
                <div class="field">
                    <label for="make">Make</label>
                    <input id="make" name="make" value="<?= e($v('make')) ?>" placeholder="e.g. Toyota" maxlength="60" required<?= invalid_attr('make') ?>>
                    <?= field_error('make') ?>
                </div>
                <div class="field">
                    <label for="model">Model</label>
                    <input id="model" name="model" value="<?= e($v('model')) ?>" placeholder="e.g. RAV4" maxlength="60" required<?= invalid_attr('model') ?>>
                    <?= field_error('model') ?>
                </div>
            </div>
            <div class="field-row field-row--3">
                <div class="field">
                    <label for="year">Year <span class="optional">(optional)</span></label>
                    <input id="year" name="year" type="number" inputmode="numeric" min="1960" max="<?= e((int) now()->format('Y') + 1) ?>" value="<?= e($v('year')) ?>"<?= invalid_attr('year') ?>>
                    <?= field_error('year') ?>
                </div>
                <div class="field">
                    <label for="plate">Number plate</label>
                    <input id="plate" name="plate" class="uppercase" value="<?= e($v('plate')) ?>" placeholder="GR 1234-22" maxlength="15" required<?= invalid_attr('plate') ?>>
                    <?= field_error('plate') ?>
                </div>
                <div class="field">
                    <label for="mileage">Mileage (km)</label>
                    <input id="mileage" name="mileage" type="number" inputmode="numeric" min="0" max="2000000" value="<?= e($v('mileage')) ?>"<?= invalid_attr('mileage') ?>>
                    <?= field_error('mileage') ?>
                </div>
            </div>
            <div class="field">
                <label for="last_service_date">Last service date <span class="optional">(optional)</span></label>
                <input id="last_service_date" name="last_service_date" type="date" max="<?= e(now()->format('Y-m-d')) ?>" value="<?= e($v('last_service_date')) ?>"<?= invalid_attr('last_service_date') ?>>
                <?= field_error('last_service_date') ?>
            </div>
            <div class="field">
                <label for="notes">Notes <span class="optional">(optional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="e.g. Runs on diesel, aftermarket alarm fitted"<?= invalid_attr('notes') ?>><?= e($v('notes')) ?></textarea>
                <?= field_error('notes') ?>
            </div>
            <div class="button-row">
                <button class="btn btn--primary" type="submit"><?= $editing ? 'Save changes' : 'Add car' ?></button>
                <a class="btn btn--ghost" href="/account#vehicles">Cancel</a>
            </div>
        </form>
    </div>
</section>
