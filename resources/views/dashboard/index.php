<?php
$revLabels = array_map(fn($r) => $r['month_label'], $monthlyRevenueData ?? []);
$revValues = array_map(fn($r) => (float)$r['total'], $monthlyRevenueData ?? []);
$srvLabels = array_map(fn($s) => $s['service_name'], $topServices ?? []);
$srvValues = array_map(fn($s) => (int)$s['count'], $topServices ?? []);

$aptStatusMap = [
    'pending' => ['قيد الانتظار', 'warning'],
    'confirmed' => ['مؤكد', 'info'],
    'checked_in' => ['حاضر بالعيادة', 'success'],
    'completed' => ['مكتمل', 'success'],
    'cancelled' => ['ملغى', 'danger'],
    'no_show' => ['لم يحضر', 'secondary']
];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">لوحة التحكم الرئيسية</h3>
        <p class="text-muted mb-0">نظرة فورية على أداء العيادة والمواعيد والوضع المالي اليوم (<?= date('Y-m-d') ?>)</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (Session::can('patients.create')): ?>
            <a href="<?= route_url('patients/create') ?>" class="btn btn-primary">+ مريض جديد</a>
        <?php endif; ?>
        <?php if (Session::can('appointments.create')): ?>
            <a href="<?= route_url('appointments/create') ?>" class="btn btn-outline">+ حجز موعد</a>
        <?php endif; ?>
        <?php if (Session::can('billing.create')): ?>
            <a href="<?= route_url('invoices/create') ?>" class="btn btn-success">+ فاتورة سريعة</a>
        <?php endif; ?>
    </div>
</div>

<!-- Metrics Cards Row 1 -->
<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-blue">👥</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$totalPatients ?></div>
                <div class="stat-label">إجمالي المرضى النشطين</div>
                <small class="text-success">+<?= (int)$newPatientsThisMonth ?> هذا الشهر</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-purple">📅</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$todayAppointments ?></div>
                <div class="stat-label">مواعيد اليوم</div>
                <small class="text-muted"><?= (int)$upcomingAppointments ?> مواعيد قادمة</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-green">🩺</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$completedVisitsToday ?></div>
                <div class="stat-label">الزيارات المكتملة اليوم</div>
                <small class="text-muted">سجلات طبية موثقة</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-amber">📦</div>
            <div class="stat-info">
                <div class="stat-value"><?= (int)$lowStockCount ?></div>
                <div class="stat-label">تنبيهات نقص المخزون</div>
                <small class="<?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= $lowStockCount > 0 ? 'تحتاج إعادة طلب' : 'المخزون آمن' ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Metrics Cards Row 2 (Financial Summary) -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-green">💵</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$todayRevenue, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">إيرادات اليوم المحصلة</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-red">💸</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$todayExpenses, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">مصروفات اليوم</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="stat-icon icon-amber">⏳</div>
            <div class="stat-info">
                <div class="stat-value"><?= number_format((float)$outstandingDebt, 2) ?> <?= DEFAULT_CURRENCY_SYMBOL ?></div>
                <div class="stat-label">الديون المستحقة على المرضى</div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title">📈 الإيرادات الشهرية (آخر 6 أشهر)</h5>
            </div>
            <div style="height: 290px; position: relative;">
                <canvas id="monthlyRevenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title">🦷 توزيع الخدمات الأكثر طلباً</h5>
            </div>
            <div style="height: 290px; position: relative;">
                <canvas id="topServicesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row: Today's Appointments & Recent Patients -->
<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title">📅 مواعيد اليوم</h5>
                <a href="<?= route_url('appointments') ?>" class="btn btn-sm btn-outline">عرض الكل</a>
            </div>
            <?php if (empty($todayAppointmentsList)): ?>
                <div class="text-center py-4 text-muted">لا توجد مواعيد مسجلة لليوم.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>الوقت</th>
                                <th>المريض</th>
                                <th>السبب</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todayAppointmentsList as $apt): ?>
                                <?php $st = $aptStatusMap[$apt['status']] ?? [$apt['status'], 'secondary']; ?>
                                <tr>
                                    <td><?= Security::e(substr($apt['start_time'], 0, 5)) ?></td>
                                    <td>
                                        <a href="<?= route_url('patients/show', ['id' => $apt['patient_id']]) ?>" class="fw-bold text-decoration-none">
                                            <?= Security::e($apt['patient_name']) ?>
                                        </a>
                                    </td>
                                    <td><?= Security::e($apt['reason'] ?? '-') ?></td>
                                    <td><span class="badge badge-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title">🆕 آخر المرضى المسجلين</h5>
                <a href="<?= route_url('patients') ?>" class="btn btn-sm btn-outline">عرض الكل</a>
            </div>
            <?php if (empty($recentPatients)): ?>
                <div class="text-center py-4 text-muted">لا يوجد مرضى مسجلين حتى الآن.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>رقم الملف</th>
                                <th>الاسم</th>
                                <th>الهاتف</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPatients as $p): ?>
                                <tr>
                                    <td><code><?= Security::e($p['patient_number']) ?></code></td>
                                    <td>
                                        <a href="<?= route_url('patients/show', ['id' => $p['id']]) ?>" class="fw-bold text-decoration-none">
                                            <?= Security::e($p['full_name']) ?>
                                        </a>
                                    </td>
                                    <td><?= Security::e($p['phone']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Activity / Audit Logs -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title">🛡️ سجل آخر العمليات في النظام</h5>
    </div>
    <?php if (empty($recentLogs)): ?>
        <div class="text-center py-3 text-muted">لا توجد عمليات مسجلة بعد.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>التاريخ والوقت</th>
                        <th>المستخدم</th>
                        <th>الوحدة</th>
                        <th>الإجراء</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td><?= Security::e($log['created_at']) ?></td>
                            <td><?= Security::e($log['user_name'] ?? 'النظام') ?></td>
                            <td><span class="badge badge-info"><?= Security::e($log['module']) ?></span></td>
                            <td><?= Security::e($log['action']) ?></td>
                            <td><code><?= Security::e($log['ip_address'] ?? '-') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
window.DENTAL_DASHBOARD_DATA = {
    revenueLabels: <?= json_encode($revLabels, JSON_UNESCAPED_UNICODE) ?>,
    revenueValues: <?= json_encode($revValues) ?>,
    serviceLabels: <?= json_encode($srvLabels, JSON_UNESCAPED_UNICODE) ?>,
    serviceValues: <?= json_encode($srvValues) ?>
};
</script>
<script src="<?= asset_url('js/dashboard.js') ?>"></script>
