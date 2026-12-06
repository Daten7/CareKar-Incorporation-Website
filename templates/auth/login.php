<?php
$title = 'Sign in';
$noindex = true;
?>
<section class="section auth">
    <div class="container auth__inner">
        <div class="auth__intro">
            <p class="eyebrow">Welcome back</p>
            <h1>Sign in</h1>
            <p class="lead">Customers: see your bookings, saved cars and service history.<br>Staff: clock in and open the job board.</p>
            <img src="/assets/img/check-in.webp" alt="" width="612" height="408" loading="lazy">
        </div>
        <form class="card form" method="post" action="/login" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus<?= invalid_attr('email') ?>>
                <?= field_error('email') ?>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="link-button" data-toggle-password="password" aria-controls="password">Show</button>
                </div>
            </div>
            <button class="btn btn--primary btn--block" type="submit"><?= icon('log-in') ?> Sign in</button>
            <p class="hint center">New customer? <a href="/register">Create a free account</a></p>
            <p class="hint center">Forgot your password? Call the workshop and we’ll reset it for you.</p>
        </form>
    </div>
</section>
