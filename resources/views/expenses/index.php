<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">💸 إدارة المصروفات</h3>
        <p class="text-muted mb-0">تسجيل ومراقبة المصروفات التشغيلية للعيادة</p>
    </div>
    <div class="card py-2 px-3 mb-0">
        <span class="text-muted small">إجمالي مصروفات الفترة المحددة:</span>
        <strong class="text-danger fs-5"><?= number_format((float)$totalExpenses, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></strong>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <form action="<?= route_url('expenses') ?>" method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="route" value="expenses">
        <div class="col-md-4">
            <label class="form-label">الشهر</label>
            <input type="month" name="month" class="form-control" value="<?= Security::e($selectedMonth) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">التصنيف</label>
            <select name="category" class="form-select">
                <option value="all" <?= $selectedCategory === 'all' ? 'selected' : '' ?>>الكل</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= Security::e($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>><?= Security::e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary w-100">تصفية النتائج</button>
        </div>
    </form>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">تسجيل مصروف جديد</h5></div>
            <form action="<?= route_url('expenses/store') ?>" method="POST">
                <?= $csrfField ?>
                <div class="form-group">
                    <label class="form-label">التصنيف</label>
                    <select name="category" class="form-select">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Security::e($cat) ?>"><?= Security::e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">المبلغ (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required min="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">طريقة الدفع</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">نقداً (يخصم من الصندوق)</option>
                        <option value="bank_transfer">تحويل بنكي</option>
                        <option value="palpay">PalPay</option>
                        <option value="jawwal_pay">Jawwal Pay</option>
                        <option value="card">بطاقة</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">الوصف / البيان <span class="text-danger">*</span></label>
                    <input type="text" name="description" class="form-control" required placeholder="مثال: فاتورة كهرباء شهر 12">
                </div>
                <button type="submit" class="btn btn-danger w-100">💾 تسجيل المصروف</button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">سجل المصروفات</h5></div>
            <?php if (empty($expenses)): ?>
                <p class="text-muted text-center py-4">لا توجد مصروفات مسجلة في هذه الفترة.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>التاريخ</th><th>التصنيف</th><th>الوصف</th><th>طريقة الدفع</th><th>المبلغ</th><th>المسؤول</th></tr></thead>
                        <tbody>
                            <?php foreach ($expenses as $exp): ?>
                                <tr>
                                    <td><?= Security::e($exp['expense_date']) ?></td>
                                    <td><span class="badge badge-warning"><?= Security::e($exp['category']) ?></span></td>
                                    <td><?= Security::e($exp['description']) ?></td>
                                    <td><?= Security::e($exp['payment_method']) ?></td>
                                    <td class="fw-bold text-danger"><?= number_format((float)$exp['amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                    <td><?= Security::e($exp['recorder_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
