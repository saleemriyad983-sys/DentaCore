<?php
/**
 * DENTAL PRO - Billing & Payments Controller
 * Full multi-service invoicing, discount handling, partial payments, and Palestinian Shekel (₪) support
 */

require_once __DIR__ . '/../../core/Controller.php';

class BillingController extends Controller {

    public function invoices(): void {
        $this->authorize('billing.view');

        $status = $_GET['status'] ?? 'all';
        $patientId = (int)($_GET['patient_id'] ?? 0);

        $query = "
            SELECT inv.*, p.full_name as patient_name, p.patient_number, p.phone as patient_phone,
                   u.full_name as issuer_name
            FROM invoices inv
            INNER JOIN patients p ON p.id = inv.patient_id
            INNER JOIN users u ON u.id = inv.issued_by
            WHERE 1=1
        ";
        $params = [];

        if ($status !== 'all') {
            $query .= " AND inv.status = :status";
            $params[':status'] = $status;
        }

        if ($patientId > 0) {
            $query .= " AND inv.patient_id = :pid";
            $params[':pid'] = $patientId;
        }

        $query .= " ORDER BY inv.invoice_date DESC, inv.id DESC LIMIT 100";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();

        // Totals
        $totalsStmt = $this->db->query("
            SELECT 
                COALESCE(SUM(net_amount), 0) as total_billed,
                COALESCE(SUM(paid_amount), 0) as total_paid,
                COALESCE(SUM(remaining_amount), 0) as total_remaining
            FROM invoices WHERE status != 'cancelled'
        ");
        $financeSummary = $totalsStmt->fetch();

        $this->render('billing/invoices', [
            'invoices' => $invoices,
            'status' => $status,
            'patientId' => $patientId,
            'summary' => $financeSummary
        ]);
    }

    public function createInvoice(): void {
        $this->authorize('billing.create');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        $visitId = (int)($_GET['visit_id'] ?? 0);

        $patient = null;
        if ($patientId > 0) {
            $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
            $stmt->execute([':id' => $patientId]);
            $patient = $stmt->fetch();
        }

        $patients = $this->db->query("SELECT id, full_name, patient_number FROM patients WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();
        $services = $this->db->query("SELECT id, name, category, default_price FROM services WHERE is_active = 1 ORDER BY category ASC, name ASC")->fetchAll();

        $this->render('billing/create_invoice', [
            'selectedPatient' => $patient,
            'patients' => $patients,
            'services' => $services,
            'visitId' => $visitId
        ]);
    }

    public function storeInvoice(): void {
        $this->authorize('billing.create');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $visitId = !empty($_POST['visit_id']) ? (int)$_POST['visit_id'] : null;
        $invoiceDate = !empty($_POST['invoice_date']) ? $_POST['invoice_date'] : date('Y-m-d');
        $discount = (float)($_POST['discount_amount'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        if ($patientId <= 0 || empty($items)) {
            Session::setFlash('error', 'يرجى تحديد المريض وإضافة بند خدمة واحد على الأقل.');
            $this->redirect('invoices/create', ['patient_id' => $patientId]);
        }

        // Calculate totals
        $subtotal = 0;
        foreach ($items as $item) {
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $price = (float)($item['unit_price'] ?? 0);
            $subtotal += ($qty * $price);
        }

        $discount = min($subtotal, max(0, $discount));
        $netAmount = $subtotal - $discount;
        $initialPaid = 0;
        $remaining = $netAmount;
        $status = 'unpaid';

        // Check if initial payment is made at invoice creation
        $payAmount = (float)($_POST['initial_pay_amount'] ?? 0);
        $payMethod = $_POST['initial_pay_method'] ?? 'cash';

        // Generate Invoice Number (INV-YYYY-XXXX)
        $stmtM = $this->db->query("SELECT MAX(id) FROM invoices");
        $nextId = ((int)$stmtM->fetchColumn()) + 1;
        $invoiceNum = sprintf("INV-%s-%04d", date('Y'), $nextId);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO invoices (
                    invoice_number, patient_id, visit_id, total_amount, 
                    discount_amount, tax_amount, net_amount, paid_amount, 
                    remaining_amount, currency, status, issued_by, invoice_date, notes, created_at
                ) VALUES (
                    :inum, :pid, :vid, :total, 
                    :disc, 0.00, :net, 0.00, 
                    :rem, 'ILS', :status, :issued, :idate, :notes, NOW()
                )
            ");
            $stmt->execute([
                ':inum' => $invoiceNum,
                ':pid' => $patientId,
                ':vid' => $visitId,
                ':total' => $subtotal,
                ':disc' => $discount,
                ':net' => $netAmount,
                ':rem' => $remaining,
                ':status' => $status,
                ':issued' => Session::id(),
                ':idate' => $invoiceDate,
                ':notes' => $notes ?: null
            ]);
            $invoiceId = (int)$this->db->lastInsertId();

            // Insert Items
            $stmtItem = $this->db->prepare("
                INSERT INTO invoice_items (invoice_id, service_id, description, tooth_number, quantity, unit_price, total_price)
                VALUES (:invid, :sid, :desc, :tnum, :qty, :uprice, :tprice)
            ");

            foreach ($items as $item) {
                $qty = max(1, (int)($item['quantity'] ?? 1));
                $uprice = (float)($item['unit_price'] ?? 0);
                $tprice = $qty * $uprice;
                $serviceId = !empty($item['service_id']) ? (int)$item['service_id'] : null;
                $desc = trim($item['description'] ?? 'خدمة علاجية');
                $tnum = !empty($item['tooth_number']) ? (int)$item['tooth_number'] : null;

                $stmtItem->execute([
                    ':invid' => $invoiceId,
                    ':sid' => $serviceId,
                    ':desc' => $desc,
                    ':tnum' => $tnum,
                    ':qty' => $qty,
                    ':uprice' => $uprice,
                    ':tprice' => $tprice
                ]);
            }

            // Process immediate payment if specified
            if ($payAmount > 0) {
                $payAmount = min($netAmount, $payAmount);
                $newRemaining = $netAmount - $payAmount;
                $newStatus = ($newRemaining <= 0) ? 'paid' : 'partially_paid';

                // Update invoice balances
                $stmtUp = $this->db->prepare("
                    UPDATE invoices SET paid_amount = :paid, remaining_amount = :rem, status = :st WHERE id = :id
                ");
                $stmtUp->execute([
                    ':paid' => $payAmount,
                    ':rem' => $newRemaining,
                    ':st' => $newStatus,
                    ':id' => $invoiceId
                ]);

                // Record Payment
                $stmtPay = $this->db->prepare("
                    INSERT INTO payments (invoice_id, patient_id, amount, currency, payment_method, cashbox_id, received_by, payment_date, notes, created_at)
                    VALUES (:invid, :pid, :amt, 'ILS', :pmethod, 1, :uid, NOW(), 'دفعة عند إصدار الفاتورة', NOW())
                ");
                $stmtPay->execute([
                    ':invid' => $invoiceId,
                    ':pid' => $patientId,
                    ':amt' => $payAmount,
                    ':pmethod' => $payMethod,
                    ':uid' => Session::id()
                ]);
                $paymentId = (int)$this->db->lastInsertId();

                // If cash payment, update cashbox
                if ($payMethod === 'cash') {
                    $stmtCb = $this->db->prepare("UPDATE cashboxes SET current_balance = current_balance + :amt WHERE id = 1");
                    $stmtCb->execute([':amt' => $payAmount]);

                    $stmtTx = $this->db->prepare("
                        INSERT INTO cash_transactions (cashbox_id, type, amount, related_type, related_id, description, performed_by, transaction_date, created_at)
                        VALUES (1, 'in', :amt, 'payment', :payid, :desc, :uid, NOW(), NOW())
                    ");
                    $stmtTx->execute([
                        ':amt' => $payAmount,
                        ':payid' => $paymentId,
                        ':desc' => "دفعة نقدية للفاتورة $invoiceNum",
                        ':uid' => Session::id()
                    ]);
                }
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'invoices', $invoiceId, null, ['number' => $invoiceNum, 'net' => $netAmount]);
            Session::setFlash('success', "تم إصدار الفاتورة بنجاح برقم: $invoiceNum");
            $this->redirect('invoices/show', ['id' => $invoiceId]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل حفظ الفاتورة: ' . $e->getMessage());
            $this->redirect('invoices/create', ['patient_id' => $patientId]);
        }
    }

    public function showInvoice(): void {
        $this->authorize('billing.view');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("
            SELECT inv.*, 
                   p.full_name as patient_name, p.patient_number, p.phone as patient_phone, p.address as patient_address,
                   u.full_name as issuer_name
            FROM invoices inv
            INNER JOIN patients p ON p.id = inv.patient_id
            INNER JOIN users u ON u.id = inv.issued_by
            WHERE inv.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            Session::setFlash('error', 'الفاتورة غير موجودة.');
            $this->redirect('invoices');
        }

        // Items
        $stmtItems = $this->db->prepare("SELECT * FROM invoice_items WHERE invoice_id = :id");
        $stmtItems->execute([':id' => $id]);
        $items = $stmtItems->fetchAll();

        // Payments
        $stmtPays = $this->db->prepare("
            SELECT pay.*, u.full_name as receiver_name
            FROM payments pay
            LEFT JOIN users u ON u.id = pay.received_by
            WHERE pay.invoice_id = :id
            ORDER BY pay.payment_date ASC
        ");
        $stmtPays->execute([':id' => $id]);
        $payments = $stmtPays->fetchAll();

        // Clinic details
        $clinic = $this->db->query("SELECT key_name, value_content FROM clinic_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->render('billing/show_invoice', [
            'invoice' => $invoice,
            'items' => $items,
            'payments' => $payments,
            'clinic' => $clinic
        ]);
    }

    public function recordPayment(): void {
        $this->authorize('payments.create');

        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $method = $_POST['payment_method'] ?? 'cash';
        $reference = trim($_POST['reference_number'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($invoiceId <= 0 || $amount <= 0) {
            Session::setFlash('error', 'يرجى إدخال مبلغ دفع صالح.');
            $this->redirect('invoices');
        }

        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE id = :id");
        $stmt->execute([':id' => $invoiceId]);
        $invoice = $stmt->fetch();

        if (!$invoice || $invoice['status'] === 'paid' || $invoice['status'] === 'cancelled') {
            Session::setFlash('error', 'لا يمكن تسجيل دفعة لهذه الفاتورة.');
            $this->redirect('invoices');
        }

        $amount = min((float)$invoice['remaining_amount'], $amount);
        $newPaid = (float)$invoice['paid_amount'] + $amount;
        $newRemaining = (float)$invoice['net_amount'] - $newPaid;
        $newStatus = ($newRemaining <= 0.01) ? 'paid' : 'partially_paid';

        try {
            $this->db->beginTransaction();

            // Record payment
            $stmtPay = $this->db->prepare("
                INSERT INTO payments (invoice_id, patient_id, amount, currency, payment_method, reference_number, cashbox_id, received_by, payment_date, notes, created_at)
                VALUES (:invid, :pid, :amt, 'ILS', :pmethod, :ref, 1, :uid, NOW(), :notes, NOW())
            ");
            $stmtPay->execute([
                ':invid' => $invoiceId,
                ':pid' => $invoice['patient_id'],
                ':amt' => $amount,
                ':pmethod' => $method,
                ':ref' => $reference ?: null,
                ':uid' => Session::id(),
                ':notes' => $notes ?: null
            ]);
            $paymentId = (int)$this->db->lastInsertId();

            // Update invoice
            $stmtUp = $this->db->prepare("
                UPDATE invoices SET paid_amount = :paid, remaining_amount = :rem, status = :st, updated_at = NOW() WHERE id = :id
            ");
            $stmtUp->execute([
                ':paid' => $newPaid,
                ':rem' => $newRemaining,
                ':st' => $newStatus,
                ':id' => $invoiceId
            ]);

            // If cash payment, update cashbox balance and record cash transaction
            if ($method === 'cash') {
                $stmtCb = $this->db->prepare("UPDATE cashboxes SET current_balance = current_balance + :amt WHERE id = 1");
                $stmtCb->execute([':amt' => $amount]);

                $stmtTx = $this->db->prepare("
                    INSERT INTO cash_transactions (cashbox_id, type, amount, related_type, related_id, description, performed_by, transaction_date, created_at)
                    VALUES (1, 'in', :amt, 'payment', :payid, :desc, :uid, NOW(), NOW())
                ");
                $stmtTx->execute([
                    ':amt' => $amount,
                    ':payid' => $paymentId,
                    ':desc' => "سند قبض للفاتورة " . $invoice['invoice_number'],
                    ':uid' => Session::id()
                ]);
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'payments', $paymentId, null, ['amount' => $amount, 'method' => $method, 'invoice_id' => $invoiceId]);
            Session::setFlash('success', "تم تسجيل دفعة بقيمة $amount ₪ بنجاح.");

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل تسجيل الدفعة: ' . $e->getMessage());
        }

        $this->redirect('invoices/show', ['id' => $invoiceId]);
    }
}
