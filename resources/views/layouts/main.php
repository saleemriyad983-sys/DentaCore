<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::e($csrfToken ?? '') ?>">
    <title><?= Security::e($pageTitle ?? APP_NAME . ' - نظام إدارة عيادة الأسنان') ?></title>
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/bootstrap.rtl.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/custom.css') ?>">
</head>
<body>
    <div class="app-wrapper">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/header.php'; ?>

            <main class="app-content">
                <?php if (!empty($flashMessages)): ?>
                    <?php foreach ($flashMessages as $type => $messages): ?>
                        <?php $alertClass = $type === 'error' ? 'danger' : $type; ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="alert alert-<?= Security::e($alertClass) ?> alert-dismissible-auto no-print">
                                <span><?= Security::e($msg) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>

    <script src="<?= asset_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset_url('vendor/chartjs/chart.umd.min.js') ?>"></script>
    <script src="<?= asset_url('js/app.js') ?>"></script>
    <?php if (!empty($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
</body>
</html>
