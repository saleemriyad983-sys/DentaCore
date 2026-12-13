<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">📅 حجز موعد جديد</h3>
    <a href="<?= route_url('appointments') ?>" class="btn btn-outline">العودة لجدول المواعيد</a>
</div>

<div class="card">
    <form action="<?= route_url('appointments/store') ?>" method="POST">
        <?= $csrfField ?>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">المريض <span class="text-danger">*</span></label>
                    <select name="patient_id" class="form-select" required>
                        <option value="">-- اختر المريض --</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= ($selectedPatient && (int)$selectedPatient['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= Security::e($p['full_name']) ?> (<?= Security::e($p['patient_number']) ?> - <?= Security::e($p['phone']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الطبيب المعالج <span class="text-danger">*</span></label>
                    <select name="doctor_id" class="form-select" required>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= (int)$doc['id'] ?>">
                                <?= Security::e($doc['full_name']) ?> (<?= Security::e($doc['specialization']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">تاريخ الموعد <span class="text-danger">*</span></label>
                    <input type="date" name="appointment_date" class="form-control" required value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>">
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">وقت البداية <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" class="form-control" required value="09:00">
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">مدة الجلسة (بالدقائق)</label>
                    <select name="duration_minutes" class="form-select">
                        <option value="15">15 دقيقة</option>
                        <option value="30" selected>30 دقيقة</option>
                        <option value="45">45 دقيقة</option>
                        <option value="60">60 دقيقة</option>
                        <option value="90">90 دقيقة</option>
                    </select>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">سبب الزيارة</label>
                    <input type="text" name="reason" class="form-control" placeholder="مثال: كشف ألم سن، حشوة، تنظيف...">
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">ملاحظات إضافية</label>
                    <input type="text" name="notes" class="form-control" placeholder="أي ملاحظات للاستقبال أو الطبيب">
                </div>
            </div>
        </div>

        <div class="alert alert-info mt-2">
            <span>ℹ️ يقوم النظام تلقائياً بالتحقق من عدم وجود تعارض في جدول الطبيب لنفس الفترة الزمنية.</span>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="<?= route_url('appointments') ?>" class="btn btn-outline">إلغاء</a>
            <button type="submit" class="btn btn-primary px-4">💾 تأكيد وحجز الموعد</button>
        </div>
    </form>
</div>
