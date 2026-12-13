<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🗃️ تقارير المخزون والحركات</h3>
        <p class="text-muted mb-0">جرد قيمة المخزون، التنبيهات، وسجل الصرف والتوريد</p>
    </div>
    <button type="button" class="btn btn-primary no-print" onclick="window.print()">🖨️ طباعة التقرير</button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon icon-blue">📦</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)($summary['items_count'] ?? 0) ?></div>
                <div class="stat-label">إجمالي الأصناف</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon icon-green">💰</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)($summary['total_valuation'] ?? 0), 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">القيمة التقديرية للمخزون</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon icon-amber">⚠️</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)($summary['low_stock_count'] ?? 0) ?></div>
                <div class="stat-label">مواد منخفضة الكمية</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="stat-icon icon-red">⌛</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)($summary['expired_count'] ?? 0) ?></div>
                <div class="stat-label">مواد منتهية الصلاحية</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title">آخر 50 حركة مخزون</h5></div>
    <?php if (empty($movements)): ?>
        <p class="text-muted text-center py-4">لا توجد حركات مسجلة.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>التاريخ</th><th>المادة</th><th>النوع</th><th>الكمية</th><th>الملاحظات</th><th>المستخدم</th></tr></thead>
                <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td><?= Security::e($m['movement_date']) ?></td>
                            <td class="fw-bold"><?= Security::e($m['item_name']) ?></td>
                            <td><span class="badge badge-info"><?= Security::e($m['movement_type']) ?></span></td>
                            <td><?= (int)$m['quantity'] ?> <?= Security::e($m['unit']) ?></td>
                            <td><?= Security::e($m['notes'] ?? '-') ?></td>
                            <td><?= Security::e($m['user_name'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
