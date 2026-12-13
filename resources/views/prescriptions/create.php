<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">💊 كتابة وصفة طبية جديدة</h3>
    <a href="<?= route_url('prescriptions') ?>" class="btn btn-outline">العودة للوصفات</a>
</div>

<div class="card">
    <form action="<?= route_url('prescriptions/store') ?>" method="POST">
        <?= $csrfField ?>
        <input type="hidden" name="visit_id" value="<?= (int)$visitId ?>">

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">المريض <span class="text-danger">*</span></label>
                <select name="patient_id" class="form-select" required>
                    <option value="">-- اختر المريض --</option>
                    <?php foreach ($patients as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= ($selectedPatient && (int)$selectedPatient['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= Security::e($p['full_name']) ?> (<?= Security::e($p['patient_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">الطبيب الموصي <span class="text-danger">*</span></label>
                <select name="doctor_id" class="form-select" required>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= (int)$doc['id'] ?>"><?= Security::e($doc['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <hr class="border-secondary opacity-25">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">الأدوية والجرعات (يسجلها الطبيب يدوياً)</h5>
            <button type="button" class="btn btn-sm btn-outline" id="addMedRowBtn">+ إضافة دواء</button>
        </div>

        <div id="medRowsContainer"></div>

        <div class="form-group mt-3">
            <label class="form-label">تعليمات وإرشادات إضافية للمريض</label>
            <textarea name="doctor_notes" rows="2" class="form-control" placeholder="تعليمات الطبيب..."></textarea>
        </div>

        <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary px-4">💾 اعتماد وحفظ الوصفة</button>
        </div>
    </form>
</div>

<script>
let medIdx = 0;
function addMedRow() {
    const container = document.getElementById('medRowsContainer');
    const idx = medIdx++;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-end mb-2 p-2 rounded border border-secondary border-opacity-25';
    row.innerHTML = `
        <div class="col-md-3">
            <label class="form-label">اسم الدواء <span class="text-danger">*</span></label>
            <input type="text" name="items[${idx}][medicine_name]" class="form-control" required placeholder="مثال: Amoxicillin">
        </div>
        <div class="col-md-2">
            <label class="form-label">التركيز / الجرعة</label>
            <input type="text" name="items[${idx}][dosage]" class="form-control" value="500mg">
        </div>
        <div class="col-md-2">
            <label class="form-label">الشكل</label>
            <select name="items[${idx}][form]" class="form-select">
                <option value="أقراص">أقراص</option>
                <option value="كبسولات">كبسولات</option>
                <option value="شراب">شراب</option>
                <option value="غسول فم">غسول فم</option>
                <option value="جل موضعي">جل موضعي</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">التكرار</label>
            <input type="text" name="items[${idx}][frequency]" class="form-control" value="كل 8 ساعات">
        </div>
        <div class="col-md-2">
            <label class="form-label">المدة</label>
            <input type="text" name="items[${idx}][duration]" class="form-control" value="5 أيام">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-danger btn-sm w-100 remove-med-btn">✕</button>
        </div>
        <div class="col-12 mt-1">
            <input type="text" name="items[${idx}][instructions]" class="form-control form-control-sm" value="بعد الأكل" placeholder="تعليمات الاستخدام">
        </div>
    `;
    container.appendChild(row);
    row.querySelector('.remove-med-btn').addEventListener('click', () => row.remove());
}
document.getElementById('addMedRowBtn').addEventListener('click', addMedRow);
addMedRow();
</script>
