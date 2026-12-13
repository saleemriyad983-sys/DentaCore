<?php
$statusMap = [
    'pending' => ['قيد الانتظار', 'warning'],
    'confirmed' => ['مؤكد', 'info'],
    'checked_in' => ['حاضر بالعيادة', 'success'],
    'completed' => ['مكتمل', 'success'],
    'cancelled' => ['ملغى', 'danger'],
    'no_show' => ['لم يحضر', 'secondary']
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📅 جدول المواعيد</h3>
        <p class="text-muted mb-0">تنظيم مواعيد العيادة، الحضور، ومنع تعارض الأوقات</p>
    </div>
    <?php if (Session::can('appointments.create')): ?>
        <a href="<?= route_url('appointments/create') ?>" class="btn btn-primary">+ حجز موعد جديد</a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card mb-4">
    <form action="<?= route_url('appointments') ?>" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="appointments">
        <div class="col-md-3">
            <label class="form-label">التاريخ</label>
            <input type="date" name="date" class="form-control" value="<?= Security::e($selectedDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">الحالة</label>
            <select name="status" class="form-select">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>جميع الحالات</option>
                <?php foreach ($statusMap as $key => $info): ?>
                    <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $info[0] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">الطبيب</label>
            <select name="doctor_id" class="form-select">
                <option value="0">الكل</option>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?= (int)$doc['id'] ?>" <?= (int)$doctorId === (int)$doc['id'] ? 'selected' : '' ?>>
                        <?= Security::e($doc['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">عرض</button>
            <a href="<?= route_url('appointments', ['date' => date('Y-m-d')]) ?>" class="btn btn-outline">اليوم</a>
        </div>
    </form>
</div>

<!-- Day Summary Badges -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($statusMap as $k => $info): ?>
        <span class="badge badge-<?= $info[1] ?> p-2">
            <?= $info[0] ?>: <?= (int)($statusCounts[$k] ?? 0) ?>
        </span>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if (empty($appointments)): ?>
        <div class="text-center py-5 text-muted">
            <div style="font-size: 48px;">🗓️</div>
            <p class="mt-2">لا توجد مواعيد مسجلة في هذا التاريخ.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم الموعد</th>
                        <th>الوقت</th>
                        <th>المريض</th>
                        <th>الهاتف</th>
                        <th>الطبيب</th>
                        <th>سبب الزيارة</th>
                        <th>الحالة</th>
                        <th>إجراءات سريعة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $apt): ?>
                        <?php $st = $statusMap[$apt['status']] ?? [$apt['status'], 'secondary']; ?>
                        <tr>
                            <td><code><?= Security::e($apt['appointment_number']) ?></code></td>
                            <td>
                                <strong><?= Security::e(substr($apt['start_time'], 0, 5)) ?></strong>
                                <small class="text-muted">(<?= (int)$apt['duration_minutes'] ?> د)</small>
                            </td>
                            <td>
                                <a href="<?= route_url('patients/show', ['id' => $apt['patient_id']]) ?>" class="fw-bold text-decoration-none">
                                    <?= Security::e($apt['patient_name']) ?>
                                </a>
                            </td>
                            <td dir="ltr" class="text-end"><?= Security::e($apt['patient_phone']) ?></td>
                            <td><?= Security::e($apt['doctor_name']) ?></td>
                            <td><?= Security::e($apt['reason'] ?? '-') ?></td>
                            <td><span class="badge badge-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php if (Session::can('appointments.status') && !in_array($apt['status'], ['completed', 'cancelled'], true)): ?>
                                        <form action="<?= route_url('appointments/status') ?>" method="POST" class="d-inline">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="appointment_id" value="<?= (int)$apt['id'] ?>">
                                            <?php if ($apt['status'] === 'pending'): ?>
                                                <button type="submit" name="new_status" value="confirmed" class="btn btn-sm btn-outline">تأكيد</button>
                                            <?php endif; ?>
                                            <?php if (in_array($apt['status'], ['pending', 'confirmed'], true)): ?>
                                                <button type="submit" name="new_status" value="checked_in" class="btn btn-sm btn-success">حضور</button>
                                            <?php endif; ?>
                                            <button type="submit" name="new_status" value="cancelled" class="btn btn-sm btn-danger" onclick="return confirm('تأكيد إلغاء الموعد؟')">إلغاء</button>
                                            <button type="submit" name="new_status" value="no_show" class="btn btn-sm btn-secondary">غائب</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (Session::can('medical.create') && in_array($apt['status'], ['checked_in', 'confirmed', 'pending'], true)): ?>
                                        <a href="<?= route_url('visits/create', ['patient_id' => $apt['patient_id'], 'appointment_id' => $apt['id']]) ?>" class="btn btn-sm btn-primary">بدء زيارة</a>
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
