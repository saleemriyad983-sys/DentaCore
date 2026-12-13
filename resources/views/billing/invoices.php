<?php
$invStatusMap = [
    'unpaid' => ['غير مدفوعة', 'danger'],
    'partially_paid' => ['مدفوعة جزئياً', 'warning'],
    'paid' => ['مدفوعة بالكامل', 'success'],
    'cancelled' => ['ملغاة', 'secondary']
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🧾 الفواتير والمدفوعات</h3>
        <p class="text-muted mb-0">إدارة فواتير المرضى، الدفعات الجزئية، والديون المستحقة</p>
    </div>
    <?php if (Session::can('billing.create')): ?>
        <a href="<?= route_url('invoices/create') ?>" class="btn btn-primary">+ إصدار فاتورة جديدة</a>
    <?php endif; ?>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-blue">🧾</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$summary['total_billed'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إجمالي الفواتير الصادرة</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-green">💵</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$summary['total_paid'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إجمالي المبالغ المحصلة</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-red">⏳</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$summary['total_remaining'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إجمالي الديون المتبقية</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <strong>تصفية حسب الحالة:</strong>
        <a href="<?= route_url('invoices') ?>" class="btn btn-sm <?= $status === 'all' ? 'btn-primary' : 'btn-outline' ?>">الكل</a>
        <?php foreach ($invStatusMap as $k => $info): ?>
            <a href="<?= route_url('invoices', ['status' => $k]) ?>" class="btn btn-sm <?= $status === $k ? 'btn-primary' : 'btn-outline' ?>">
                <?= $info[0] ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($invoices)): ?>
        <div class="text-center py-5 text-muted">لا توجد فواتير مطابقة.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم الفاتورة</th>
                        <th>المريض</th>
                        <th>التاريخ</th>
                        <th>الصافي</th>
                        <th>المدفوع</th>
                        <th>المتبقي</th>
                        <th>الحالة</th>
                        <th>عرض</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <?php $st = $invStatusMap[$inv['status']] ?? [$inv['status'], 'secondary']; ?>
                        <tr>
                            <td><code><?= Security::e($inv['invoice_number']) ?></code></td>
                            <td>
                                <a href="<?= route_url('patients/show', ['id' => $inv['patient_id']]) ?>" class="fw-bold text-decoration-none">
                                    <?= Security::e($inv['patient_name']) ?>
                                </a>
                            </td>
                            <td><?= Security::e($inv['invoice_date']) ?></td>
                            <td class="fw-bold"><?= number_format((float)$inv['net_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td class="text-success"><?= number_format((float)$inv['paid_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td class="text-danger fw-bold"><?= number_format((float)$inv['remaining_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td><span class="badge badge-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                            <td><a href="<?= route_url('invoices/show', ['id' => $inv['id']]) ?>" class="btn btn-sm btn-primary">فتح / دفع</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
