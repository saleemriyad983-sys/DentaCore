<?php
$planStatusMap = [
    'proposed' => ['مقترحة', 'warning'],
    'approved' => ['معتمدة', 'info'],
    'in_progress' => ['قيد التنفيذ', 'primary'],
    'completed' => ['مكتملة', 'success'],
    'cancelled' => ['ملغاة', 'danger']
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📋 الخطط العلاجية</h3>
        <p class="text-muted mb-0">إعداد ومتابعة خطط العلاج المقترحة والمنفذة للمرضى</p>
    </div>
    <a href="<?= route_url('treatment_plans/create', $patientId > 0 ? ['patient_id' => $patientId] : []) ?>" class="btn btn-primary">+ إنشاء خطة علاجية</a>
</div>

<div class="card">
    <?php if (empty($plans)): ?>
        <div class="text-center py-5 text-muted">لا توجد خطط علاجية مسجلة.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>عنوان الخطة</th>
                        <th>المريض</th>
                        <th>الطبيب</th>
                        <th>الإنجاز</th>
                        <th>التكلفة التقديرية</th>
                        <th>الحالة</th>
                        <th>عرض</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $tp): ?>
                        <?php $st = $planStatusMap[$tp['status']] ?? [$tp['status'], 'secondary']; ?>
                        <tr>
                            <td class="fw-bold"><?= Security::e($tp['title']) ?></td>
                            <td>
                                <a href="<?= route_url('patients/show', ['id' => $tp['patient_id']]) ?>" class="text-decoration-none">
                                    <?= Security::e($tp['patient_name']) ?>
                                </a>
                            </td>
                            <td><?= Security::e($tp['doctor_name']) ?></td>
                            <td><?= (int)$tp['completed_items_count'] ?> / <?= (int)$tp['items_count'] ?> بند</td>
                            <td class="fw-bold text-success"><?= number_format((float)$tp['estimated_cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td><span class="badge badge-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                            <td><a href="<?= route_url('treatment_plans/show', ['id' => $tp['id']]) ?>" class="btn btn-sm btn-outline">التفاصيل</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
