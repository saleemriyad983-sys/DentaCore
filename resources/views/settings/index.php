<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">⚙️ إعدادات العيادة والمستخدمين والنسخ الاحتياطي</h3>
        <p class="text-muted mb-0">إدارة بيانات العيادة، صلاحيات الموظفين (RBAC)، والنسخ الاحتياطية لقاعدة البيانات</p>
    </div>
</div>

<div class="row g-3">
    <!-- Clinic Settings -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title">🏥 بيانات العيادة الأساسية</h5></div>
            <form action="<?= route_url('settings/update_clinic') ?>" method="POST">
                <?= $csrfField ?>
                <div class="form-group">
                    <label class="form-label">اسم العيادة</label>
                    <input type="text" name="clinic_name" class="form-control" value="<?= Security::e($settings['clinic_name'] ?? '') ?>">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">الهاتف الأرضي</label>
                            <input type="text" name="clinic_phone" class="form-control" value="<?= Security::e($settings['clinic_phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">الجوال</label>
                            <input type="text" name="clinic_mobile" class="form-control" value="<?= Security::e($settings['clinic_mobile'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="clinic_address" class="form-control" value="<?= Security::e($settings['clinic_address'] ?? '') ?>">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">أيام العمل</label>
                            <input type="text" name="working_days" class="form-control" value="<?= Security::e($settings['working_days'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">ساعات العمل</label>
                            <input type="text" name="working_hours" class="form-control" value="<?= Security::e($settings['working_hours'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">رمز العملة</label>
                            <input type="text" name="currency_symbol" class="form-control" value="<?= Security::e($settings['currency_symbol'] ?? '₪') ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">اسم العملة</label>
                            <input type="text" name="currency_name" class="form-control" value="<?= Security::e($settings['currency_name'] ?? 'شيكل فلسطيني') ?>">
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">💾 حفظ إعدادات العيادة</button>
            </form>
        </div>
    </div>

    <!-- Backup Panel -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title">💾 النسخ الاحتياطي لقاعدة البيانات</h5>
                <form action="<?= route_url('settings/backup') ?>" method="POST">
                    <?= $csrfField ?>
                    <button type="submit" class="btn btn-sm btn-success">+ إنشاء نسخة احتياطية الآن</button>
                </form>
            </div>
            <?php if (empty($backups)): ?>
                <p class="text-muted text-center py-4">لم يتم إنشاء نسخ احتياطية من لوحة التحكم بعد.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>اسم الملف</th><th>الحجم</th><th>التاريخ</th><th>بواسطة</th></tr></thead>
                        <tbody>
                            <?php foreach ($backups as $b): ?>
                                <tr>
                                    <td><code><?= Security::e($b['file_name']) ?></code></td>
                                    <td><?= round($b['file_size'] / 1024, 1) ?> KB</td>
                                    <td><?= Security::e($b['created_at']) ?></td>
                                    <td><?= Security::e($b['creator_name'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div class="alert alert-info mt-auto mb-0">
                <span>🔒 يتم حفظ النسخ الاحتياطية بأمان داخل المجلد المحمي <code>storage/backups/</code>.</span>
            </div>
        </div>
    </div>
</div>

<!-- Users & RBAC -->
<div class="row g-3 mt-2">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5 class="card-title">👤 إضافة مستخدم / موظف جديد</h5></div>
            <form action="<?= route_url('settings/store_user') ?>" method="POST">
                <?= $csrfField ?>
                <div class="form-group">
                    <label class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">اسم المستخدم <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">الهاتف</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">الدور الوظيفي (RBAC) <span class="text-danger">*</span></label>
                    <select name="role_id" class="form-select" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= Security::e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary w-100">✅ إنشاء الحساب</button>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5 class="card-title">👥 المستخدمون المسجلون وصلاحياتهم</h5></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>الدور</th><th>البريد</th><th>الحالة</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="fw-bold"><?= Security::e($u['full_name']) ?></td>
                                <td><code><?= Security::e($u['username']) ?></code></td>
                                <td><span class="badge badge-info"><?= Security::e($u['role_name']) ?></span></td>
                                <td><?= Security::e($u['email']) ?></td>
                                <td><span class="badge badge-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>"><?= Security::e($u['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
