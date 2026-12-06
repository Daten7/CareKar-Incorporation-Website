<?php
/** @var list<array> $customers @var string $q */
$title = 'Customers';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Admin</p><h1>Customer accounts</h1></div>
            <form class="search-inline" method="get" action="/admin/customers" role="search">
                <label class="visually-hidden" for="q">Search customers</label>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name, email or phone">
                <button class="btn btn--primary" type="submit">Search</button>
            </form>
        </div>
        <?php if ($customers === []): ?>
            <div class="empty"><?= icon('users') ?><p>No customers found.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Cars</th><th scope="col">Bookings</th><th scope="col">Joined</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td><a href="/admin/bookings?q=<?= e(rawurlencode((string) $c['email'])) ?>"><?= e($c['name']) ?></a></td>
                            <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></td>
                            <td><?= e($c['phone'] ?? '') ?></td>
                            <td><?= e($c['vehicle_count']) ?></td>
                            <td><?= e($c['booking_count']) ?></td>
                            <td><?= e(fmt_date($c['created_at'], 'j M Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
