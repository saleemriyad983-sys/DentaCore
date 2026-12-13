<?php
$payMethodMap = [
    'cash' => 'نقداً',
    'bank_transfer' => 'تحويل بنكي',
    'palpay' => 'PalPay',
    'jawwal_pay' => 'Jawwal Pay',
    'card' => 'بطاقة بنكية',
    'digital_wallet' => 'محفظة إلكترونية'
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📈 التقارير المالية</h3>
        <p class="text-muted mb-0">الإيرادات، المصروفات، صافي التشغيل، والديون المستحقة</p>
    </div>
    <button type="button" class="btn btn-primary no-print" onclick="window.print()">🖨️ طباعة التقرير</button>
</div>

<div class="card mb-4 no-print">
    <form action="<?= route_url('reports/financial') ?>" method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="route" value="reports/financial">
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
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-green">💵</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$totalRevenue, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إجمالي الإيرادات المحصلة</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-red">💸</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$totalExpenses, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إجمالي المصروفات</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-blue">📊</div>
            <div class="stat-info">
                <div class="stat-value <?= $netIncome >= 0 ? 'text-success' : 'text-danger' ?>"><?= number_format((float)$netIncome, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">صافي نتيجة التشغيل</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title">توزيع المقبوضات حسب وسيلة الدفع</h5></div>
            <?php if (empty($methodsBreakdown)): ?>
                <p class="text-muted text-center py-3">لا توجد مقبوضات في هذه الفترة.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>وسيلة الدفع</th><th>عدد العمليات</th><th>الإجمالي</th></tr></thead>
                    <tbody>
                        <?php foreach ($methodsBreakdown as $m): ?>
                            <tr>
                                <td><?= Security::e($payMethodMap[$m['payment_method']] ?? $m['payment_method']) ?></td>
                                <td><?= (int)$m['count'] ?></td>
                                <td class="fw-bold text-success"><?= number_format((float)$m['total'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title">توزيع المصروفات حسب التصنيف</h5></div>
            <?php if (empty($expensesBreakdown)): ?>
                <p class="text-muted text-center py-3">لا توجد مصروفات في هذه الفترة.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>التصنيف</th><th>العدد</th><th>الإجمالي</th></tr></thead>
                    <tbody>
                        <?php foreach ($expensesBreakdown as $e): ?>
                            <tr>
                                <td><?= Security::e($e['category']) ?></td>
                                <td><?= (int)$e['count'] ?></td>
                                <td class="fw-bold text-danger"><?= number_format((float)$e['total'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title">أعلى الديون والمستحقات المفتوحة على المرضى</h5></div>
    <?php if (empty($debts)): ?>
        <p class="text-muted text-center py-3">لا توجد ديون مستحقة حالياً.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>رقم الفاتورة</th><th>المريض</th><th>الهاتف</th><th>الصافي</th><th>المدفوع</th><th>المتبقي</th></tr></thead>
                <tbody>
                    <?php foreach ($debts as $d): ?>
                        <tr>
                            <td><a href="<?= route_url('invoices/show', ['id' => $d['id']]) ?>"><code><?= Security::e($d['invoice_number']) ?></code></a></td>
                            <td><?= Security::e($d['patient_name']) ?></td>
                            <td dir="ltr" class="text-end"><?= Security::e($d['patient_phone']) ?></td>
                            <td><?= number_format((float)$d['net_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td class="text-success"><?= number_format((float)$d['paid_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td class="text-danger fw-bold"><?= number_format((float)$d['remaining_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
