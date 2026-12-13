<?php
$statusLabels = [
    'healthy' => ['سليم', '#ffffff', 'status-healthy'],
    'caries' => ['تسوس', '#ef4444', 'status-caries'],
    'filled' => ['حشوة', '#3b82f6', 'status-filled'],
    'missing' => ['مفقود', '#94a3b8', 'status-missing'],
    'crown' => ['تاج / تلبيس', '#f59e0b', 'status-crown'],
    'root_canal' => ['علاج عصب', '#8b5cf6', 'status-root_canal'],
    'extraction' => ['يحتاج خلع', '#dc2626', 'status-extraction'],
    'implant' => ['زراعة سن', '#10b981', 'status-implant'],
    'bridge' => ['جسر', '#06b6d4', 'status-bridge'],
    'other' => ['حالة أخرى', '#ec4899', 'status-other']
];

$renderTooth = function (int $num, string $type) use ($chartData, $statusLabels) {
    $info = $chartData[$num]['main'] ?? null;
    $status = $info['condition_status'] ?? 'healthy';
    $statusClass = $statusLabels[$status][2] ?? 'status-healthy';
    $title = $statusLabels[$status][0] ?? 'سليم';
    $diag = htmlspecialchars($info['diagnosis'] ?? '', ENT_QUOTES, 'UTF-8');
    $treat = htmlspecialchars($info['proposed_treatment'] ?? '', ENT_QUOTES, 'UTF-8');
    $notes = htmlspecialchars($info['notes'] ?? '', ENT_QUOTES, 'UTF-8');
    $surface = htmlspecialchars($info['surface'] ?? 'all', ENT_QUOTES, 'UTF-8');

    return <<<HTML
    <div class="tooth-box" data-tooth="{$num}" data-type="{$type}" data-status="{$status}"
         data-surface="{$surface}" data-diagnosis="{$diag}" data-treatment="{$treat}" data-notes="{$notes}"
         title="سن {$num}: {$title}">
        <span class="tooth-number">{$num}</span>
        <svg class="tooth-svg" viewBox="0 0 40 50">
            <path class="{$statusClass}" stroke-width="2"
                  d="M10,8 C10,3 30,3 30,8 C33,12 34,20 30,26 C28,33 27,45 23,46 C20,46 21,34 20,34 C19,34 20,46 17,46 C13,45 12,33 10,26 C6,20 7,12 10,8 Z"/>
        </svg>
        <small style="font-size:0.65rem;" class="text-muted tooth-status-label">{$title}</small>
    </div>
HTML;
};
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🦷 مخطط الأسنان التفاعلي (Odontogram - FDI)</h3>
        <p class="text-muted mb-0">
            المريض: <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="fw-bold"><?= Security::e($patient['full_name']) ?></a>
            (<code><?= Security::e($patient['patient_number']) ?></code>)
        </p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline" id="togglePrimaryTeethBtn">إظهار / إخفاء الأسنان اللبنية</button>
        <a href="<?= route_url('patients/show', ['id' => $patient['id']]) ?>" class="btn btn-primary">العودة لملف المريض</a>
    </div>
</div>

<!-- Color Legend -->
<div class="card mb-3">
    <div class="d-flex flex-wrap gap-3 align-items-center">
        <strong>دليل الألوان:</strong>
        <?php foreach ($statusLabels as $key => $meta): ?>
            <span class="d-inline-flex align-items-center gap-1" style="font-size:0.85rem;">
                <span style="width:14px;height:14px;border-radius:3px;display:inline-block;background:<?= $meta[1] ?>;border:1px solid #475569;"></span>
                <?= $meta[0] ?>
            </span>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <!-- Permanent Teeth -->
        <div class="odontogram-wrapper mb-3">
            <h5 class="fw-bold mb-3">الأسنان الدائمة (Permanent Dentition)</h5>

            <div class="jaw-section">
                <div class="jaw-title">الفك العلوي (يمين المريض 18-11 | يسار المريض 21-28)</div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([18,17,16,15,14,13,12,11] as $t) echo $renderTooth($t, 'permanent'); ?>
                    </div>
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([21,22,23,24,25,26,27,28] as $t) echo $renderTooth($t, 'permanent'); ?>
                    </div>
                </div>
            </div>

            <hr class="border-secondary opacity-25">

            <div class="jaw-section mb-0">
                <div class="jaw-title">الفك السفلي (يمين المريض 48-41 | يسار المريض 31-38)</div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([48,47,46,45,44,43,42,41] as $t) echo $renderTooth($t, 'permanent'); ?>
                    </div>
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([31,32,33,34,35,36,37,38] as $t) echo $renderTooth($t, 'permanent'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Primary Teeth (Collapsible) -->
        <div class="odontogram-wrapper mb-3 d-none" id="primaryTeethSection">
            <h5 class="fw-bold mb-3">الأسنان اللبنية (Primary Dentition)</h5>
            <div class="jaw-section">
                <div class="jaw-title">الفك العلوي اللبني (55-51 | 61-65)</div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([55,54,53,52,51] as $t) echo $renderTooth($t, 'primary'); ?>
                    </div>
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([61,62,63,64,65] as $t) echo $renderTooth($t, 'primary'); ?>
                    </div>
                </div>
            </div>
            <div class="jaw-section mb-0">
                <div class="jaw-title">الفك السفلي اللبني (85-81 | 71-75)</div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([85,84,83,82,81] as $t) echo $renderTooth($t, 'primary'); ?>
                    </div>
                    <div class="teeth-quadrant flex-wrap justify-content-center">
                        <?php foreach ([71,72,73,74,75] as $t) echo $renderTooth($t, 'primary'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tooth Edit Panel -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">تحديث حالة السن <span id="selectedToothDisplay" class="text-info"></span></h5>
            </div>

            <form id="toothUpdateForm">
                <input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
                <input type="hidden" name="tooth_number" id="inputToothNumber" value="">
                <input type="hidden" name="tooth_type" id="inputToothType" value="permanent">

                <div class="alert alert-info py-2" id="selectPrompt">
                    <span>👆 اضغط على أي سن من المخطط لتحديث حالته.</span>
                </div>

                <div class="form-group">
                    <label class="form-label">السطح (Surface)</label>
                    <select name="surface" id="inputSurface" class="form-select">
                        <option value="all">السن بالكامل (Whole Tooth)</option>
                        <option value="occlusal">الإطباقي (Occlusal)</option>
                        <option value="mesial">الإنسي (Mesial)</option>
                        <option value="distal">الوحشي (Distal)</option>
                        <option value="buccal">الشدقي (Buccal)</option>
                        <option value="lingual">اللساني (Lingual)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">حالة السن</label>
                    <select name="condition_status" id="inputConditionStatus" class="form-select">
                        <?php foreach ($statusLabels as $key => $meta): ?>
                            <option value="<?= $key ?>"><?= $meta[0] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">التشخيص السريري</label>
                    <input type="text" name="diagnosis" id="inputDiagnosis" class="form-control" placeholder="مثال: تسوس عميق قريب من العصب">
                </div>

                <div class="form-group">
                    <label class="form-label">العلاج المقترح / المنفذ</label>
                    <select name="proposed_treatment" id="inputTreatment" class="form-select">
                        <option value="">-- اختياري / اختر خدمة --</option>
                        <?php foreach ($services as $srv): ?>
                            <option value="<?= Security::e($srv['name']) ?>"><?= Security::e($srv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">ملاحظات الطبيب</label>
                    <textarea name="notes" id="inputNotes" rows="2" class="form-control"></textarea>
                </div>

                <?php if (Session::can('dental_chart.update')): ?>
                    <button type="submit" class="btn btn-primary w-100" id="saveToothBtn" disabled>💾 حفظ وتوثيق حالة السن</button>
                <?php else: ?>
                    <div class="alert alert-warning py-2 mb-0">وضع العرض فقط (لا تملك صلاحية التعديل).</div>
                <?php endif; ?>
            </form>
            <div id="toothSaveFeedback" class="mt-3"></div>
        </div>
    </div>
</div>

<!-- Dental Chart History -->
<div class="card mt-3">
    <div class="card-header"><h5 class="card-title">📜 السجل التاريخي لتعديلات الأسنان</h5></div>
    <?php if (empty($history)): ?>
        <p class="text-muted text-center py-3">لا يوجد سجل تاريخي مسجل بعد.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>التاريخ</th><th>السن</th><th>الحالة</th><th>الإجراء</th><th>الملاحظات</th><th>بواسطة</th></tr></thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= Security::e($h['created_at']) ?></td>
                            <td><strong>#<?= (int)$h['tooth_number'] ?></strong></td>
                            <td><span class="badge badge-info"><?= Security::e($statusLabels[$h['condition_status']][0] ?? $h['condition_status']) ?></span></td>
                            <td><?= Security::e($h['procedure_performed'] ?? '-') ?></td>
                            <td><?= Security::e($h['notes'] ?? '-') ?></td>
                            <td><?= Security::e($h['author_name'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusLabelsMap = <?= json_encode(array_map(fn($m) => ['label' => $m[0], 'cls' => $m[2]], $statusLabels), JSON_UNESCAPED_UNICODE) ?>;
    const toggleBtn = document.getElementById('togglePrimaryTeethBtn');
    const primarySection = document.getElementById('primaryTeethSection');
    if (toggleBtn && primarySection) {
        toggleBtn.addEventListener('click', () => primarySection.classList.toggle('d-none'));
    }

    let selectedBox = null;
    const form = document.getElementById('toothUpdateForm');
    const saveBtn = document.getElementById('saveToothBtn');
    const feedback = document.getElementById('toothSaveFeedback');

    document.querySelectorAll('.tooth-box').forEach(box => {
        box.addEventListener('click', function () {
            if (selectedBox) selectedBox.classList.remove('selected');
            selectedBox = this;
            this.classList.add('selected');

            document.getElementById('selectPrompt').classList.add('d-none');
            document.getElementById('selectedToothDisplay').textContent = '#' + this.dataset.tooth;
            document.getElementById('inputToothNumber').value = this.dataset.tooth;
            document.getElementById('inputToothType').value = this.dataset.type;
            document.getElementById('inputSurface').value = this.dataset.surface || 'all';
            document.getElementById('inputConditionStatus').value = this.dataset.status || 'healthy';
            document.getElementById('inputDiagnosis').value = this.dataset.diagnosis || '';
            document.getElementById('inputTreatment').value = this.dataset.treatment || '';
            document.getElementById('inputNotes').value = this.dataset.notes || '';
            if (saveBtn) saveBtn.disabled = false;
        });
    });

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!document.getElementById('inputToothNumber').value) return;

            if (saveBtn) saveBtn.disabled = true;
            feedback.innerHTML = '<div class="alert alert-info py-2">جاري الحفظ...</div>';

            try {
                const formData = new FormData(form);
                const res = await postWithCsrf('<?= route_url('dental_chart/update') ?>', formData);
                if (res.success) {
                    feedback.innerHTML = '<div class="alert alert-success py-2">' + res.message + '</div>';
                    if (selectedBox) {
                        const newStatus = formData.get('condition_status');
                        const meta = statusLabelsMap[newStatus] || { label: newStatus, cls: 'status-healthy' };
                        selectedBox.dataset.status = newStatus;
                        selectedBox.dataset.diagnosis = formData.get('diagnosis');
                        selectedBox.dataset.treatment = formData.get('proposed_treatment');
                        selectedBox.dataset.notes = formData.get('notes');
                        selectedBox.dataset.surface = formData.get('surface');
                        const path = selectedBox.querySelector('svg path');
                        if (path) path.setAttribute('class', meta.cls);
                        const lbl = selectedBox.querySelector('.tooth-status-label');
                        if (lbl) lbl.textContent = meta.label;
                    }
                } else {
                    feedback.innerHTML = '<div class="alert alert-danger py-2">' + (res.message || 'خطأ غير متوقع') + '</div>';
                }
            } catch (err) {
                feedback.innerHTML = '<div class="alert alert-danger py-2">تعذر الاتصال بالخادم.</div>';
            } finally {
                if (saveBtn) saveBtn.disabled = false;
            }
        });
    }
});
</script>
