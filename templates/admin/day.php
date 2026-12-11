<?php
/** @var \App\Core\View $view */
/** @var array<string, mixed> $day */
/** @var array<int, array<string, mixed>> $objectives */
/** @var int $imageCount */
/** @var string|null $freeImageUrl */
$dayNumber = (int) $day['day_number'];
?>
<?= $view->render('admin/nav') ?>

<section class="page-header with-actions">
    <div>
        <p class="eyebrow"><a href="/admin/meetings/<?= (int) $day['meeting_id'] ?>"><?= e($day['meeting_name']) ?></a></p>
        <h1>Day <?= $dayNumber ?> objectives</h1>
        <p class="<?= $imageCount === 24 ? 'muted' : 'warning-text' ?>">
            <?php if ($imageCount < 24): ?>
                <?= $imageCount ?>/24 images – players can get cards once all 24 have an image
            <?php elseif ($day['cards_closed']): ?>
                24/24 images – card creation closed (existing cards can still be marked)
            <?php else: ?>
                24/24 images – players can get cards
            <?php endif; ?>
        </p>
    </div>
    <div class="button-row">
        <?php if ($imageCount === 24): ?>
            <?= $view->render('admin/cards_closed_button', ['day' => $day, 'return' => 'day']) ?>
        <?php endif; ?>
        <?php if ($dayNumber > 1): ?>
            <form method="post" action="/admin/days/<?= (int) $day['id'] ?>/copy-previous">
                <?= csrf_field() ?>
                <button type="submit" class="button button-small"
                        data-confirm="Replace all 24 names and images and the free space of Day <?= $dayNumber ?> with the ones from Day <?= $dayNumber - 1 ?>?">
                    Copy all from Day <?= $dayNumber - 1 ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<p class="muted small">Square PNG images, all the same size (256×256 recommended), at most 2 MB each.
    A replaced image shows up on every card at once.</p>

<section class="panel free-space-panel" id="free-space">
    <div class="objective-preview free-preview">
        <?php if ($freeImageUrl !== null): ?>
            <img src="<?= e($freeImageUrl) ?>" alt="Free space image" loading="lazy">
        <?php else: ?>
            <span class="cell-free free-default">FREE</span>
        <?php endif; ?>
        <span class="objective-number">Free</span>
    </div>
    <div class="free-space-forms">
        <h2>Free space</h2>
        <p class="muted small">Optional. The centre square always counts as marked and gives no point.
            Without an image, cards show the "FREE" tile.</p>
        <form method="post" action="/admin/days/<?= (int) $day['id'] ?>/free-image" enctype="multipart/form-data" class="stack">
            <?= csrf_field() ?>
            <label class="file-label">
                <span><?= $freeImageUrl === null ? 'Choose image' : 'Replace image' ?></span>
                <input name="image" type="file" accept="image/png" required data-file-input>
            </label>
            <button type="submit" class="button button-small button-primary">Save free space</button>
        </form>
        <?php if ($freeImageUrl !== null): ?>
            <form method="post" action="/admin/days/<?= (int) $day['id'] ?>/free-image">
                <?= csrf_field() ?>
                <input type="hidden" name="remove" value="1">
                <button type="submit" class="button button-small button-danger"
                        data-confirm="Remove the free space image? Cards will show the FREE tile again.">Remove image</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<div class="objective-grid">
    <?php foreach ($objectives as $number => $objective): $imageUrl = \App\Service\ImageStore::url($objective['image_file']); ?>
        <form method="post" action="/admin/days/<?= (int) $day['id'] ?>/objectives/<?= (int) $number ?>"
              enctype="multipart/form-data" class="objective-form panel" id="objective-<?= (int) $number ?>">
            <?= csrf_field() ?>
            <div class="objective-preview">
                <?php if ($imageUrl !== null): ?>
                    <img src="<?= e($imageUrl) ?>" alt="Objective #<?= (int) $number ?>" loading="lazy">
                <?php else: ?>
                    <span class="muted">no image</span>
                <?php endif; ?>
                <span class="objective-number">#<?= (int) $number ?></span>
            </div>
            <label for="name-<?= (int) $number ?>" class="visually-hidden">Name of #<?= (int) $number ?></label>
            <input id="name-<?= (int) $number ?>" name="name" type="text" maxlength="150"
                   value="<?= e($objective['name']) ?>" placeholder="Name, e.g. Demons or Dud?">
            <label class="file-label">
                <span><?= $imageUrl === null ? 'Choose image' : 'Replace image' ?></span>
                <input name="image" type="file" accept="image/png" data-file-input>
            </label>
            <button type="submit" class="button button-small button-primary">Save #<?= (int) $number ?></button>
        </form>
    <?php endforeach; ?>
</div>
