<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🩺 التقارير الطبية والأداء السريري</h3>
        <p class="text-muted mb-0">إحصائيات الزيارات، المرضى الجدد، والخدمات العلاجية المنفذة</p>
    </div>
    <button type="button" class="btn btn-primary no-print" onclick="window.print()">🖨️ طباعة التقرير</button>
</div>

<div class="card mb-4 no-print">
    <form action="<?= route_url('reports/medical') ?>" method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="route" value="reports/medical">
        <div class="col-md-4">
            <label class="form-label">من تاريخ</label>
            <input type="date" name="start_date" class="form-control" value="<?= Security::e($startDate) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">إلى تاريخ</label>
            <input type="date" name="end_date" class="form-control" value="<?= Security::e($endDate) ?>">
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary w-100">عرض التقرير</button>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card stat-card">
            <div class="stat-icon icon-blue">🩺</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$totalVisits ?></div>
                <div class="stat-label">إجمالي الزيارات السريرية في الفترة</div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card">
            <div class="stat-icon icon-green">👥</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$newPatients ?></div>
                <div class="stat-label">المرضى الجدد المسجلون في الفترة</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title">توزيع العلاجات والخدمات المقدمة</h5></div>
    <?php if (empty($topServices)): ?>
        <p class="text-muted text-center py-4">لا توجد خدمات مفوترة في هذه الفترة.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>الخدمة</th><th>التصنيف</th><th>عدد مرات التنفيذ</th><th>إجمالي القيمة</th></tr></thead>
                <tbody>
                    <?php foreach ($topServices as $s): ?>
                        <tr>
                            <td class="fw-bold"><?= Security::e($s['service_name']) ?></td>
                            <td><span class="badge badge-info"><?= Security::e($s['category']) ?></span></td>
                            <td><?= (int)$s['count'] ?></td>
                            <td class="fw-bold text-success"><?= number_format((float)$s['total_value'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
