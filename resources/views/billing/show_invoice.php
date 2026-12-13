<?php
$payMethodMap = [
    'cash' => 'نقداً',
    'bank_transfer' => 'تحويل بنكي',
    'palpay' => 'PalPay',
    'jawwal_pay' => 'Jawwal Pay',
    'card' => 'بطاقة بنكية',
    'digital_wallet' => 'محفظة إلكترونية'
];
$invStatusMap = ['unpaid' => 'غير مدفوعة', 'partially_paid' => 'مدفوعة جزئياً', 'paid' => 'مدفوعة بالكامل', 'cancelled' => 'ملغاة'];
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print flex-wrap gap-2">
    <h3 class="fw-bold mb-0">🧾 فاتورة رقم <?= Security::e($invoice['invoice_number']) ?></h3>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()">🖨️ طباعة الفاتورة</button>
        <a href="<?= route_url('invoices') ?>" class="btn btn-outline">العودة للفواتير</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card p-4">
            <!-- Invoice Header -->
            <div class="d-flex justify-content-between align-items-start pb-3 mb-3 border-bottom border-secondary border-opacity-25">
                <div>
                    <h4 class="fw-bold mb-1" style="color: var(--accent-primary);">🦷 <?= Security::e($clinic['clinic_name'] ?? 'DENTAL PRO') ?></h4>
                    <div class="text-muted small"><?= Security::e($clinic['clinic_address'] ?? '') ?></div>
                    <div class="text-muted small">هاتف: <?= Security::e($clinic['clinic_phone'] ?? '') ?></div>
                </div>
                <div class="text-start">
                    <h5 class="fw-bold mb-1">فاتورة ضريبية / سند</h5>
                    <div><code><?= Security::e($invoice['invoice_number']) ?></code></div>
                    <div class="text-muted small">التاريخ: <?= Security::e($invoice['invoice_date']) ?></div>
                </div>
            </div>

            <div class="row g-2 mb-4 p-2 rounded border border-secondary border-opacity-25">
                <div class="col-md-6"><strong>المريض:</strong> <?= Security::e($invoice['patient_name']) ?> (<code><?= Security::e($invoice['patient_number']) ?></code>)</div>
                <div class="col-md-3"><strong>الهاتف:</strong> <?= Security::e($invoice['patient_phone']) ?></div>
                <div class="col-md-3"><strong>الحالة:</strong> <span class="badge badge-info"><?= Security::e($invStatusMap[$invoice['status']] ?? $invoice['status']) ?></span></div>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>#</th><th>البيان</th><th>السن</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-bold"><?= Security::e($item['description']) ?></td>
                                <td><?= $item['tooth_number'] ? '#' . (int)$item['tooth_number'] : '-' ?></td>
                                <td><?= (int)$item['quantity'] ?></td>
                                <td><?= number_format((float)$item['unit_price'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                <td class="fw-bold"><?= number_format((float)$item['total_price'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end mt-3">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between py-1"><span>المجموع الفرعي:</span><span><?= number_format((float)$invoice['total_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></div>
                    <div class="d-flex justify-content-between py-1"><span>الخصم:</span><span>-<?= number_format((float)$invoice['discount_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></div>
                    <div class="d-flex justify-content-between py-2 border-top border-secondary fw-bold fs-5"><span>الصافي:</span><span><?= number_format((float)$invoice['net_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></div>
                    <div class="d-flex justify-content-between py-1 text-success"><span>المدفوع:</span><span><?= number_format((float)$invoice['paid_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></div>
                    <div class="d-flex justify-content-between py-1 text-danger fw-bold"><span>المتبقي:</span><span><?= number_format((float)$invoice['remaining_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Panel -->
    <div class="col-md-4 no-print">
        <?php if (Session::can('payments.create') && (float)$invoice['remaining_amount'] > 0 && $invoice['status'] !== 'cancelled'): ?>
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title">💵 تسجيل دفعة جديدة</h5></div>
                <form action="<?= route_url('payments/record') ?>" method="POST">
                    <?= $csrfField ?>
                    <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">

                    <div class="form-group">
                        <label class="form-label">المبلغ المدفوع (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required max="<?= (float)$invoice['remaining_amount'] ?>" value="<?= (float)$invoice['remaining_amount'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">وسيلة الدفع</label>
                        <select name="payment_method" class="form-select">
                            <?php foreach ($payMethodMap as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رقم المرجع (إن وجد)</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="رقم الحوالة / العملية">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ملاحظات</label>
                        <input type="text" name="notes" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success w-100">✅ تثبيت الدفعة</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><h5 class="card-title">سجل الدفعات على الفاتورة</h5></div>
            <?php if (empty($payments)): ?>
                <p class="text-muted text-center py-2 mb-0">لم يتم تسجيل دفعات بعد.</p>
            <?php else: ?>
                <?php foreach ($payments as $pay): ?>
                    <div class="p-2 mb-2 rounded border border-secondary border-opacity-25">
                        <div class="d-flex justify-content-between fw-bold">
                            <span class="text-success">+<?= number_format((float)$pay['amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span>
                            <span class="badge badge-info"><?= Security::e($payMethodMap[$pay['payment_method']] ?? $pay['payment_method']) ?></span>
                        </div>
                        <small class="text-muted d-block"><?= Security::e($pay['payment_date']) ?> | <?= Security::e($pay['receiver_name'] ?? '') ?></small>
                        <?php if (!empty($pay['reference_number'])): ?>
                            <small class="text-muted">مرجع: <?= Security::e($pay['reference_number']) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
