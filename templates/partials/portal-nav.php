<?php
/** Sub-navigation for signed-in areas; also renders flash messages beneath it. */
$portal = true;
$role = current_user()['role'] ?? 'customer';
$links = match ($role) {
    'admin' => ['/admin' => ['grid', 'Overview'], '/admin/bookings' => ['calendar', 'Bookings'], '/admin/messages' => ['inbox', 'Messages'],
        '/admin/customers' => ['users', 'Customers'], '/admin/staff' => ['wrench', 'Staff'], '/admin/timesheets' => ['clock', 'Timesheets'],
        '/admin/calendar' => ['calendar-x', 'Calendar'], '/admin/privacy' => ['shield', 'Privacy'], '/staff' => ['clipboard', 'Job board']],
    'staff' => ['/staff' => ['clipboard', 'Job board'], '/account/settings' => ['settings', 'Settings']],
    default => ['/account' => ['car', 'My garage'], '/book' => ['calendar', 'Book a service'], '/account/settings' => ['settings', 'Settings']],
};
?>
<nav class="portal-nav" aria-label="Account">
    <div class="container portal-nav__inner">
        <?php foreach ($links as $href => [$ico, $label]): ?>
            <?php $isActive = $href === '/admin' || $href === '/account' || $href === '/staff' ? (app()->request->path === $href) : nav_active($href); ?>
            <a href="<?= e($href) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><?= icon($ico) ?> <?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</nav>
<?php require __DIR__ . '/flash.php'; ?>
