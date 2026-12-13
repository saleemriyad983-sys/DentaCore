<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::e($csrfToken ?? '') ?>">
    <title>تسجيل الدخول - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/bootstrap.rtl.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/custom.css') ?>">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div style="width: 100%; max-width: 440px;">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" id="themeToggleBtn" class="theme-toggle-btn">
                <span id="themeIcon">☀️</span>
                <span id="themeLabel">الوضع الفاتح</span>
            </button>
        </div>

        <?php if (!empty($flashMessages)): ?>
            <?php foreach ($flashMessages as $type => $messages): ?>
                <?php $alertClass = $type === 'error' ? 'danger' : $type; ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="alert alert-<?= Security::e($alertClass) ?> alert-dismissible-auto">
                        <span><?= Security::e($msg) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>

        <?= $content ?>
    </div>

    <script src="<?= asset_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
