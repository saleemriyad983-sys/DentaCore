<?php
$currentRoute = trim($_GET['route'] ?? 'dashboard', '/');
$isActive = function (string $prefix) use ($currentRoute): string {
    if ($prefix === 'dashboard' && ($currentRoute === '' || $currentRoute === 'dashboard')) {
        return 'active';
    }
    return str_starts_with($currentRoute, $prefix) ? 'active' : '';
};
?>
<aside class="app-sidebar no-print" id="appSidebar">
    <div class="sidebar-header">
        <a href="<?= route_url('dashboard') ?>" class="brand-title">
            <span>🦷 DENTAL PRO</span>
            <span class="brand-badge">PRO</span>
        </a>
    </div>

    <nav class="sidebar-menu">
        <?php if (Session::can('dashboard.view')): ?>
            <div class="menu-category">الرئيسية</div>
            <a href="<?= route_url('dashboard') ?>" class="menu-item <?= $isActive('dashboard') ?>">
                <span class="menu-icon">📊</span>
                <span>لوحة التحكم</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('patients.view') || Session::can('appointments.view')): ?>
            <div class="menu-category">العيادة والمرضى</div>
        <?php endif; ?>

        <?php if (Session::can('patients.view')): ?>
            <a href="<?= route_url('patients') ?>" class="menu-item <?= $isActive('patients') ?>">
                <span class="menu-icon">👥</span>
                <span>إدارة المرضى</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('appointments.view')): ?>
            <a href="<?= route_url('appointments') ?>" class="menu-item <?= $isActive('appointments') ?>">
                <span class="menu-icon">📅</span>
                <span>جدول المواعيد</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('services.manage') || Session::can('treatment_plans.create') || Session::can('prescriptions.view') || Session::can('lab.manage')): ?>
            <div class="menu-category">الإجراءات الطبية</div>
        <?php endif; ?>

        <?php if (Session::can('services.manage')): ?>
            <a href="<?= route_url('services') ?>" class="menu-item <?= $isActive('services') ?>">
                <span class="menu-icon">🛠️</span>
                <span>الخدمات والأسعار</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('treatment_plans.create')): ?>
            <a href="<?= route_url('treatment_plans') ?>" class="menu-item <?= $isActive('treatment_plans') ?>">
                <span class="menu-icon">📋</span>
                <span>الخطط العلاجية</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('prescriptions.view')): ?>
            <a href="<?= route_url('prescriptions') ?>" class="menu-item <?= $isActive('prescriptions') ?>">
                <span class="menu-icon">💊</span>
                <span>الوصفات الطبية</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('lab.manage')): ?>
            <a href="<?= route_url('lab') ?>" class="menu-item <?= $isActive('lab') ?>">
                <span class="menu-icon">🔬</span>
                <span>مختبر الأسنان</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('billing.view') || Session::can('cashbox.manage') || Session::can('expenses.manage')): ?>
            <div class="menu-category">الإدارة المالية</div>
        <?php endif; ?>

        <?php if (Session::can('billing.view')): ?>
            <a href="<?= route_url('invoices') ?>" class="menu-item <?= $isActive('invoices') ?>">
                <span class="menu-icon">🧾</span>
                <span>الفواتير والمدفوعات</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('cashbox.manage')): ?>
            <a href="<?= route_url('cashbox') ?>" class="menu-item <?= $isActive('cashbox') ?>">
                <span class="menu-icon">💰</span>
                <span>الصندوق المالي</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('expenses.manage')): ?>
            <a href="<?= route_url('expenses') ?>" class="menu-item <?= $isActive('expenses') ?>">
                <span class="menu-icon">💸</span>
                <span>المصروفات</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('inventory.manage') || Session::can('purchases.manage')): ?>
            <div class="menu-category">المخزون والمشتريات</div>
        <?php endif; ?>

        <?php if (Session::can('inventory.manage')): ?>
            <a href="<?= route_url('inventory') ?>" class="menu-item <?= $isActive('inventory') ?>">
                <span class="menu-icon">📦</span>
                <span>المخزون الطبي</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('purchases.manage')): ?>
            <a href="<?= route_url('suppliers') ?>" class="menu-item <?= $isActive('suppliers') ?>">
                <span class="menu-icon">🚚</span>
                <span>الموردون</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('reports.financial') || Session::can('reports.medical') || Session::can('reports.inventory')): ?>
            <div class="menu-category">التقارير والتحليلات</div>
        <?php endif; ?>

        <?php if (Session::can('reports.financial')): ?>
            <a href="<?= route_url('reports/financial') ?>" class="menu-item <?= $isActive('reports/financial') ?>">
                <span class="menu-icon">📈</span>
                <span>التقارير المالية</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('reports.medical')): ?>
            <a href="<?= route_url('reports/medical') ?>" class="menu-item <?= $isActive('reports/medical') ?>">
                <span class="menu-icon">🩺</span>
                <span>التقارير الطبية</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('reports.inventory')): ?>
            <a href="<?= route_url('reports/inventory') ?>" class="menu-item <?= $isActive('reports/inventory') ?>">
                <span class="menu-icon">🗃️</span>
                <span>تقارير المخزون</span>
            </a>
        <?php endif; ?>

        <div class="menu-category">النظام والمساعد</div>

        <?php if (Session::can('ai.use')): ?>
            <a href="<?= route_url('ai') ?>" class="menu-item <?= $isActive('ai') ?>">
                <span class="menu-icon">🤖</span>
                <span>المساعد الذكي AI</span>
            </a>
        <?php endif; ?>

        <?php if (Session::can('settings.manage')): ?>
            <a href="<?= route_url('settings') ?>" class="menu-item <?= $isActive('settings') ?>">
                <span class="menu-icon">⚙️</span>
                <span>الإعدادات والنسخ الاحتياطي</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="p-3 border-top border-secondary border-opacity-25">
        <form action="<?= route_url('logout') ?>" method="POST">
            <?= Security::csrfField() ?>
            <button type="submit" class="btn btn-outline w-100 text-danger border-danger border-opacity-50">
                <span>🚪 تسجيل الخروج</span>
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
