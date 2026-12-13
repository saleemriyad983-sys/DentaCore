<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">➕ تسجيل مريض جديد</h3>
    <a href="<?= route_url('patients') ?>" class="btn btn-outline">العودة لقائمة المرضى</a>
</div>

<div class="card">
    <form action="<?= route_url('patients/store') ?>" method="POST">
        <?= $csrfField ?>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الاسم الرباعي الكامل <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required placeholder="مثال: محمد أحمد علي">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">الجنس <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select" required>
                        <option value="male">ذكر</option>
                        <option value="female">أنثى</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">تاريخ الميلاد</label>
                    <input type="date" name="date_of_birth" class="form-control">
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">رقم الهاتف / الجوال <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" required placeholder="0599000000">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">رقم الهوية الوطنية</label>
                    <input type="text" name="national_id" class="form-control" placeholder="اختياري">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label class="form-label">فصيلة الدم</label>
                    <select name="blood_group" class="form-select">
                        <option value="">غير معروف</option>
                        <option value="A+">A+</option><option value="A-">A-</option>
                        <option value="B+">B+</option><option value="B-">B-</option>
                        <option value="O+">O+</option><option value="O-">O-</option>
                        <option value="AB+">AB+</option><option value="AB-">AB-</option>
                    </select>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control" placeholder="المدينة / الحي / الشارع">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">اسم جهة اتصال الطوارئ</label>
                    <input type="text" name="emergency_contact_name" class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label class="form-label">هاتف الطوارئ</label>
                    <input type="text" name="emergency_contact_phone" class="form-control">
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الأمراض المزمنة (اختيار متعدد إن وجد)</label>
                    <div class="d-flex flex-wrap gap-3">
                        <label><input type="checkbox" name="chronic_diseases[]" value="السكري"> السكري</label>
                        <label><input type="checkbox" name="chronic_diseases[]" value="ضغط الدم"> ضغط الدم</label>
                        <label><input type="checkbox" name="chronic_diseases[]" value="أمراض القلب"> أمراض القلب</label>
                        <label><input type="checkbox" name="chronic_diseases[]" value="سيولة الدم"> سيولة الدم</label>
                        <label><input type="checkbox" name="chronic_diseases[]" value="الربو"> الربو</label>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الحساسية المعروفة</label>
                    <div class="d-flex flex-wrap gap-3">
                        <label><input type="checkbox" name="allergies[]" value="البنسلين"> البنسلين</label>
                        <label><input type="checkbox" name="allergies[]" value="التخدير الموضعي"> التخدير الموضعي</label>
                        <label><input type="checkbox" name="allergies[]" value="اللاتكس"> اللاتكس</label>
                        <label><input type="checkbox" name="allergies[]" value="المسكنات"> المسكنات</label>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="form-group">
                    <label class="form-label">ملاحظات طبية عامة</label>
                    <textarea name="medical_notes" rows="3" class="form-control" placeholder="أي ملاحظات أو تنبيهات هامة..."></textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="<?= route_url('patients') ?>" class="btn btn-outline">إلغاء</a>
            <button type="submit" class="btn btn-primary px-4">💾 حفظ ملف المريض</button>
        </div>
    </form>
</div>
