<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">✏️ تعديل بيانات المريض: <?= Security::e($patient['full_name']) ?></h3>
    <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="btn btn-outline">العودة للملف</a>
</div>

<div class="card">
    <form action="<?= route_url('patients/update') ?>" method="POST">
        <?= $csrfField ?>
        <input type="hidden" name="id" value="<?= (int)$patient['id'] ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required value="<?= Security::e($patient['full_name']) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">الجنس</label>
                    <select name="gender" class="form-select">
                        <option value="male" <?= $patient['gender'] === 'male' ? 'selected' : '' ?>>ذكر</option>
                        <option value="female" <?= $patient['gender'] === 'female' ? 'selected' : '' ?>>أنثى</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">تاريخ الميلاد</label>
                    <input type="date" name="date_of_birth" class="form-control" value="<?= Security::e($patient['date_of_birth'] ?? '') ?>">
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">رقم الهاتف <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" required value="<?= Security::e($patient['phone']) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">رقم الهوية</label>
                    <input type="text" name="national_id" class="form-control" value="<?= Security::e($patient['national_id'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">فصيلة الدم</label>
                    <input type="text" name="blood_group" class="form-control" value="<?= Security::e($patient['blood_group'] ?? '') ?>">
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control" value="<?= Security::e($patient['address'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">جهة اتصال الطوارئ</label>
                    <input type="text" name="emergency_contact_name" class="form-control" value="<?= Security::e($patient['emergency_contact_name'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">هاتف الطوارئ</label>
                    <input type="text" name="emergency_contact_phone" class="form-control" value="<?= Security::e($patient['emergency_contact_phone'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $patient['status'] === 'active' ? 'selected' : '' ?>>نشط</option>
                        <option value="archived" <?= $patient['status'] === 'archived' ? 'selected' : '' ?>>مؤرشف</option>
                    </select>
                </div>
            </div>

            <div class="col-12">
                <div class="form-group">
                    <label class="form-label">ملاحظات طبية</label>
                    <textarea name="medical_notes" rows="3" class="form-control"><?= Security::e($patient['medical_notes'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="btn btn-outline">إلغاء</a>
            <button type="submit" class="btn btn-primary px-4">💾 حفظ التعديلات</button>
        </div>
    </form>
</div>
