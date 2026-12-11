<?php
/** @var int $status */
/** @var string $message */
?>
<section class="panel narrow error-page">
    <p class="eyebrow">Error <?= (int) $status ?></p>
    <h1><?= $status === 404 ? 'Not found' : 'Oops' ?></h1>
    <p><?= e($message) ?></p>
    <a class="button" href="/">Back to the start</a>
</section>
