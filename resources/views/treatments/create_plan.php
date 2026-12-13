<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">➕ إنشاء خطة علاجية جديدة</h3>
    <a href="<?= route_url('treatment_plans') ?>" class="btn btn-outline">العودة للخطط</a>
</div>

<div class="card">
    <form action="<?= route_url('treatment_plans/store') ?>" method="POST">
        <?= $csrfField ?>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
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
            <div class="col-md-4">
                <label class="form-label">الطبيب المعالج <span class="text-danger">*</span></label>
                <select name="doctor_id" class="form-select" required>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= (int)$doc['id'] ?>"><?= Security::e($doc['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">تاريخ البدء المتوقع</label>
                <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label">عنوان الخطة العلاجية <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" required placeholder="مثال: تأهيل الفك العلوي وعلاج عصب الضرس 16">
            </div>
            <div class="col-md-4">
                <label class="form-label">ملاحظات عامة</label>
                <input type="text" name="notes" class="form-control">
            </div>
        </div>

        <hr class="border-secondary opacity-25">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">بنود الخطة العلاجية</h5>
            <button type="button" class="btn btn-sm btn-outline" id="addPlanItemBtn">+ إضافة بند علاجي</button>
        </div>

        <div id="planItemsContainer"></div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top border-secondary border-opacity-25">
            <h5 class="mb-0">التكلفة التقديرية الإجمالية: <strong id="planEstimatedTotal" class="text-success">0.00</strong> <?= DEFAULT_CURRENCY_SYMBOL ?></h5>
            <button type="submit" class="btn btn-primary px-4">💾 حفظ الخطة العلاجية</button>
        </div>
    </form>
</div>

<script>
const planServices = <?= json_encode($services, JSON_UNESCAPED_UNICODE) ?>;
let planItemIdx = 0;

function addPlanRow() {
    const container = document.getElementById('planItemsContainer');
    const idx = planItemIdx++;
    const options = planServices.map(s => `<option value="${s.id}" data-price="${s.default_price}">${s.name} (${s.default_price} ₪)</option>`).join('');

    const row = document.createElement('div');
    row.className = 'row g-2 align-items-end mb-2 p-2 rounded border border-secondary border-opacity-25 plan-item-row';
    row.innerHTML = `
        <div class="col-md-4">
            <label class="form-label">الخدمة</label>
            <select name="items[${idx}][service_id]" class="form-select srv-select" required>
                <option value="">-- اختر الخدمة --</option>
                ${options}
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">رقم السن (FDI)</label>
            <input type="number" name="items[${idx}][tooth_number]" class="form-control" placeholder="مثال: 16">
        </div>
        <div class="col-md-2">
            <label class="form-label">التكلفة (₪)</label>
            <input type="number" step="0.01" name="items[${idx}][cost]" class="form-control cost-input" value="0" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">الأولوية</label>
            <select name="items[${idx}][priority]" class="form-select">
                <option value="high">عالية</option>
                <option value="medium" selected>متوسطة</option>
                <option value="low">منخفضة</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <input type="text" name="items[${idx}][notes]" class="form-control" placeholder="ملاحظة">
            <button type="button" class="btn btn-danger btn-sm remove-row-btn">✕</button>
        </div>
    `;
    container.appendChild(row);

    row.querySelector('.srv-select').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const price = opt ? (opt.dataset.price || 0) : 0;
        row.querySelector('.cost-input').value = price;
        recalcPlanTotal();
    });
    row.querySelector('.cost-input').addEventListener('input', recalcPlanTotal);
    row.querySelector('.remove-row-btn').addEventListener('click', function () {
        row.remove();
        recalcPlanTotal();
    });
}

function recalcPlanTotal() {
    let total = 0;
    document.querySelectorAll('.cost-input').forEach(inp => {
        total += parseFloat(inp.value || 0);
    });
    document.getElementById('planEstimatedTotal').textContent = total.toFixed(2);
}

document.getElementById('addPlanItemBtn').addEventListener('click', addPlanRow);
addPlanRow();
</script>
