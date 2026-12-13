<?php
/**
 * DENTAL PRO - Auth Controller
 */

require_once __DIR__ . '/../../core/Controller.php';

class AuthController extends Controller {

    /**
     * Show Login Page
     */
    public function showLogin(): void {
        if (Session::check()) {
            $this->redirect('dashboard');
        }
        $this->render('auth/login', [], 'auth');
    }

    /**
     * Handle Login Submission
     */
    public function login(): void {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            Session::setFlash('error', 'يرجى إدخال اسم المستخدم وكلمة المرور.');
            $this->redirect('login');
        }

        // Rate limiting check (Brute-force protection)
        if (!Security::checkRateLimit($ip, $username)) {
            Session::setFlash('error', 'تم تجاوز عدد محاولات الدخول المسموح بها. يرجى الانتظار 15 دقيقة قبل المحاولة مجدداً.');
            Security::recordLoginAttempt($ip, $username, false);
            $this->redirect('login');
        }

        // Fetch user with role information
        $stmt = $this->db->prepare("
            SELECT u.*, r.name as role_name, r.slug as role_slug 
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.username = :uname OR u.email = :uemail
            LIMIT 1
        ");
        $stmt->execute([
            ':uname' => $username,
            ':uemail' => $username
        ]);
        $user = $stmt->fetch();

        // Verify credentials
        if (!$user || !Security::verifyPassword($password, $user['password_hash'])) {
            Security::recordLoginAttempt($ip, $username, false);
            Session::setFlash('error', 'اسم المستخدم أو كلمة المرور غير صحيحة.');
            $this->redirect('login');
        }

        // Check if account is active
        if ($user['status'] !== 'active') {
            Security::recordLoginAttempt($ip, $username, false);
            Session::setFlash('error', 'هذا الحساب معطل حالياً. يرجى مراجعة إدارة العيادة.');
            $this->redirect('login');
        }

        // Authentication successful
        Security::recordLoginAttempt($ip, $username, true);
        Security::resetLoginAttempts($ip, $username);
        Session::login($user);

        // Audit log
        Security::logAudit($user['id'], 'login', 'auth', $user['id'], null, ['ip' => $ip]);

        Session::setFlash('success', 'مرحباً بك مجدداً، ' . $user['full_name']);
        $this->redirect('dashboard');
    }

    /**
     * Handle Logout
     */
    public function logout(): void {
        $userId = Session::id();
        if ($userId) {
            Security::logAudit($userId, 'logout', 'auth', $userId);
        }
        Session::logout();
        $this->redirect('login');
    }
}
