<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">👥 إدارة المرضى</h3>
        <p class="text-muted mb-0">البحث، استعراض الملفات الطبية، وإدارة بيانات المرضى</p>
    </div>
    <?php if (Session::can('patients.create')): ?>
        <a href="<?= route_url('patients/create') ?>" class="btn btn-primary">+ تسجيل مريض جديد</a>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <form action="<?= route_url('patients') ?>" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="patients">
        <div class="col-md-6">
            <label class="form-label">بحث بالاسم، الهاتف، رقم الملف، أو الهوية</label>
            <input type="text" name="search" class="form-control" value="<?= Security::e($search) ?>" placeholder="اكتب اسم المريض أو رقم هاتفه...">
        </div>
        <div class="col-md-3">
            <label class="form-label">حالة الملف</label>
            <select name="status" class="form-select">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>النشطون فقط</option>
                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>المؤرشفون</option>
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>الكل</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">🔍 بحث</button>
            <a href="<?= route_url('patients') ?>" class="btn btn-outline">إعادة ضبط</a>
        </div>
    </form>
</div>

<div class="card">
    <?php if (empty($patients)): ?>
        <div class="text-center py-5 text-muted">
            <div style="font-size: 48px;">📂</div>
            <p class="mt-2">لا توجد سجلات مرضى مطابقة لبحثك.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم الملف</th>
                        <th>اسم المريض</th>
                        <th>الجنس</th>
                        <th>رقم الهاتف</th>
                        <th>عدد الزيارات</th>
                        <th>الرصيد المستحق</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td><code><?= Security::e($p['patient_number']) ?></code></td>
                            <td>
                                <a href="<?= route_url('patients/show', ['id' => $p['id']]) ?>" class="fw-bold text-decoration-none">
                                    <?= Security::e($p['full_name']) ?>
                                </a>
                            </td>
                            <td><?= $p['gender'] === 'male' ? 'ذكر' : 'أنثى' ?></td>
                            <td dir="ltr" class="text-end"><?= Security::e($p['phone']) ?></td>
                            <td><span class="badge badge-info"><?= (int)$p['visits_count'] ?></span></td>
                            <td>
                                <?php $debt = (float)$p['outstanding_balance']; ?>
                                <span class="fw-bold <?= $debt > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= number_format($debt, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>">
                                    <?= $p['status'] === 'active' ? 'نشط' : 'مؤرشف' ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= route_url('patients/show', ['id' => $p['id']]) ?>" class="btn btn-sm btn-primary">الملف</a>
                                    <?php if (Session::can('dental_chart.view')): ?>
                                        <a href="<?= route_url('dental_chart', ['patient_id' => $p['id']]) ?>" class="btn btn-sm btn-outline">الأسنان</a>
                                    <?php endif; ?>
                                    <?php if (Session::can('patients.edit')): ?>
                                        <a href="<?= route_url('patients/edit', ['id' => $p['id']]) ?>" class="btn btn-sm btn-outline">تعديل</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
