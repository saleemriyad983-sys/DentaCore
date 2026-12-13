<header class="app-header no-print">
    <div class="header-left">
        <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="القائمة">☰</button>
        <div class="d-none d-sm-block">
            <span class="fw-bold" style="color: var(--accent-primary);">DENTAL PRO</span>
            <small class="text-muted ms-2">نظام إدارة عيادة الأسنان</small>
        </div>
    </div>

    <div class="header-right">
        <button type="button" id="themeToggleBtn" class="theme-toggle-btn">
            <span id="themeIcon">☀️</span>
            <span id="themeLabel" class="d-none d-md-inline">الوضع الفاتح</span>
        </button>

        <?php if (($unreadNotifications ?? 0) > 0): ?>
            <span class="badge badge-warning" title="إشعارات غير مقروءة">
                🔔 <?= (int)$unreadNotifications ?>
            </span>
        <?php endif; ?>

        <?php if (!empty($currentUser)): ?>
            <div class="user-badge">
                <div class="user-avatar">
                    <?= Security::e(mb_substr($currentUser['full_name'], 0, 1)) ?>
                </div>
                <div class="d-none d-md-block">
                    <div class="fw-bold" style="font-size: 0.88rem;"><?= Security::e($currentUser['full_name']) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;"><?= Security::e($currentUser['role_name']) ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
