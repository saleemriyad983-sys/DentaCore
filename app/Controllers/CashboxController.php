<?php
/**
 * DENTAL PRO - Cashbox Controller
 * Clinic physical cash management, daily reconciliations, deposits, and withdrawals
 */

require_once __DIR__ . '/../../core/Controller.php';

class CashboxController extends Controller {

    public function index(): void {
        $this->authorize('cashbox.manage');

        // Main Cashbox
        $stmt = $this->db->query("SELECT * FROM cashboxes WHERE id = 1");
        $cashbox = $stmt->fetch();

        // Recent Transactions
        $stmtTx = $this->db->prepare("
            SELECT ct.*, u.full_name as user_name
            FROM cash_transactions ct
            LEFT JOIN users u ON u.id = ct.performed_by
            WHERE ct.cashbox_id = 1
            ORDER BY ct.transaction_date DESC, ct.id DESC
            LIMIT 100
        ");
        $stmtTx->execute();
        $transactions = $stmtTx->fetchAll();

        // Today's summary
        $stmtToday = $this->db->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as total_in,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as total_out
            FROM cash_transactions 
            WHERE cashbox_id = 1 AND DATE(transaction_date) = CURDATE()
        ");
        $todaySummary = $stmtToday->fetch();

        $this->render('cashbox/index', [
            'cashbox' => $cashbox,
            'transactions' => $transactions,
            'todaySummary' => $todaySummary
        ]);
    }

    public function recordTransaction(): void {
        $this->authorize('cashbox.manage');

        $type = $_POST['type'] ?? 'in'; // in or out
        $amount = (float)($_POST['amount'] ?? 0);
        $relatedType = $_POST['related_type'] ?? 'deposit'; // deposit or withdrawal
        $description = trim($_POST['description'] ?? '');

        if ($amount <= 0 || empty($description)) {
            Session::setFlash('error', 'يرجى إدخال مبلغ وبيان صحيح للحركة.');
            $this->redirect('cashbox');
        }

        try {
            $this->db->beginTransaction();

            $balanceDiff = ($type === 'in') ? $amount : -$amount;

            $stmtUp = $this->db->prepare("UPDATE cashboxes SET current_balance = current_balance + :diff WHERE id = 1");
            $stmtUp->execute([':diff' => $balanceDiff]);

            $stmtTx = $this->db->prepare("
                INSERT INTO cash_transactions (cashbox_id, type, amount, related_type, description, performed_by, transaction_date, created_at)
                VALUES (1, :type, :amt, :rtype, :desc, :uid, NOW(), NOW())
            ");
            $stmtTx->execute([
                ':type' => $type,
                ':amt' => $amount,
                ':rtype' => $relatedType,
                ':desc' => $description,
                ':uid' => Session::id()
            ]);

            $this->db->commit();

            Security::logAudit(Session::id(), 'cash_transaction', 'finance', 1, null, ['type' => $type, 'amount' => $amount, 'desc' => $description]);
            Session::setFlash('success', 'تم تسجيل حركة الصندوق بنجاح.');

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل تسجيل الحركة: ' . $e->getMessage());
        }

        $this->redirect('cashbox');
    }
}
