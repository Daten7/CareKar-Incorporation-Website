<?php
/** @var int $minPassword */
$title = 'Create an account';
$noindex = true;
?>
<section class="section auth">
    <div class="container auth__inner">
        <div class="auth__intro">
            <p class="eyebrow">Free customer account</p>
            <h1>Your car’s service history, in one place</h1>
            <ul class="checklist">
                <li><?= icon('check') ?> Save your cars for faster booking</li>
                <li><?= icon('check') ?> See what maintenance is due next</li>
                <li><?= icon('check') ?> Track and cancel bookings online</li>
                <li><?= icon('check') ?> Full history of work done on each car</li>
            </ul>
        </div>
        <form class="card form" method="post" action="/register" novalidate>
            <?= csrf_field() ?><?= honeypot() ?>
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" maxlength="120" required<?= invalid_attr('name') ?>>
                <?= field_error('name') ?>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" maxlength="190" required<?= invalid_attr('email') ?>>
                <?= field_error('email') ?>
            </div>
            <div class="field">
                <label for="phone">Phone / WhatsApp <span class="optional">(optional)</span></label>
                <input id="phone" name="phone" type="tel" value="<?= e(old('phone')) ?>" autocomplete="tel" maxlength="20"<?= invalid_attr('phone') ?>>
                <?= field_error('phone') ?>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="<?= e($minPassword) ?>" required aria-describedby="password-hint"<?= error_for('password') ? ' aria-invalid="true"' : '' ?>>
                    <button type="button" class="link-button" data-toggle-password="password" aria-controls="password">Show</button>
                </div>
                <p class="hint" id="password-hint">At least <?= e($minPassword) ?> characters. A short phrase is easy to remember and hard to guess.</p>
                <?= field_error('password') ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required<?= invalid_attr('password_confirmation') ?>>
                <?= field_error('password_confirmation') ?>
            </div>
            <div class="collection-notice">
                <p>We use your name, email and phone to run your account, your bookings and your car’s maintenance plan. Phone is optional.
                    You can download or delete your data from Settings at any time. See our <a href="/privacy">privacy notice</a> and <a href="/terms">terms</a>.</p>
                <label class="checkbox checkbox--consent">
                    <input type="checkbox" name="accept_terms" value="1" required <?= old('accept_terms') === '1' ? 'checked' : '' ?><?= invalid_attr('accept_terms') ?>>
                    <span>I have read the privacy notice and agree to the terms. I am 18 or older, or I have my parent’s or guardian’s permission.</span>
                </label>
                <?= field_error('accept_terms') ?>
            </div>
            <button class="btn btn--primary btn--block" type="submit">Create account</button>
            <p class="hint center">Already registered? <a href="/login">Sign in</a></p>
        </form>
    </div>
</section>
