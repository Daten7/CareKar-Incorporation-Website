<?php
$title = 'Privacy notice';
$heading = 'Privacy notice';
$eyebrow = 'Your data';
$intro = 'What we collect, why, and how to ask us to change or delete it.';
require __DIR__ . '/../partials/page-head.php';
$biz = $site['business'];
?>
<section class="section">
    <div class="container narrow prose">
        <p><strong>Template notice:</strong> have this page reviewed for compliance with Ghana’s Data Protection Act, 2012 (Act 843) before launch.</p>
        <h2>What we collect</h2>
        <ul>
            <li><strong>Bookings:</strong> your name, email, phone number, vehicle details and notes, so we can carry out and follow up on the work.</li>
            <li><strong>Accounts:</strong> your name, email, phone and a securely hashed password. We never store your password in readable form.</li>
            <li><strong>Messages:</strong> anything you send via the contact form.</li>
            <li><strong>Newsletter:</strong> your email address, only if you subscribe.</li>
        </ul>
        <h2>How we use it</h2>
        <p>Only to provide our services: confirming bookings, updating you on your car, answering questions and (if you opted in) sending car-care tips. We do not sell your data or share it with advertisers.</p>
        <h2>Cookies</h2>
        <p>We use a single, strictly necessary session cookie to keep you signed in and protect forms from abuse. We do not use advertising or tracking cookies.</p>
        <h2>How long we keep it</h2>
        <p>Service records are kept for up to 6 years so we can honour warranties and show your car’s history. You can ask us to delete your account at any time.</p>
        <h2>Your rights</h2>
        <p>You can ask to see, correct or delete your personal data. Email <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a> or call <?= e($biz['phone']) ?>.</p>
    </div>
</section>
