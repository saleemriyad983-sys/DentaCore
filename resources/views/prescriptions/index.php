<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">💊 الوصفات الطبية (Prescriptions)</h3>
        <p class="text-muted mb-0">سجل الوصفات المعتمدة من طبيب الأسنان</p>
    </div>
    <?php if (Session::can('prescriptions.create')): ?>
        <a href="<?= route_url('prescriptions/create') ?>" class="btn btn-primary">+ كتابة وصفة طبية</a>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($prescriptions)): ?>
        <div class="text-center py-5 text-muted">لا توجد وصفات طبية مسجلة.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم الوصفة</th>
                        <th>المريض</th>
                        <th>الطبيب</th>
                        <th>عدد الأدوية</th>
                        <th>التاريخ</th>
                        <th>عرض وطباعة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prescriptions as $pr): ?>
                        <tr>
                            <td><code><?= Security::e($pr['prescription_code']) ?></code></td>
                            <td>
                                <a href="<?= route_url('patients/show', ['id' => $pr['patient_id']]) ?>" class="fw-bold text-decoration-none">
                                    <?= Security::e($pr['patient_name']) ?>
                                </a>
                            </td>
                            <td><?= Security::e($pr['doctor_name']) ?></td>
                            <td><span class="badge badge-info"><?= (int)$pr['items_count'] ?></span></td>
                            <td><?= Security::e($pr['created_at']) ?></td>
                            <td><a href="<?= route_url('prescriptions/show', ['id' => $pr['id']]) ?>" class="btn btn-sm btn-outline">عرض / طباعة</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
