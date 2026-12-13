<?php
$canViewMedical = Session::can('medical.view');
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">
            <?= Security::e($patient['full_name']) ?>
            <code class="fs-6 ms-2"><?= Security::e($patient['patient_number']) ?></code>
        </h3>
        <p class="text-muted mb-0">
            📞 <?= Security::e($patient['phone']) ?> |
            <?= $patient['gender'] === 'male' ? 'ذكر' : 'أنثى' ?> |
            تاريخ التسجيل: <?= Security::e($patient['registration_date']) ?>
            <?php if (!empty($patient['blood_group'])): ?>
                | فصيلة الدم: <span class="badge badge-danger"><?= Security::e($patient['blood_group']) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (Session::can('appointments.create')): ?>
            <a href="<?= route_url('appointments/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-outline">📅 حجز موعد</a>
        <?php endif; ?>
        <?php if (Session::can('medical.create')): ?>
            <a href="<?= route_url('visits/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-primary">🩺 زيارة طبية جديدة</a>
        <?php endif; ?>
        <?php if (Session::can('dental_chart.view')): ?>
            <a href="<?= route_url('dental_chart', ['patient_id' => $patient['id']]) ?>" class="btn btn-info text-white">🦷 مخطط الأسنان</a>
        <?php endif; ?>
        <?php if (Session::can('billing.create')): ?>
            <a href="<?= route_url('invoices/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-success">🧾 إصدار فاتورة</a>
        <?php endif; ?>
        <?php if (Session::can('patients.edit')): ?>
            <a href="<?= route_url('patients/edit', ['id' => $patient['id']]) ?>" class="btn btn-outline">✏️ تعديل</a>
        <?php endif; ?>
    </div>
</div>

<!-- Critical Medical Alerts Banner -->
<?php if (!empty($allergies) || !empty($medicalHistory)): ?>
    <div class="alert alert-danger mb-4 flex-wrap">
        <strong>⚠️ تنبيهات طبية هامة:</strong>
        <?php foreach ($allergies as $al): ?>
            <span class="badge badge-danger">حساسية: <?= Security::e($al['allergy_type']) ?></span>
        <?php endforeach; ?>
        <?php foreach ($medicalHistory as $mh): ?>
            <span class="badge badge-warning">مرض مزمن: <?= Security::e($mh['condition_name']) ?></span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Navigation Tabs -->
<ul class="nav nav-tabs mb-3" id="patientProfileTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button">نظرة عامة والملاحظات</button></li>
    <?php if ($canViewMedical): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-visits" type="button">الزيارات السريرية (<?= count($visits) ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-plans" type="button">خطط العلاج والأسنان (<?= count($treatmentPlans) ?>)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-presc" type="button">الوصفات (<?= count($prescriptions) ?>)</button></li>
    <?php endif; ?>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-apts" type="button">المواعيد (<?= count($appointments) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-billing" type="button">الفواتير (<?= count($invoices) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-files" type="button">الأشعة والمرفقات (<?= count($files) ?>)</button></li>
</ul>

<div class="tab-content">
    <!-- Tab 1: Overview, Medical History, Allergies & Notes -->
    <div class="tab-pane fade show active" id="tab-overview">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title">البيانات الشخصية</h5></div>
                    <p><strong>تاريخ الميلاد:</strong> <?= Security::e($patient['date_of_birth'] ?? '-') ?></p>
                    <p><strong>الهوية:</strong> <?= Security::e($patient['national_id'] ?? '-') ?></p>
                    <p><strong>العنوان:</strong> <?= Security::e($patient['address'] ?? '-') ?></p>
                    <p><strong>جهة الطوارئ:</strong> <?= Security::e($patient['emergency_contact_name'] ?? '-') ?> (<?= Security::e($patient['emergency_contact_phone'] ?? '-') ?>)</p>
                    <p class="mb-0"><strong>ملاحظات عامة:</strong> <?= Security::e($patient['medical_notes'] ?? 'لا توجد') ?></p>
                </div>

                <?php if ($canViewMedical && Session::can('patients.edit')): ?>
                    <div class="card">
                        <div class="card-header"><h5 class="card-title">إضافة مرض مزمن / حساسية</h5></div>
                        <form action="<?= route_url('patients/add_medical') ?>" method="POST" class="mb-3">
                            <?= $csrfField ?>
                            <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
                            <div class="input-group">
                                <input type="text" name="condition_name" class="form-control" placeholder="اسم المرض المزمن" required>
                                <button type="submit" class="btn btn-warning">إضافة</button>
                            </div>
                        </form>
                        <form action="<?= route_url('patients/add_allergy') ?>" method="POST">
                            <?= $csrfField ?>
                            <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
                            <div class="input-group">
                                <input type="text" name="allergy_type" class="form-control" placeholder="نوع الحساسية (مثل: البنسلين)" required>
                                <button type="submit" class="btn btn-danger">إضافة</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title">سجل الملاحظات</h5></div>
                    <?php if (Session::can('patients.edit')): ?>
                        <form action="<?= route_url('patients/add_note') ?>" method="POST" class="mb-4">
                            <?= $csrfField ?>
                            <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
                            <div class="row g-2">
                                <div class="col-md-8">
                                    <input type="text" name="content" class="form-control" placeholder="أضف ملاحظة جديدة حول المريض..." required>
                                </div>
                                <div class="col-md-2">
                                    <select name="note_type" class="form-select">
                                        <option value="general">عامة</option>
                                        <option value="clinical">سريرية</option>
                                        <option value="alert">تنبيه</option>
                                        <option value="billing">مالية</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">حفظ</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if (empty($notes)): ?>
                        <p class="text-muted text-center py-3">لا توجد ملاحظات مسجلة.</p>
                    <?php else: ?>
                        <?php foreach ($notes as $n): ?>
                            <div class="p-3 mb-2 rounded border border-secondary border-opacity-25">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="badge badge-info"><?= Security::e($n['note_type']) ?></span>
                                    <small class="text-muted"><?= Security::e($n['author_name'] ?? '') ?> - <?= Security::e($n['created_at']) ?></small>
                                </div>
                                <div><?= Security::e($n['content']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 2: Visits -->
    <?php if ($canViewMedical): ?>
        <div class="tab-pane fade" id="tab-visits">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">سجل الزيارات الطبية</h5>
                    <?php if (Session::can('medical.create')): ?>
                        <a href="<?= route_url('visits/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-sm btn-primary">+ زيارة جديدة</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($visits)): ?>
                    <p class="text-muted text-center py-4">لا توجد زيارات مسجلة.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>التاريخ</th><th>الطبيب</th><th>الشكوى الرئيسية</th><th>التشخيص</th><th>عرض</th></tr></thead>
                            <tbody>
                                <?php foreach ($visits as $v): ?>
                                    <tr>
                                        <td><?= Security::e($v['visit_date']) ?></td>
                                        <td><?= Security::e($v['doctor_name']) ?></td>
                                        <td><?= Security::e($v['chief_complaint']) ?></td>
                                        <td><?= Security::e($v['diagnosis_summary'] ?? '-') ?></td>
                                        <td><a href="<?= route_url('visits/show', ['id' => $v['id']]) ?>" class="btn btn-sm btn-outline">التفاصيل</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab 3: Treatment Plans & Teeth Summary -->
        <div class="tab-pane fade" id="tab-plans">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title">الخطط العلاجية</h5>
                    <?php if (Session::can('treatment_plans.create')): ?>
                        <a href="<?= route_url('treatment_plans/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-sm btn-primary">+ خطة علاجية</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($treatmentPlans)): ?>
                    <p class="text-muted text-center py-3">لا توجد خطط علاجية.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>العنوان</th><th>الطبيب</th><th>التكلفة التقديرية</th><th>الحالة</th><th>عرض</th></tr></thead>
                            <tbody>
                                <?php foreach ($treatmentPlans as $tp): ?>
                                    <tr>
                                        <td><?= Security::e($tp['title']) ?></td>
                                        <td><?= Security::e($tp['doctor_name']) ?></td>
                                        <td><?= number_format((float)$tp['estimated_cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                        <td><span class="badge badge-info"><?= Security::e($tp['status']) ?></span></td>
                                        <td><a href="<?= route_url('treatment_plans/show', ['id' => $tp['id']]) ?>" class="btn btn-sm btn-outline">التفاصيل</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">الحالات النشطة في مخطط الأسنان</h5>
                    <a href="<?= route_url('dental_chart', ['patient_id' => $patient['id']]) ?>" class="btn btn-sm btn-info text-white">فتح المخطط التفاعلي</a>
                </div>
                <?php if (empty($activeTeethConditions)): ?>
                    <p class="text-muted text-center py-3">جميع الأسنان سليمة أو غير مسجلة بعد.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>رقم السن (FDI)</th><th>السطح</th><th>الحالة</th><th>التشخيص</th><th>العلاج المقترح</th></tr></thead>
                            <tbody>
                                <?php foreach ($activeTeethConditions as $tc): ?>
                                    <tr>
                                        <td><strong>#<?= (int)$tc['tooth_number'] ?></strong></td>
                                        <td><?= Security::e($tc['surface']) ?></td>
                                        <td><span class="badge badge-warning"><?= Security::e($tc['condition_status']) ?></span></td>
                                        <td><?= Security::e($tc['diagnosis'] ?? '-') ?></td>
                                        <td><?= Security::e($tc['proposed_treatment'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab 4: Prescriptions -->
        <div class="tab-pane fade" id="tab-presc">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">الوصفات الطبية</h5>
                    <?php if (Session::can('prescriptions.create')): ?>
                        <a href="<?= route_url('prescriptions/create', ['patient_id' => $patient['id']]) ?>" class="btn btn-sm btn-primary">+ وصفة جديدة</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($prescriptions)): ?>
                    <p class="text-muted text-center py-3">لا توجد وصفات طبية مسجلة.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>الرمز</th><th>التاريخ</th><th>الطبيب</th><th>عدد الأدوية</th><th>عرض/طباعة</th></tr></thead>
                            <tbody>
                                <?php foreach ($prescriptions as $pr): ?>
                                    <tr>
                                        <td><code><?= Security::e($pr['prescription_code']) ?></code></td>
                                        <td><?= Security::e($pr['created_at']) ?></td>
                                        <td><?= Security::e($pr['doctor_name']) ?></td>
                                        <td><?= (int)$pr['items_count'] ?></td>
                                        <td><a href="<?= route_url('prescriptions/show', ['id' => $pr['id']]) ?>" class="btn btn-sm btn-outline">عرض</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tab 5: Appointments -->
    <div class="tab-pane fade" id="tab-apts">
        <div class="card">
            <div class="card-header"><h5 class="card-title">سجل المواعيد</h5></div>
            <?php if (empty($appointments)): ?>
                <p class="text-muted text-center py-3">لا توجد مواعيد.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>رقم الموعد</th><th>التاريخ</th><th>الوقت</th><th>الطبيب</th><th>السبب</th><th>الحالة</th></tr></thead>
                        <tbody>
                            <?php foreach ($appointments as $a): ?>
                                <tr>
                                    <td><code><?= Security::e($a['appointment_number']) ?></code></td>
                                    <td><?= Security::e($a['appointment_date']) ?></td>
                                    <td><?= Security::e(substr($a['start_time'], 0, 5)) ?></td>
                                    <td><?= Security::e($a['doctor_name']) ?></td>
                                    <td><?= Security::e($a['reason'] ?? '-') ?></td>
                                    <td><span class="badge badge-info"><?= Security::e($a['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 6: Billing -->
    <div class="tab-pane fade" id="tab-billing">
        <div class="card">
            <div class="card-header"><h5 class="card-title">الفواتير والمدفوعات</h5></div>
            <?php if (empty($invoices)): ?>
                <p class="text-muted text-center py-3">لا توجد فواتير صادرة لهذا المريض.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>الصافي</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th><th>عرض</th></tr></thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                                <tr>
                                    <td><code><?= Security::e($inv['invoice_number']) ?></code></td>
                                    <td><?= Security::e($inv['invoice_date']) ?></td>
                                    <td><?= number_format((float)$inv['net_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                    <td class="text-success"><?= number_format((float)$inv['paid_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                    <td class="text-danger"><?= number_format((float)$inv['remaining_amount'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                                    <td><span class="badge badge-info"><?= Security::e($inv['status']) ?></span></td>
                                    <td><a href="<?= route_url('invoices/show', ['id' => $inv['id']]) ?>" class="btn btn-sm btn-outline">التفاصيل</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 7: Files & X-Rays -->
    <div class="tab-pane fade" id="tab-files">
        <div class="card">
            <div class="card-header"><h5 class="card-title">الأشعة والملفات الطبية</h5></div>
            <?php if (Session::can('patients.edit')): ?>
                <form action="<?= route_url('documents/upload') ?>" method="POST" enctype="multipart/form-data" class="mb-4 p-3 border border-secondary border-opacity-25 rounded">
                    <?= $csrfField ?>
                    <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">اختر ملف (JPG, PNG, PDF - حد أقصى 15MB)</label>
                            <input type="file" name="document" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">وصف الأشعة أو المرفق</label>
                            <input type="text" name="description" class="form-control" placeholder="مثال: أشعة بانوراما فك علوي">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">📤 رفع آمن</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (empty($files)): ?>
                <p class="text-muted text-center py-3">لا توجد ملفات مرفوعة.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>اسم الملف</th><th>الوصف</th><th>الحجم</th><th>رفع بواسطة</th><th>التاريخ</th><th>معاينة/تحميل</th></tr></thead>
                        <tbody>
                            <?php foreach ($files as $f): ?>
                                <tr>
                                    <td><?= Security::e($f['original_name']) ?></td>
                                    <td><?= Security::e($f['description'] ?? '-') ?></td>
                                    <td><?= round($f['file_size'] / 1024, 1) ?> KB</td>
                                    <td><?= Security::e($f['uploader_name'] ?? '-') ?></td>
                                    <td><?= Security::e($f['created_at']) ?></td>
                                    <td>
                                        <a href="<?= route_url('documents/download', ['id' => $f['id']]) ?>" target="_blank" class="btn btn-sm btn-outline">👁️ فتح</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
