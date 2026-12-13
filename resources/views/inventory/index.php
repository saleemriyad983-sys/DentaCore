<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">📦 إدارة المخزون الطبي</h3>
        <p class="text-muted mb-0">مراقبة الكميات، حركات الإدخال والصرف، وتنبيهات الصلاحية</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">+ إضافة مادة جديدة</button>
</div>

<!-- Alerts Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="<?= route_url('inventory', ['alert' => 'low_stock']) ?>" class="text-decoration-none">
            <div class="card stat-card">
                <div class="stat-icon icon-amber">⚠️</div>
                <div class="stat-info">
                    <div class="stat-value"><?= (int)$lowStockCount ?></div>
                    <div class="stat-label">مواد منخفضة الكمية</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="<?= route_url('inventory', ['alert' => 'expired']) ?>" class="text-decoration-none">
            <div class="card stat-card">
                <div class="stat-icon icon-red">⌛</div>
                <div class="stat-info">
                    <div class="stat-value"><?= (int)$expiredCount ?></div>
                    <div class="stat-label">مواد منتهية الصلاحية</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="<?= route_url('inventory', ['alert' => 'expiring_soon']) ?>" class="text-decoration-none">
            <div class="card stat-card">
                <div class="stat-icon icon-blue">📅</div>
                <div class="stat-info">
                    <div class="stat-value">60 يوم</div>
                    <div class="stat-label">عرض المواد القريبة من الانتهاء</div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <strong>التصنيف:</strong>
        <a href="<?= route_url('inventory') ?>" class="btn btn-sm <?= $selectedCategory === 0 && $filterAlert === 'all' ? 'btn-primary' : 'btn-outline' ?>">الكل</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= route_url('inventory', ['category_id' => $cat['id']]) ?>" class="btn btn-sm <?= $selectedCategory === (int)$cat['id'] ? 'btn-primary' : 'btn-outline' ?>">
                <?= Security::e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($items)): ?>
        <div class="text-center py-5 text-muted">لا توجد مواد مخزونة مطابقة.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>الكود</th>
                        <th>اسم المادة</th>
                        <th>التصنيف</th>
                        <th>الكمية الحالية</th>
                        <th>الحد الأدنى</th>
                        <th>التكلفة</th>
                        <th>الصلاحية / التشغيلة</th>
                        <th>تسجيل حركة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $isLow = (int)$item['current_quantity'] <= (int)$item['min_quantity'];
                        $isExp = !empty($item['expiry_date']) && $item['expiry_date'] <= date('Y-m-d');
                        ?>
                        <tr>
                            <td><code><?= Security::e($item['item_code']) ?></code></td>
                            <td class="fw-bold"><?= Security::e($item['name']) ?></td>
                            <td><?= Security::e($item['category_name'] ?? '-') ?></td>
                            <td>
                                <span class="badge badge-<?= $isLow ? 'danger' : 'success' ?>">
                                    <?= (int)$item['current_quantity'] ?> <?= Security::e($item['unit']) ?>
                                </span>
                            </td>
                            <td><?= (int)$item['min_quantity'] ?></td>
                            <td><?= number_format((float)$item['unit_cost'], 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></td>
                            <td>
                                <?php if (!empty($item['expiry_date'])): ?>
                                    <span class="badge badge-<?= $isExp ? 'danger' : 'info' ?>"><?= Security::e($item['expiry_date']) ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                                <?php if (!empty($item['batch_number'])): ?>
                                    <small class="text-muted d-block">تشغيلة: <?= Security::e($item['batch_number']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline move-item-btn"
                                        data-bs-toggle="modal" data-bs-target="#movementModal"
                                        data-id="<?= (int)$item['id'] ?>"
                                        data-name="<?= Security::e($item['name']) ?>">
                                    توريد / صرف
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= route_url('inventory/store_item') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">إضافة مادة طبية للمخزون</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">اسم المادة <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">التصنيف</label>
                            <select name="category_id" class="form-select">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>"><?= Security::e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">المورد</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">-- اختياري --</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?= (int)$sup['id'] ?>"><?= Security::e($sup['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">الوحدة</label>
                            <input type="text" name="unit" class="form-control" value="علبة">
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">الرصيد الافتتاحي</label>
                            <input type="number" name="initial_quantity" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">الحد الأدنى</label>
                            <input type="number" name="min_quantity" class="form-control" value="5" min="0">
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">سعر الوحدة (<?= DEFAULT_CURRENCY_SYMBOL ?>)</label>
                            <input type="number" step="0.01" name="unit_cost" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">تاريخ الصلاحية</label>
                            <input type="date" name="expiry_date" class="form-control">
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label class="form-label">رقم التشغيلة</label>
                            <input type="text" name="batch_number" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ المادة</button>
            </div>
        </form>
    </div>
</div>

<!-- Movement Modal -->
<div class="modal fade" id="movementModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= route_url('inventory/record_movement') ?>" method="POST" class="modal-content">
            <?= $csrfField ?>
            <input type="hidden" name="item_id" id="moveItemId">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">تسجيل حركة مخزون: <span id="moveItemName" class="text-info"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">نوع الحركة</label>
                    <select name="movement_type" class="form-select">
                        <option value="in">توريد / إضافة (+)</option>
                        <option value="out">استهلاك / صرف (-)</option>
                        <option value="damaged">تالف / منتهي الصلاحية (-)</option>
                        <option value="return">مرتجع للمخزن (+)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">الكمية <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" required min="1" value="1">
                </div>
                <div class="form-group">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="notes" class="form-control" placeholder="سبب الصرف أو رقم الفاتورة">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary">تثبيت الحركة</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.move-item-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('moveItemId').value = this.dataset.id;
        document.getElementById('moveItemName').textContent = this.dataset.name;
    });
});
</script>
