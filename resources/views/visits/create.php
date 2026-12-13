<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">🩺 تسجيل زيارة سريرية جديدة</h3>
        <p class="text-muted mb-0">المريض: <strong><?= Security::e($patient['full_name']) ?></strong> (<code><?= Security::e($patient['patient_number']) ?></code>)</p>
    </div>
    <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="btn btn-outline">العودة لملف المريض</a>
</div>

<div class="card">
    <form action="<?= route_url('visits/store') ?>" method="POST">
        <?= $csrfField ?>
        <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
        <input type="hidden" name="appointment_id" value="<?= (int)$appointmentId ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الطبيب الفاحص <span class="text-danger">*</span></label>
                    <select name="doctor_id" class="form-select" required>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= (int)$doc['id'] ?>"><?= Security::e($doc['full_name']) ?> - <?= Security::e($doc['specialization']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الشكوى الرئيسية (Chief Complaint) <span class="text-danger">*</span></label>
                    <input type="text" name="chief_complaint" class="form-control" required placeholder="مثال: ألم حاد في الضرس السفلي الأيمن عند شرب البارد">
                </div>
            </div>

            <div class="col-12">
                <div class="p-3 rounded border border-secondary border-opacity-25 mb-2">
                    <h6 class="fw-bold mb-3">العلامات الحيوية (اختياري)</h6>
                    <div class="row g-2">
                        <div class="col-md-2">
                            <label class="form-label">الضغط الانقباضي</label>
                            <input type="number" name="bp_systolic" class="form-control" placeholder="120">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الضغط الانبساطي</label>
                            <input type="number" name="bp_diastolic" class="form-control" placeholder="80">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">النبض (bpm)</label>
                            <input type="number" name="heart_rate" class="form-control" placeholder="72">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">الحرارة (°C)</label>
                            <input type="number" step="0.1" name="temperature" class="form-control" placeholder="37.0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">سكر الدم (mg/dL)</label>
                            <input type="number" name="blood_sugar" class="form-control" placeholder="100">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">الفحص السريري (Clinical Examination)</label>
                    <textarea name="clinical_examination" rows="4" class="form-control" placeholder="نتائج الفحص السريري والأشعة..."></textarea>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">التشخيص المعتمد (Diagnosis)</label>
                    <textarea name="diagnosis_summary" rows="4" class="form-control" placeholder="التشخيص الطبي للحالة..."></textarea>
                </div>
            </div>

            <div class="col-12">
                <div class="form-group">
                    <label class="form-label">ملاحظات الطبيب والإجراءات المنفذة</label>
                    <textarea name="doctor_notes" rows="3" class="form-control" placeholder="تفاصيل الجلسة والإجراءات التي تمت وتوصيات المتابعة..."></textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="btn btn-outline">إلغاء</a>
            <button type="submit" class="btn btn-primary px-4">💾 حفظ السجل الطبي للزيارة</button>
        </div>
    </form>
</div>
