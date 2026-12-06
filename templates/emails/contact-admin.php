<?php /** @var array $data @var string $url */ ?>
New website message: <?= $data['subject'] ?>


From:  <?= $data['name'] ?> <<?= $data['email'] ?>><?= $data['phone'] ? ' · ' . $data['phone'] : '' ?>


<?= $data['message'] ?>


Inbox: <?= $url ?>
