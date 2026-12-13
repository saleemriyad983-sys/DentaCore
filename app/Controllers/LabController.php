<?php
/**
 * DENTAL PRO - Laboratory Controller
 * Tracking dental prosthesis orders, tooth shades, delivery dates, and lab status lifecycle
 */

require_once __DIR__ . '/../../core/Controller.php';

class LabController extends Controller {

    public function index(): void {
        $this->authorize('lab.manage');

        $status = $_GET['status'] ?? 'all';

        $query = "
            SELECT lo.*, 
                   l.name as lab_name, 
                   p.full_name as patient_name, p.patient_number,
                   u.full_name as doctor_name
            FROM lab_orders lo
            INNER JOIN laboratories l ON l.id = lo.lab_id
            INNER JOIN patients p ON p.id = lo.patient_id
            INNER JOIN doctors d ON d.id = lo.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE 1=1
        ";
        $params = [];

        if ($status !== 'all') {
            $query .= " AND lo.status = :status";
            $params[':status'] = $status;
        }

        $query .= " ORDER BY lo.delivery_due_date ASC, lo.id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Labs list
        $labs = $this->db->query("SELECT * FROM laboratories ORDER BY name ASC")->fetchAll();
        // Patients
        $patients = $this->db->query("SELECT id, full_name, patient_number FROM patients WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();
        // Doctors
        $doctors = $this->db->query("
            SELECT d.id, u.full_name 
            FROM doctors d 
            INNER JOIN users u ON u.id = d.user_id 
            WHERE u.status = 'active'
        ")->fetchAll();

        $this->render('lab/index', [
            'orders' => $orders,
            'labs' => $labs,
            'patients' => $patients,
            'doctors' => $doctors,
            'selectedStatus' => $status
        ]);
    }

    public function storeOrder(): void {
        $this->authorize('lab.manage');

        $labId = (int)($_POST['lab_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $workType = trim($_POST['work_type'] ?? '');
        $toothNumbers = trim($_POST['tooth_numbers'] ?? '');
        $shade = trim($_POST['shade'] ?? '');
        $sentDate = !empty($_POST['sent_date']) ? $_POST['sent_date'] : date('Y-m-d');
        $dueDate = !empty($_POST['delivery_due_date']) ? $_POST['delivery_due_date'] : date('Y-m-d', strtotime('+7 days'));
        $cost = (float)($_POST['cost'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($labId <= 0 || $patientId <= 0 || $doctorId <= 0 || empty($workType)) {
            Session::setFlash('error', 'يرجى ملء جميع الحقول الإلزامية لطلب المختبر.');
            $this->redirect('lab');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO lab_orders (
                    lab_id, patient_id, doctor_id, work_type, tooth_numbers, 
                    shade, sent_date, delivery_due_date, cost, status, notes, created_at
                ) VALUES (
                    :lid, :pid, :did, :wtype, :teeth, 
                    :shade, :sdate, :ddate, :cost, 'sent', :notes, NOW()
                )
            ");
            $stmt->execute([
                ':lid' => $labId,
                ':pid' => $patientId,
                ':did' => $doctorId,
                ':wtype' => $workType,
                ':teeth' => $toothNumbers ?: null,
                ':shade' => $shade ?: null,
                ':sdate' => $sentDate,
                ':ddate' => $dueDate,
                ':cost' => $cost,
                ':notes' => $notes ?: null
            ]);

            Security::logAudit(Session::id(), 'create', 'lab_orders', (int)$this->db->lastInsertId(), null, ['work' => $workType, 'lab_id' => $labId]);
            Session::setFlash('success', 'تم إرسال طلب المختبر بنجاح.');

        } catch (Exception $e) {
            Session::setFlash('error', 'فشل حفظ طلب المختبر: ' . $e->getMessage());
        }

        $this->redirect('lab');
    }

    public function updateOrderStatus(): void {
        $this->authorize('lab.manage');

        $orderId = (int)($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $validStatuses = ['pending', 'sent', 'in_progress', 'ready', 'delivered'];

        if ($orderId > 0 && in_array($status, $validStatuses, true)) {
            $deliveredDate = ($status === 'delivered') ? date('Y-m-d') : null;

            $stmt = $this->db->prepare("
                UPDATE lab_orders SET 
                    status = :status, 
                    delivered_date = COALESCE(:deliv_date, delivered_date),
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $status,
                ':deliv_date' => $deliveredDate,
                ':id' => $orderId
            ]);

            Session::setFlash('success', 'تم تحديث حالة طلب المختبر.');
        }

        $this->redirect('lab');
    }

    public function storeLab(): void {
        $this->authorize('lab.manage');

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $contact = trim($_POST['contact_person'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name) || empty($phone)) {
            Session::setFlash('error', 'اسم المختبر ورقم الهاتف حقول مطلوبة.');
            $this->redirect('lab');
        }

        $stmt = $this->db->prepare("
            INSERT INTO laboratories (name, phone, contact_person, address, created_at)
            VALUES (:name, :phone, :contact, :address, NOW())
        ");
        $stmt->execute([
            ':name' => $name,
            ':phone' => $phone,
            ':contact' => $contact ?: null,
            ':address' => $address ?: null
        ]);

        Session::setFlash('success', 'تم تسجيل المختبر بنجاح.');
        $this->redirect('lab');
    }
}
