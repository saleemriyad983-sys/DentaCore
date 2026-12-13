<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">💰 الصندوق المالي (Cashbox)</h3>
        <p class="text-muted mb-0"><?= Security::e($cashbox['name'] ?? 'الصندوق الرئيسي') ?> - سجل المقبوضات والسحوبات</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-blue">🏦</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)($cashbox['current_balance'] ?? 0), 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">الرصيد الحالي الفعلي بالصندوق</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-green">⬇️</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)($todaySummary['total_in'] ?? 0), 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">مقبوضات اليوم النقدية</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="stat-icon icon-red">⬆️</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)($todaySummary['total_out'] ?? 0), 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">مدفوعات ومسحوبات اليوم</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">تسجيل حركة صندوق يدوية</h5></div>
            <form action="<?= route_url('cashbox/transaction') ?>" method="POST">
                <?= $csrfField ?>
                <div class="form-group">
                    <label class="form-label">نوع الحركة</label>
                    <select name="type" class="form-select">
                        <option value="in">إيداع نقدي (+)</option>
                        <option value="out">سحب نقدي (-)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">تصنيف الحركة</label>
                    <select name="related_type" class="form-select">
                        <option value="deposit">إيداع / تغذية صندوق</option>
                        <option value="withdrawal">سحب إداري</option>
                        <option value="transfer">ترحيل للبنك</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">المبلغ (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required min="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">البيان / الوصف <span class="text-danger">*</span></label>
                    <input type="text" name="description" class="form-control" required placeholder="سبب الإيداع أو السحب">
                </div>
                <button type="submit" class="btn btn-primary w-100">💾 تسجيل الحركة</button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">سجل الحركات النقدية</h5></div>
            <?php if (empty($transactions)): ?>
                <p class="text-muted text-center py-4">لا توجد حركات مسجلة.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>التاريخ</th><th>النوع</th><th>المبلغ</th><th>البيان</th><th>المسؤول</th></tr></thead>
                        <tbody>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td><?= Security::e($tx['transaction_date']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $tx['type'] === 'in' ? 'success' : 'danger' ?>">
                                            <?= $tx['type'] === 'in' ? 'وارد' : 'صادر' ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold <?= $tx['type'] === 'in' ? 'text-success' : 'text-danger' ?>">
                                        <?= $tx['type'] === 'in' ? '+' : '-' ?><?= number_format((float)$tx['amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?>
                                    </td>
                                    <td><?= Security::e($tx['description']) ?></td>
                                    <td><?= Security::e($tx['user_name'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
