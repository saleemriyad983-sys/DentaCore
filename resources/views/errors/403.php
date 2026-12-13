<div class="container-fluid py-5 text-center">
    <div class="card shadow-sm border-0 p-5 mx-auto" style="max-width: 500px; background-color: var(--card-bg);">
        <div class="mb-4 text-warning" style="font-size: 60px;">🚫</div>
        <h3 class="fw-bold mb-3">غير مصرح بالدخول</h3>
        <p class="text-muted mb-4">
            عذراً، لا تمتلك الصلاحيات الكافية للوصول إلى هذه الصفحة أو تنفيذ هذا الإجراء.
            <?php if (!empty($permission)): ?>
                <br><small class="text-secondary">(الصلاحية المطلوبة: <code><?= Security::e($permission) ?></code>)</small>
            <?php endif; ?>
        </p>
        <div>
            <a href="<?= route_url('dashboard') ?>" class="btn btn-primary px-4">العودة للوحة التحكم</a>
        </div>
    </div>
</div>
