<div class="card shadow-lg p-4">
    <div class="text-center mb-4">
        <div class="mb-2" style="font-size: 48px;">🦷</div>
        <h2 class="fw-bold mb-1" style="color: var(--accent-primary);">DENTAL PRO</h2>
        <p class="text-muted mb-0">نظام إدارة عيادة الأسنان المتكامل</p>
    </div>

    <form action="<?= route_url('login.submit') ?>" method="POST" autocomplete="off">
        <?= $csrfField ?>

        <div class="form-group">
            <label for="username" class="form-label">اسم المستخدم أو البريد الإلكتروني</label>
            <input type="text" id="username" name="username" class="form-control" placeholder="أدخل اسم المستخدم (admin)" required autofocus>
        </div>

        <div class="form-group">
            <label for="password" class="form-label">كلمة المرور</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mt-2 fw-bold">
            تسجيل الدخول 🔐
        </button>
    </form>

    <div class="mt-4 pt-3 border-top border-secondary border-opacity-25 text-center">
        <small class="text-muted d-block">اتصال آمن على الشبكة المحلية (LAN)</small>
    </div>
</div>
