<?php
$planStatusMap = [
    'proposed' => 'مقترحة',
    'approved' => 'معتمدة',
    'in_progress' => 'قيد التنفيذ',
    'completed' => 'مكتملة',
    'cancelled' => 'ملغاة'
];
$priorityMap = ['high' => ['عالية', 'danger'], 'medium' => ['متوسطة', 'warning'], 'low' => ['منخفضة', 'info']];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📋 <?= Security::e($plan['title']) ?></h3>
        <p class="text-muted mb-0">
            المريض: <a href="<?= route_url('patients/show', ['id' => $plan['patient_id']]) ?>" class="fw-bold"><?= Security::e($plan['patient_name']) ?></a> |
            الطبيب: <?= Security::e($plan['doctor_name']) ?> |
            تاريخ البدء: <?= Security::e($plan['start_date'] ?? '-') ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline no-print" onclick="window.print()">🖨️ طباعة الخطة</button>
        <a href="<?= route_url('treatment_plans') ?>" class="btn btn-outline no-print">العودة</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">بنود الخطة العلاجية</h5></div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>الخدمة</th><th>رقم السن</th><th>الأولوية</th><th>التكلفة</th><th>ملاحظات</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php $pr = $priorityMap[$item['priority']] ?? [$item['priority'], 'secondary']; ?>
                            <tr>
                                <td class="fw-bold"><?= Security::e($item['service_name']) ?></td>
                                <td><?= $item['tooth_number'] ? '#' . (int)$item['tooth_number'] : '-' ?></td>
                                <td><span class="badge badge-<?= $pr[1] ?>"><?= $pr[0] ?></span></td>
                                <td class="fw-bold"><?= number_format((float)$item['cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                <td><?= Security::e($item['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">حالة الخطة والتكلفة</h5></div>
            <p><strong>الحالة الحالية:</strong> <span class="badge badge-info"><?= Security::e($planStatusMap[$plan['status']] ?? $plan['status']) ?></span></p>
            <p><strong>التكلفة التقديرية:</strong> <span class="fs-5 fw-bold text-success"><?= number_format((float)$plan['estimated_cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></span></p>
            <p><strong>ملاحظات:</strong> <?= Security::e($plan['notes'] ?? 'لا توجد') ?></p>

            <?php if (Session::can('treatment_plans.edit')): ?>
                <form action="<?= route_url('treatment_plans/status') ?>" method="POST" class="mt-3 no-print">
                    <?= $csrfField ?>
                    <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                    <label class="form-label">تحديث حالة الخطة</label>
                    <div class="input-group">
                        <select name="status" class="form-select">
                            <?php foreach ($planStatusMap as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= $plan['status'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">تحديث</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
