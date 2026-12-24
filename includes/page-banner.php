<?php
// The dark title banner at the top of every page except the home page.
// Expects:  $banner_title
// Optional: $banner_crumbs (['Label' => 'link.php', ...] shown between Home and the title),
//           $banner_text (a line under the title), $banner_label (small red tag above it)
?>
<section class="breadcrumb-option site-banner">
        <div class="container text-center">
            <?php if (!empty($banner_label)): ?>
                <span class="site-banner__label"><?= htmlspecialchars($banner_label) ?></span>
            <?php endif; ?>
            <h1 class="site-banner__title" data-translate="<?= htmlspecialchars($banner_title) ?>"><?= htmlspecialchars($banner_title) ?></h1>
            <?php if (!empty($banner_text)): ?>
                <p class="site-banner__text"><?= htmlspecialchars($banner_text) ?></p>
            <?php endif; ?>
            <nav class="site-banner__links" aria-label="breadcrumb">
                <a href="index.php"><i class="fa fa-home"></i> <span data-translate="Home">Home</span></a>
                <?php foreach ($banner_crumbs ?? [] as $crumb_label => $crumb_link): ?>
                    <a href="<?= htmlspecialchars($crumb_link) ?>" data-translate="<?= htmlspecialchars($crumb_label) ?>"><?= htmlspecialchars($crumb_label) ?></a>
                <?php endforeach; ?>
                <span aria-current="page" data-translate="<?= htmlspecialchars($banner_title) ?>"><?= htmlspecialchars($banner_title) ?></span>
            </nav>
        </div>
    </section>
