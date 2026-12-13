<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">🧾 إصدار فاتورة جديدة</h3>
    <a href="<?= route_url('invoices') ?>" class="btn btn-outline">العودة للفواتير</a>
</div>

<div class="card">
    <form action="<?= route_url('invoices/store') ?>" method="POST">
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
            <div class="col-md-3">
                <label class="form-label">تاريخ الفاتورة</label>
                <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">ملاحظات الفاتورة</label>
                <input type="text" name="notes" class="form-control" placeholder="اختياري">
            </div>
        </div>

        <hr class="border-secondary opacity-25">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">بنود الخدمات</h5>
            <button type="button" class="btn btn-sm btn-outline" id="addInvItemBtn">+ إضافة خدمة</button>
        </div>

        <div id="invItemsContainer"></div>

        <div class="row g-3 mt-3 pt-3 border-top border-secondary border-opacity-25">
            <div class="col-md-3">
                <label class="form-label">الخصم (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                <input type="number" step="0.01" name="discount_amount" id="invDiscountInput" class="form-control" value="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">دفعة فورية عند الإصدار (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                <input type="number" step="0.01" name="initial_pay_amount" id="invInitialPayInput" class="form-control" value="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">طريقة الدفع</label>
                <select name="initial_pay_method" class="form-select">
                    <option value="cash">نقداً (Cash)</option>
                    <option value="palpay">PalPay</option>
                    <option value="jawwal_pay">Jawwal Pay</option>
                    <option value="bank_transfer">تحويل بنكي</option>
                    <option value="card">بطاقة (Card)</option>
                    <option value="digital_wallet">محفظة إلكترونية</option>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-column justify-content-end">
                <div class="p-2 rounded border border-secondary border-opacity-25 text-center">
                    <small class="text-muted d-block">الصافي النهائي:</small>
                    <strong class="fs-4 text-success"><span id="invNetTotal">0.00</span> <?= DEFAULT_CURRENCY_SYMBOL ?></strong>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary px-5">💾 إصدار وحفظ الفاتورة</button>
        </div>
    </form>
</div>

<script>
const invServices = <?= json_encode($services, JSON_UNESCAPED_UNICODE) ?>;
let invIdx = 0;

function addInvRow() {
    const container = document.getElementById('invItemsContainer');
    const idx = invIdx++;
    const options = invServices.map(s => `<option value="${s.id}" data-name="${s.name}" data-price="${s.default_price}">${s.name} (${s.default_price} ₪)</option>`).join('');

    const row = document.createElement('div');
    row.className = 'row g-2 align-items-end mb-2 p-2 rounded border border-secondary border-opacity-25';
    row.innerHTML = `
        <div class="col-md-4">
            <label class="form-label">الخدمة</label>
            <select name="items[${idx}][service_id]" class="form-select inv-srv-select">
                <option value="">-- خدمة مخصصة --</option>
                ${options}
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">الوصف <span class="text-danger">*</span></label>
            <input type="text" name="items[${idx}][description]" class="form-control inv-desc-input" required placeholder="وصف البند">
        </div>
        <div class="col-md-1">
            <label class="form-label">السن</label>
            <input type="number" name="items[${idx}][tooth_number]" class="form-control" placeholder="16">
        </div>
        <div class="col-md-1">
            <label class="form-label">الكمية</label>
            <input type="number" name="items[${idx}][quantity]" class="form-control inv-qty-input" value="1" min="1" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">سعر الوحدة (₪)</label>
            <input type="number" step="0.01" name="items[${idx}][unit_price]" class="form-control inv-price-input" value="0" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-danger btn-sm w-100 inv-remove-btn">✕</button>
        </div>
    `;
    container.appendChild(row);

    row.querySelector('.inv-srv-select').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.value) {
            row.querySelector('.inv-desc-input').value = opt.dataset.name;
            row.querySelector('.inv-price-input').value = opt.dataset.price;
            recalcInvTotal();
        }
    });
    row.querySelector('.inv-qty-input').addEventListener('input', recalcInvTotal);
    row.querySelector('.inv-price-input').addEventListener('input', recalcInvTotal);
    row.querySelector('.inv-remove-btn').addEventListener('click', () => { row.remove(); recalcInvTotal(); });
}

function recalcInvTotal() {
    let sub = 0;
    document.querySelectorAll('#invItemsContainer > div').forEach(r => {
        const q = parseFloat(r.querySelector('.inv-qty-input').value || 1);
        const p = parseFloat(r.querySelector('.inv-price-input').value || 0);
        sub += q * p;
    });
    const disc = parseFloat(document.getElementById('invDiscountInput').value || 0);
    const net = Math.max(0, sub - disc);
    document.getElementById('invNetTotal').textContent = net.toFixed(2);
}

document.getElementById('invDiscountInput').addEventListener('input', recalcInvTotal);
document.getElementById('addInvItemBtn').addEventListener('click', addInvRow);
addInvRow();
</script>
