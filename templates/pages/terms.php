<?php
/*
 * Booking terms and supplier information. The Electronic Transactions Act, 2008 (Act 772)
 * expects an online supplier to identify itself (name, legal status, address, contact details,
 * registration number) and make its terms available. Have these terms reviewed by a lawyer
 * before launch (see docs/COMPLIANCE.md).
 */
$title = 'Terms of service';
$description = 'Booking terms, cancellations, quotes, warranty and company information for CareKar Auto Service, Accra.';
$heading = 'Terms of service';
$eyebrow = 'The small print, in plain language';
$intro = 'How bookings, quotes, cancellations and warranties work at our workshop.';
require __DIR__ . '/../partials/page-head.php';
$biz = $site['business'];
$legal = $site['legal'];
$addr = $biz['address'];
?>
<section class="section">
    <div class="container narrow prose">
        <p class="hint">Last updated <?= e(fmt_date($legal['terms_updated'], 'j F Y')) ?></p>

        <h2 id="company">Who we are</h2>
        <ul>
            <li><strong><?= e($legal['entity']) ?></strong>, <?= e($legal['legal_status']) ?>, trading as <?= e($biz['name']) ?></li>
            <?php if ($legal['registration_number'] !== ''): ?><li>Registration number: <?= e($legal['registration_number']) ?></li><?php endif; ?>
            <?php if ($legal['tin'] !== ''): ?><li>Taxpayer Identification Number (TIN): <?= e($legal['tin']) ?></li><?php endif; ?>
            <li>Address: <?= e($addr['street']) ?>, <?= e($addr['city']) ?>, <?= e($addr['region']) ?>, <?= e($addr['country']) ?></li>
            <li>Phone / WhatsApp: <?= e($biz['phone']) ?> · Email: <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a></li>
            <li>Opening hours: <?= e(hours_summary($site['hours'], ', ')) ?>. Closed on Sundays and public holidays.</li>
        </ul>

        <h2 id="bookings">Booking a service</h2>
        <ul>
            <li>An online booking is a request for a time slot. It is confirmed when we confirm it by email or phone, usually within two working hours.</li>
            <li>We may need to move a booking, for example when the Government declares a public holiday. We will contact you to agree a new time.</li>
            <li>No payment is taken online. You pay when you collect your car, by Mobile Money, card or cash.</li>
        </ul>

        <h2 id="quotes">Inspections, quotes and extra work</h2>
        <ul>
            <li>When you drop your car off we inspect it and give you a written quote for the work.</li>
            <li>We never carry out work beyond your booking without your approval of the quote. If we find something else, we call or message you first.</li>
            <li>Service times on the website are typical times. We confirm a ready time when you drop off.</li>
        </ul>

        <h2 id="cancellations">Changes and cancellations</h2>
        <ul>
            <li>With an account, you can cancel a booking online until the day before it. Otherwise call or WhatsApp us, quoting your booking reference.</li>
            <li>There is no charge for cancelling a booking before the work starts.</li>
        </ul>

        <h2 id="warranty">Parts, warranty and your car</h2>
        <ul>
            <li>We fit genuine or OEM-equivalent parts and tell you which before we start. Parts and labour carry a 12-month warranty, unless the quote says otherwise.</li>
            <li>Please remove valuables from your car before you leave it with us.</li>
            <li>Please collect your car promptly once we tell you it is ready.</li>
        </ul>

        <h2 id="website">Using this website</h2>
        <ul>
            <li>Keep your account password private. Tell us straight away if you think someone else has used your account.</li>
            <li>Don’t misuse the website, for example by trying to access other people’s data or overload it. We report attacks to the Cyber Security Authority.</li>
            <li>Our <a href="/privacy">privacy notice</a> explains how we use your personal data.</li>
        </ul>

        <h2 id="complaints">Complaints and governing law</h2>
        <p>If something isn’t right, please tell us first, in person, by phone or at <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a>, and we will do our best to put it right.
            These terms are governed by the laws of the Republic of Ghana, and the courts of Ghana deal with any dispute. Nothing in these terms affects your rights as a consumer under Ghanaian law.</p>
    </div>
</section>
