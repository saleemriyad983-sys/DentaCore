<?php
/**
 * DENTAL PRO - Expense Controller
 * Tracking operational expenses, facility costs, dental supplies, and cash impact
 */

require_once __DIR__ . '/../../core/Controller.php';

class ExpenseController extends Controller {

    public function index(): void {
        $this->authorize('expenses.manage');

        $category = $_GET['category'] ?? 'all';
        $month = $_GET['month'] ?? date('Y-m');

        $query = "
            SELECT e.*, u.full_name as recorder_name
            FROM expenses e
            INNER JOIN users u ON u.id = e.recorded_by
            WHERE 1=1
        ";
        $params = [];

        if ($category !== 'all') {
            $query .= " AND e.category = :cat";
            $params[':cat'] = $category;
        }

        if (!empty($month)) {
            $query .= " AND DATE_FORMAT(e.expense_date, '%Y-%m') = :m";
            $params[':m'] = $month;
        }

        $query .= " ORDER BY e.expense_date DESC, e.id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $expenses = $stmt->fetchAll();

        // Calculate total for filtered period
        $totalExpenses = 0;
        foreach ($expenses as $exp) {
            $totalExpenses += (float)$exp['amount'];
        }

        $categories = ['الإيجار', 'الكهرباء والمولد', 'المياه', 'الإنترنت والاتصالات', 'الرواتب والأجور', 'المواد والمستهلكات الطبية', 'الصيانة والتشغيل', 'ضيافة ونظافة', 'أخرى'];

        $this->render('expenses/index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'selectedCategory' => $category,
            'selectedMonth' => $month,
            'totalExpenses' => $totalExpenses
        ]);
    }

    public function store(): void {
        $this->authorize('expenses.manage');

        $category = trim($_POST['category'] ?? 'أخرى');
        $amount = (float)($_POST['amount'] ?? 0);
        $date = !empty($_POST['expense_date']) ? $_POST['expense_date'] : date('Y-m-d');
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $description = trim($_POST['description'] ?? '');

        if ($amount <= 0 || empty($description)) {
            Session::setFlash('error', 'يرجى إدخال مبلغ صحيح ووصف للمصروف.');
            $this->redirect('expenses');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO expenses (category, amount, currency, payment_method, expense_date, description, cashbox_id, recorded_by, created_at)
                VALUES (:cat, :amt, 'ILS', :pmethod, :edate, :desc, 1, :uid, NOW())
            ");
            $stmt->execute([
                ':cat' => $category,
                ':amt' => $amount,
                ':pmethod' => $paymentMethod,
                ':edate' => $date,
                ':desc' => $description,
                ':uid' => Session::id()
            ]);
            $expenseId = (int)$this->db->lastInsertId();

            // If paid cash, deduct from cashbox
            if ($paymentMethod === 'cash') {
                $stmtCb = $this->db->prepare("UPDATE cashboxes SET current_balance = current_balance - :amt WHERE id = 1");
                $stmtCb->execute([':amt' => $amount]);

                $stmtTx = $this->db->prepare("
                    INSERT INTO cash_transactions (cashbox_id, type, amount, related_type, related_id, description, performed_by, transaction_date, created_at)
                    VALUES (1, 'out', :amt, 'expense', :expid, :desc, :uid, NOW(), NOW())
                ");
                $stmtTx->execute([
                    ':amt' => $amount,
                    ':expid' => $expenseId,
                    ':desc' => "مصروف نقدية: $category - $description",
                    ':uid' => Session::id()
                ]);
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'expenses', $expenseId, null, ['amount' => $amount, 'category' => $category]);
            Session::setFlash('success', 'تم تسجيل المصروف بنجاح.');

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل تسجيل المصروف: ' . $e->getMessage());
        }

        $this->redirect('expenses');
    }
}
