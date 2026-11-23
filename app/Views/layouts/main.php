<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#07583b">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <title>Integrain | Jun &amp; Bebot's Rice Retailer</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/staff.css') ?>">
</head>
<body>
  <?= view('components/icon_library') ?>
  <?= view('components/navbar') ?>
  <main>
    <?= view('customer/storefront/index') ?>
    <?= view('auth/login') ?>
    <?= view('admin/shell') ?>
    <?= view('customer/products/index') ?>
    <div id="staff-view-container" aria-live="polite"></div>
  </main>
  <?= view('components/footer') ?>
  <?= view('chat/assistant') ?>
  <?= view('components/account_settings') ?>
  <?= view('components/toast') ?>
  <script src="<?= base_url('assets/js/customer/products.js') ?>" defer></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
  <script src="<?= base_url('assets/js/customer/chatController.js') ?>" defer></script>
  <script src="<?= base_url('assets/js/admin/controller.js') ?>" defer></script>
  <script src="<?= base_url('assets/js/staff/loadView.js') ?>" defer></script>
  <script src="<?= base_url('assets/js/staff/controller.js') ?>" defer></script>
  <script src="<?= base_url('assets/js/shared/appController.js') ?>" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>
