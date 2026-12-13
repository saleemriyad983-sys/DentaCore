<?php
$labStatusMap = [
    'pending' => ['قيد التجهيز', 'warning'],
    'sent' => ['مرسل للمختبر', 'info'],
    'in_progress' => ['تحت التصنيع', 'primary'],
    'ready' => ['جاهز للاستلام', 'success'],
    'delivered' => ['تم التسليم للمريض', 'secondary']
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🔬 مختبر الأسنان (Dental Lab)</h3>
        <p class="text-muted mb-0">متابعة طلبات التركيبات السنية وتدرجات الألوان ومواعيد التسليم</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline" data-bs-toggle="modal" data-bs-target="#addLabModal">+ تسجيل مختبر</button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLabOrderModal">+ طلب مختبر جديد</button>
    </div>
</div>

<!-- Status Filter -->
<div class="card mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <strong>الحالة:</strong>
        <a href="<?= route_url('lab') ?>" class="btn btn-sm <?= $selectedStatus === 'all' ? 'btn-primary' : 'btn-outline' ?>">الكل</a>
        <?php foreach ($labStatusMap as $k => $info): ?>
            <a href="<?= route_url('lab', ['status' => $k]) ?>" class="btn btn-sm <?= $selectedStatus === $k ? 'btn-primary' : 'btn-outline' ?>">
                <?= $info[0] ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">لا توجد طلبات مختبر مسجلة.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>المريض</th>
                        <th>المختبر</th>
                        <th>نوع العمل</th>
                        <th>الأسنان / اللون</th>
                        <th>تاريخ التسليم المتوقع</th>
                        <th>التكلفة</th>
                        <th>الحالة</th>
                        <th>تحديث</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <?php $st = $labStatusMap[$ord['status']] ?? [$ord['status'], 'secondary']; ?>
                        <tr>
                            <td class="fw-bold"><?= Security::e($ord['patient_name']) ?></td>
                            <td><?= Security::e($ord['lab_name']) ?></td>
                            <td><?= Security::e($ord['work_type']) ?></td>
                            <td>
                                <?= Security::e($ord['tooth_numbers'] ?? '-') ?>
                                <?php if (!empty($ord['shade'])): ?>
                                    <span class="badge badge-info"><?= Security::e($ord['shade']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= Security::e($ord['delivery_due_date']) ?></td>
                            <td><?= number_format((float)$ord['cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td><span class="badge badge-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                            <td>
                                <form action="<?= route_url('lab/status') ?>" method="POST" class="d-flex gap-1">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:auto;">
                                        <?php foreach ($labStatusMap as $k => $info): ?>
                                            <option value="<?= $k ?>" <?= $ord['status'] === $k ? 'selected' : '' ?>><?= $info[0] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">حفظ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add Lab Modal -->
<div class="modal fade" id="addLabModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= route_url('lab/store_lab') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">تسجيل مختبر أسنان متعاقد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">اسم المختبر <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">رقم الهاتف <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">اسم الفني المسؤول</label>
                    <input type="text" name="contact_person" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ المختبر</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Lab Order Modal -->
<div class="modal fade" id="addLabOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?= route_url('lab/store_order') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">إرسال طلب تصنيع للمختبر</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label">المختبر <span class="text-danger">*</span></label>
                        <select name="lab_id" class="form-select" required>
                            <?php if (empty($labs)): ?>
                                <option value="">يرجى تسجيل مختبر أولاً</option>
                            <?php else: ?>
                                <?php foreach ($labs as $l): ?>
                                    <option value="<?= (int)$l['id'] ?>"><?= Security::e($l['name']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">المريض <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">-- اختر المريض --</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= (int)$p['id'] ?>"><?= Security::e($p['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">الطبيب <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int)$doc['id'] ?>"><?= Security::e($doc['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">نوع العمل (مثال: تاج زيركون) <span class="text-danger">*</span></label>
                        <input type="text" name="work_type" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">أرقام الأسنان</label>
                        <input type="text" name="tooth_numbers" class="form-control" placeholder="11, 12">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">تدرج اللون (Shade)</label>
                        <input type="text" name="shade" class="form-control" placeholder="A2">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">تاريخ الإرسال</label>
                        <input type="date" name="sent_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">موعد التسليم المتوقع</label>
                        <input type="date" name="delivery_due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+5 days')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">التكلفة (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" step="0.01" name="cost" class="form-control" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label">ملاحظات للمختبر</label>
                        <textarea name="notes" rows="2" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">إرسال الطلب</button>
            </div>
        </form>
    </div>
</div>
