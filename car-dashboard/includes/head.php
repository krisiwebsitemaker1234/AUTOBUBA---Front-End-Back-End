<?php
// Everything inside <head>, the same for every dashboard page.
// Expects:  $page_title
// Optional: $page_css (a file name in assets/css/pages), $extra_css (more stylesheets)
?>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="icon" href="../img/logo zoom.png" type="image/png">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php foreach ($extra_css ?? [] as $css_file): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css_file) ?>">
<?php endforeach; ?>
<?php if (!empty($page_css)): ?>
    <link rel="stylesheet" href="assets/css/pages/<?= htmlspecialchars($page_css) ?>.css">
<?php endif; ?>
    <link rel="stylesheet" href="assets/css/components/sidebar.css">
    <link rel="stylesheet" href="assets/css/topnav.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/components/topnav-responsive.css">
    <!-- Shared design. Keep this last so every page looks the same. -->
    <link rel="stylesheet" href="assets/css/theme.css">
