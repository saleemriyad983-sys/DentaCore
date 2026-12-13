<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <h3 class="fw-bold mb-0">💊 الوصفة الطبية <?= Security::e($prescription['prescription_code']) ?></h3>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()">🖨️ طباعة الوصفة</button>
        <a href="<?= route_url('prescriptions') ?>" class="btn btn-outline">العودة</a>
    </div>
</div>

<div class="card p-4 mx-auto" style="max-width: 820px;">
    <!-- Print Header -->
    <div class="d-flex justify-content-between align-items-start pb-3 mb-3 border-bottom border-secondary border-opacity-25">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--accent-primary);">🦷 <?= Security::e($clinic['clinic_name'] ?? 'DENTAL PRO') ?></h4>
            <div class="text-muted small"><?= Security::e($clinic['clinic_address'] ?? '') ?></div>
            <div class="text-muted small">هاتف: <?= Security::e($clinic['clinic_phone'] ?? '') ?> | جوال: <?= Security::e($clinic['clinic_mobile'] ?? '') ?></div>
        </div>
        <div class="text-start">
            <div class="fw-bold">د. <?= Security::e($prescription['doctor_name']) ?></div>
            <div class="text-muted small"><?= Security::e($prescription['specialization'] ?? '') ?></div>
            <div class="text-muted small">ترخيص: <?= Security::e($prescription['license_number'] ?? '') ?></div>
        </div>
    </div>

    <div class="row g-2 mb-4 p-2 rounded border border-secondary border-opacity-25">
        <div class="col-md-5"><strong>اسم المريض:</strong> <?= Security::e($prescription['patient_name']) ?></div>
        <div class="col-md-3"><strong>رقم الملف:</strong> <code><?= Security::e($prescription['patient_number']) ?></code></div>
        <div class="col-md-4"><strong>التاريخ:</strong> <?= Security::e(substr($prescription['created_at'], 0, 10)) ?></div>
    </div>

    <h5 class="fw-bold mb-3">℞ العلاج الموصوف:</h5>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الدواء</th>
                    <th>التركيز</th>
                    <th>الشكل</th>
                    <th>التكرار</th>
                    <th>المدة</th>
                    <th>التعليمات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="fw-bold"><?= Security::e($item['medicine_name']) ?></td>
                        <td><?= Security::e($item['dosage']) ?></td>
                        <td><?= Security::e($item['form']) ?></td>
                        <td><?= Security::e($item['frequency']) ?></td>
                        <td><?= Security::e($item['duration']) ?></td>
                        <td><?= Security::e($item['instructions'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($prescription['doctor_notes'])): ?>
        <div class="mt-3 p-3 rounded border border-secondary border-opacity-25">
            <strong>ملاحظات الطبيب:</strong>
            <p class="mb-0 mt-1"><?= nl2br(Security::e($prescription['doctor_notes'])) ?></p>
        </div>
    <?php endif; ?>

    <div class="mt-5 pt-3 d-flex justify-content-between align-items-center">
        <small class="text-muted">رمز الوصفة: <?= Security::e($prescription['prescription_code']) ?></small>
        <div class="text-center">
            <div class="border-top border-secondary pt-2 px-4">توقيع وختم الطبيب</div>
        </div>
    </div>
</div>
