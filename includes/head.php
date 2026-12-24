<?php
// Everything inside <head>, the same for every public page.
// Expects:  $page_title
// Optional: $page_css (a file name in css/pages), $extra_css (more stylesheets), $page_description
?>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - QUOLYWHEELS</title>
    <meta name="description" content="<?= htmlspecialchars($page_description ?? 'QUOLYWHEELS - buy or rent your next car') ?>">
    <link rel="icon" href="img/logo zoom.png" type="image/png">

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icon-css/3.5.0/css/flag-icon.min.css">
<?php foreach ($extra_css ?? [] as $css_file): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css_file) ?>">
<?php endforeach; ?>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/loading.css">
    <link rel="stylesheet" href="css/cart.css">
<?php if (!empty($page_css)): ?>
    <link rel="stylesheet" href="css/pages/<?= htmlspecialchars($page_css) ?>.css">
<?php endif; ?>
    <!-- Shared design. Keep this last so every page looks the same. -->
    <link rel="stylesheet" href="css/site.css">
