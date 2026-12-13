<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📋 تفاصيل الزيارة السريرية #<?= (int)$visit['id'] ?></h3>
        <p class="text-muted mb-0">
            المريض: <a href="<?= route_url('patients/show', ['id' => $visit['patient_id']]) ?>" class="fw-bold"><?= Security::e($visit['patient_name']) ?></a> |
            الطبيب: <?= Security::e($visit['doctor_name']) ?> |
            التاريخ: <?= Security::e($visit['visit_date']) ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <?php if (Session::can('prescriptions.create')): ?>
            <a href="<?= route_url('prescriptions/create', ['patient_id' => $visit['patient_id'], 'visit_id' => $visit['id']]) ?>" class="btn btn-outline">💊 كتابة وصفة</a>
        <?php endif; ?>
        <?php if (Session::can('billing.create')): ?>
            <a href="<?= route_url('invoices/create', ['patient_id' => $visit['patient_id'], 'visit_id' => $visit['id']]) ?>" class="btn btn-success">🧾 إصدار فاتورة</a>
        <?php endif; ?>
        <a href="<?= route_url('dental_chart', ['patient_id' => $visit['patient_id']]) ?>" class="btn btn-primary">🦷 مخطط الأسنان</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">التفاصيل السريرية والتشخيص</h5></div>
            <div class="mb-3">
                <strong class="text-muted d-block">الشكوى الرئيسية:</strong>
                <p class="fs-6"><?= Security::e($visit['chief_complaint']) ?></p>
            </div>
            <div class="mb-3">
                <strong class="text-muted d-block">الفحص السريري:</strong>
                <p><?= nl2br(Security::e($visit['clinical_examination'] ?? 'لم يسجل')) ?></p>
            </div>
            <div class="mb-3">
                <strong class="text-muted d-block">التشخيص:</strong>
                <p class="fw-bold text-info"><?= nl2br(Security::e($visit['diagnosis_summary'] ?? 'لم يسجل')) ?></p>
            </div>
            <div>
                <strong class="text-muted d-block">ملاحظات الطبيب والإجراءات:</strong>
                <p class="mb-0"><?= nl2br(Security::e($visit['doctor_notes'] ?? 'لا توجد')) ?></p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">العلامات الحيوية</h5></div>
            <?php if (empty($vitals)): ?>
                <p class="text-muted mb-0">لم يتم تسجيل علامات حيوية في هذه الزيارة.</p>
            <?php else: ?>
                <p><strong>ضغط الدم:</strong> <?= Security::e($vitals['bp_systolic'] ?? '-') ?> / <?= Security::e($vitals['bp_diastolic'] ?? '-') ?> mmHg</p>
                <p><strong>النبض:</strong> <?= Security::e($vitals['heart_rate'] ?? '-') ?> bpm</p>
                <p><strong>الحرارة:</strong> <?= Security::e($vitals['temperature'] ?? '-') ?> °C</p>
                <p class="mb-0"><strong>سكر الدم:</strong> <?= Security::e($vitals['blood_sugar'] ?? '-') ?> mg/dL</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title">الوصفات المرتبطة</h5></div>
            <?php if (empty($prescriptions)): ?>
                <p class="text-muted mb-0">لا توجد وصفات مرتبطة.</p>
            <?php else: ?>
                <?php foreach ($prescriptions as $pr): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <code><?= Security::e($pr['prescription_code']) ?></code>
                        <a href="<?= route_url('prescriptions/show', ['id' => $pr['id']]) ?>" class="btn btn-sm btn-outline">عرض</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title">الفواتير المرتبطة</h5></div>
            <?php if (empty($invoices)): ?>
                <p class="text-muted mb-0">لا توجد فواتير مرتبطة.</p>
            <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><code><?= Security::e($inv['invoice_number']) ?></code> (<?= number_format((float)$inv['net_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?>)</span>
                        <a href="<?= route_url('invoices/show', ['id' => $inv['id']]) ?>" class="btn btn-sm btn-outline">عرض</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
