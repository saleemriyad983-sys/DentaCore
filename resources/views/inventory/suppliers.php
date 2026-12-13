<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">🚚 الموردون والشركات الطبية</h3>
        <p class="text-muted mb-0">سجل موردي المواد والأجهزة السنية</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">إضافة مورد جديد</h5></div>
            <form action="<?= route_url('suppliers/store') ?>" method="POST">
                <?= $csrfField ?>
                <div class="form-group">
                    <label class="form-label">اسم المورد / الشركة <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">اسم الشخص المسؤول</label>
                    <input type="text" name="contact_person" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">رقم الهاتف <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary w-100">💾 حفظ المورد</button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">قائمة الموردين</h5></div>
            <?php if (empty($suppliers)): ?>
                <p class="text-muted text-center py-4">لا يوجد موردون مسجلون بعد.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>اسم المورد</th><th>المسؤول</th><th>الهاتف</th><th>العنوان</th></tr></thead>
                        <tbody>
                            <?php foreach ($suppliers as $sup): ?>
                                <tr>
                                    <td class="fw-bold"><?= Security::e($sup['name']) ?></td>
                                    <td><?= Security::e($sup['contact_person'] ?? '-') ?></td>
                                    <td dir="ltr" class="text-end"><?= Security::e($sup['phone']) ?></td>
                                    <td><?= Security::e($sup['address'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
