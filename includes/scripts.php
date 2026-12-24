<?php
// Contact popup, cart panel and the scripts the shared header needs.
// Optional: $page_translations (path of a script with this page's own translations)
include __DIR__ . '/contact-modal.php';
include __DIR__ . '/cart-sidebar.php';
?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/components/cart.js"></script>
    <script src="js/components/phone-modal.js"></script>
<?php if (!empty($page_translations)): ?>
    <script src="<?= htmlspecialchars($page_translations) ?>"></script>
<?php endif; ?>
    <script src="js/components/language.js"></script>
