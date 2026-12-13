<?php
/**
 * DENTAL PRO - Settings, Users & Backup Controller
 * Clinic configuration, User RBAC administration, and SQL Database Backup generation
 */

require_once __DIR__ . '/../../core/Controller.php';

class SettingController extends Controller {

    public function index(): void {
        $this->authorize('settings.manage');

        // Clinic Settings
        $settings = $this->db->query("SELECT key_name, value_content FROM clinic_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

        // System Users
        $users = $this->db->query("
            SELECT u.*, r.name as role_name 
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            ORDER BY u.id ASC
        ")->fetchAll();

        // Roles
        $roles = $this->db->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

        // Backups list
        $backups = $this->db->query("
            SELECT b.*, u.full_name as creator_name
            FROM backups b
            LEFT JOIN users u ON u.id = b.created_by
            ORDER BY b.id DESC
        ")->fetchAll();

        $this->render('settings/index', [
            'settings' => $settings,
            'users' => $users,
            'roles' => $roles,
            'backups' => $backups
        ]);
    }

    public function updateClinic(): void {
        $this->authorize('settings.manage');

        $fields = [
            'clinic_name', 'clinic_phone', 'clinic_mobile', 
            'clinic_address', 'working_hours', 'working_days', 
            'currency_symbol', 'currency_name'
        ];

        try {
            $stmt = $this->db->prepare("
                INSERT INTO clinic_settings (key_name, value_content, group_name)
                VALUES (:k, :v, 'general')
                ON DUPLICATE KEY UPDATE value_content = VALUES(value_content)
            ");

            foreach ($fields as $field) {
                if (isset($_POST[$field])) {
                    $stmt->execute([
                        ':k' => $field,
                        ':v' => trim($_POST[$field])
                    ]);
                }
            }

            Security::logAudit(Session::id(), 'update_settings', 'settings', 1);
            Session::setFlash('success', 'تم حفظ إعدادات العيادة بنجاح.');

        } catch (Exception $e) {
            Session::setFlash('error', 'فشل حفظ الإعدادات: ' . $e->getMessage());
        }

        $this->redirect('settings');
    }

    public function storeUser(): void {
        $this->authorize('users.manage');

        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 0);
        $password = $_POST['password'] ?? '';

        if (empty($fullName) || empty($username) || empty($password) || $roleId <= 0) {
            Session::setFlash('error', 'يرجى ملء جميع الحقول الإلزامية للمستخدم.');
            $this->redirect('settings');
        }

        // Check unique username or email
        $stmtC = $this->db->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
        $stmtC->execute([':u' => $username, ':e' => $email]);
        if ((int)$stmtC->fetchColumn() > 0) {
            Session::setFlash('error', 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل.');
            $this->redirect('settings');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (role_id, full_name, username, email, phone, password_hash, status, created_at)
                VALUES (:rid, :fname, :uname, :email, :phone, :hash, 'active', NOW())
            ");
            $stmt->execute([
                ':rid' => $roleId,
                ':fname' => $fullName,
                ':uname' => $username,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':hash' => Security::hashPassword($password)
            ]);
            $newUserId = (int)$this->db->lastInsertId();

            // If user is a dentist (role 3), create doctor record
            if ($roleId === 3) {
                $stmtDoc = $this->db->prepare("
                    INSERT INTO doctors (user_id, specialization, license_number, consultation_fee)
                    VALUES (:uid, 'طب وجراحة الفم والأسنان', 'DENT-NEW', 50.00)
                ");
                $stmtDoc->execute([':uid' => $newUserId]);
            }

            Security::logAudit(Session::id(), 'create_user', 'users', $newUserId, null, ['username' => $username, 'role_id' => $roleId]);
            Session::setFlash('success', 'تم إنشاء المستخدم بنجاح.');

        } catch (Exception $e) {
            Session::setFlash('error', 'فشل إضافة المستخدم: ' . $e->getMessage());
        }

        $this->redirect('settings');
    }

    public function createBackup(): void {
        $this->authorize('settings.manage');

        $backupDir = dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0750, true);
        }

        $fileName = sprintf("dental_pro_backup_%s_%s.sql", date('Y_m_d_His'), bin2hex(random_bytes(4)));
        $filePath = $backupDir . '/' . $fileName;

        try {
            // Generate SQL dump of tables
            $tables = $this->db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $dump = "-- DENTAL PRO DATABASE BACKUP\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // Table structure
                $stmtCreate = $this->db->query("SHOW CREATE TABLE `$table`");
                $createRow = $stmtCreate->fetch(PDO::FETCH_NUM);
                $dump .= "DROP TABLE IF EXISTS `$table`;\n";
                $dump .= $createRow[1] . ";\n\n";

                // Table data
                $rows = $this->db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    foreach ($rows as $row) {
                        $keys = array_map(fn($k) => "`$k`", array_keys($row));
                        $vals = array_map(function($v) {
                            if ($v === null) return "NULL";
                            return $this->db->quote($v);
                        }, array_values($row));
                        $dump .= sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $table, implode(', ', $keys), implode(', ', $vals));
                    }
                    $dump .= "\n";
                }
            }

            $dump .= "SET FOREIGN_KEY_CHECKS=1;\n";
            file_put_contents($filePath, $dump);
            $fileSize = filesize($filePath);

            // Record in backups table
            $stmt = $this->db->prepare("
                INSERT INTO backups (file_name, file_size, backup_type, storage_path, created_by, created_at)
                VALUES (:fname, :fsize, 'database', :fpath, :uid, NOW())
            ");
            $stmt->execute([
                ':fname' => $fileName,
                ':fsize' => $fileSize,
                ':fpath' => $filePath,
                ':uid' => Session::id()
            ]);

            Security::logAudit(Session::id(), 'create_backup', 'system', null, null, ['file' => $fileName, 'size' => $fileSize]);
            Session::setFlash('success', "تم إنشاء نسخة احتياطية لقاعدة البيانات بنجاح: $fileName");

        } catch (Exception $e) {
            Session::setFlash('error', 'فشل إنشاء النسخة الاحتياطية: ' . $e->getMessage());
        }

        $this->redirect('settings');
    }
}
