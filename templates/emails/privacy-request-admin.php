<?php /** @var array $request @var string $typeLabel @var string $url */ ?>
A privacy request has arrived through the website.

Type:      <?= $typeLabel ?>

From:      <?= $request['name'] ?> <<?= $request['email'] ?>>
Received:  <?= fmt_datetime((string) $request['received_at']) ?>

Reply by:  <?= fmt_date((string) $request['due_at']) ?> (legal deadline)

Details:
<?= $request['details'] ?? '(none)' ?>


Before acting, check that the request really comes from the person (for example a reply from
the same email address, or ID at the workshop). Then handle it and record the outcome:
<?= $url ?>

