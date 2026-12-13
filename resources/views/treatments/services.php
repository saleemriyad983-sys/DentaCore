<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">🛠️ إدارة الخدمات والأسعار</h3>
        <p class="text-muted mb-0">تحديد تصنيفات العلاجات، الأسعار المعتمدة، ومدة كل جلسة</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">+ إضافة خدمة جديدة</button>
</div>

<!-- Category Filter -->
<div class="card mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <strong>التصنيف:</strong>
        <a href="<?= route_url('services') ?>" class="btn btn-sm <?= $selectedCategory === 'all' ? 'btn-primary' : 'btn-outline' ?>">الكل</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= route_url('services', ['category' => $cat]) ?>" class="btn btn-sm <?= $selectedCategory === $cat ? 'btn-primary' : 'btn-outline' ?>">
                <?= Security::e($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>الرمز</th>
                    <th>اسم الخدمة</th>
                    <th>التصنيف</th>
                    <th>السعر</th>
                    <th>المدة</th>
                    <th>الحالة</th>
                    <th>تعديل</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $srv): ?>
                    <tr>
                        <td><code><?= Security::e($srv['code']) ?></code></td>
                        <td class="fw-bold"><?= Security::e($srv['name']) ?></td>
                        <td><span class="badge badge-info"><?= Security::e($srv['category']) ?></span></td>
                        <td class="fw-bold text-success"><?= number_format((float)$srv['default_price'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                        <td><?= (int)$srv['duration_minutes'] ?> دقيقة</td>
                        <td>
                            <span class="badge badge-<?= $srv['is_active'] ? 'success' : 'secondary' ?>">
                                <?= $srv['is_active'] ? 'مفعل' : 'متوقف' ?>
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline edit-service-btn"
                                    data-bs-toggle="modal" data-bs-target="#editServiceModal"
                                    data-id="<?= (int)$srv['id'] ?>"
                                    data-name="<?= Security::e($srv['name']) ?>"
                                    data-category="<?= Security::e($srv['category']) ?>"
                                    data-price="<?= (float)$srv['default_price'] ?>"
                                    data-duration="<?= (int)$srv['duration_minutes'] ?>"
                                    data-description="<?= Security::e($srv['description'] ?? '') ?>"
                                    data-active="<?= (int)$srv['is_active'] ?>">
                                تعديل
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= route_url('services/store') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">إضافة خدمة طبية جديدة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">اسم الخدمة <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">التصنيف</label>
                    <input type="text" name="category" class="form-control" list="serviceCatsList" required placeholder="مثال: الحشوات التجميلية">
                    <datalist id="serviceCatsList">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= Security::e($cat) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">السعر (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                            <input type="number" step="0.01" name="default_price" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">المدة (دقيقة)</label>
                            <input type="number" name="duration_minutes" class="form-control" value="30">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ الخدمة</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div class="modal fade" id="editServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= route_url('services/update') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <input type="hidden" name="id" id="editSrvId">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">تعديل الخدمة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">اسم الخدمة</label>
                    <input type="text" name="name" id="editSrvName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">التصنيف</label>
                    <input type="text" name="category" id="editSrvCat" class="form-control" required>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">السعر (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                            <input type="number" step="0.01" name="default_price" id="editSrvPrice" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">المدة (دقيقة)</label>
                            <input type="number" name="duration_minutes" id="editSrvDur" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" id="editSrvDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="editSrvActive" value="1">
                    <label class="form-check-label" for="editSrvActive">الخدمة مفعلة ومتاحة</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">تحديث</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.edit-service-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('editSrvId').value = this.dataset.id;
        document.getElementById('editSrvName').value = this.dataset.name;
        document.getElementById('editSrvCat').value = this.dataset.category;
        document.getElementById('editSrvPrice').value = this.dataset.price;
        document.getElementById('editSrvDur').value = this.dataset.duration;
        document.getElementById('editSrvDesc').value = this.dataset.description;
        document.getElementById('editSrvActive').checked = (this.dataset.active === '1');
    });
});
</script>
