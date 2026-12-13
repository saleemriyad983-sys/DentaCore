<?php
/**
 * DENTAL PRO - Prescription Controller
 * Doctor-controlled prescriptions, dosage management, and print-ready formats
 */

require_once __DIR__ . '/../../core/Controller.php';

class PrescriptionController extends Controller {

    public function index(): void {
        $this->authorize('prescriptions.view');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        $query = "
            SELECT pr.*, p.full_name as patient_name, p.patient_number, p.phone, u.full_name as doctor_name,
                (SELECT COUNT(*) FROM prescription_items pi WHERE pi.prescription_id = pr.id) as items_count
            FROM prescriptions pr
            INNER JOIN patients p ON p.id = pr.patient_id
            INNER JOIN doctors d ON d.id = pr.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE 1=1
        ";
        $params = [];

        if ($patientId > 0) {
            $query .= " AND pr.patient_id = :pid";
            $params[':pid'] = $patientId;
        }

        $query .= " ORDER BY pr.id DESC LIMIT 100";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $prescriptions = $stmt->fetchAll();

        $this->render('prescriptions/index', [
            'prescriptions' => $prescriptions,
            'patientId' => $patientId
        ]);
    }

    public function create(): void {
        $this->authorize('prescriptions.create');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        $visitId = (int)($_GET['visit_id'] ?? 0);

        $patient = null;
        if ($patientId > 0) {
            $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
            $stmt->execute([':id' => $patientId]);
            $patient = $stmt->fetch();
        }

        $patients = $this->db->query("SELECT id, full_name, patient_number FROM patients WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();
        $doctors = $this->db->query("
            SELECT d.id, u.full_name 
            FROM doctors d 
            INNER JOIN users u ON u.id = d.user_id 
            WHERE u.status = 'active'
        ")->fetchAll();

        $this->render('prescriptions/create', [
            'selectedPatient' => $patient,
            'patients' => $patients,
            'doctors' => $doctors,
            'visitId' => $visitId
        ]);
    }

    public function store(): void {
        $this->authorize('prescriptions.create');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $visitId = !empty($_POST['visit_id']) ? (int)$_POST['visit_id'] : null;
        $notes = trim($_POST['doctor_notes'] ?? '');
        $items = $_POST['items'] ?? [];

        if ($patientId <= 0 || $doctorId <= 0 || empty($items)) {
            Session::setFlash('error', 'يرجى تحديد المريض والطبيب وإضافة دواء واحد على الأقل.');
            $this->redirect('prescriptions/create', ['patient_id' => $patientId]);
        }

        // Generate prescription code RX-YYYY-XXXX
        $stmtM = $this->db->query("SELECT MAX(id) FROM prescriptions");
        $nextId = ((int)$stmtM->fetchColumn()) + 1;
        $code = sprintf("RX-%s-%04d", date('Y'), $nextId);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO prescriptions (patient_id, doctor_id, visit_id, prescription_code, doctor_notes, created_at)
                VALUES (:pid, :did, :vid, :pcode, :notes, NOW())
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':did' => $doctorId,
                ':vid' => $visitId,
                ':pcode' => $code,
                ':notes' => $notes ?: null
            ]);
            $prescriptionId = (int)$this->db->lastInsertId();

            $stmtItem = $this->db->prepare("
                INSERT INTO prescription_items (prescription_id, medicine_name, dosage, form, frequency, duration, instructions)
                VALUES (:prid, :med, :dosage, :form, :freq, :dur, :inst)
            ");

            foreach ($items as $item) {
                $medName = trim($item['medicine_name'] ?? '');
                if (!empty($medName)) {
                    $stmtItem->execute([
                        ':prid' => $prescriptionId,
                        ':med' => $medName,
                        ':dosage' => trim($item['dosage'] ?? '500mg'),
                        ':form' => trim($item['form'] ?? 'أقراص'),
                        ':freq' => trim($item['frequency'] ?? '3 مرات يومياً'),
                        ':dur' => trim($item['duration'] ?? '5 أيام'),
                        ':inst' => !empty($item['instructions']) ? trim($item['instructions']) : 'بعد الأكل'
                    ]);
                }
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'prescriptions', $prescriptionId, null, ['code' => $code, 'patient_id' => $patientId]);
            Session::setFlash('success', "تم إنشاء الوصفة الطبية بنجاح برقم: $code");
            $this->redirect('prescriptions/show', ['id' => $prescriptionId]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل حفظ الوصفة: ' . $e->getMessage());
            $this->redirect('prescriptions/create', ['patient_id' => $patientId]);
        }
    }

    public function show(): void {
        $this->authorize('prescriptions.view');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("
            SELECT pr.*, 
                   p.full_name as patient_name, p.patient_number, p.gender, p.date_of_birth, p.phone,
                   u.full_name as doctor_name, d.specialization, d.license_number
            FROM prescriptions pr
            INNER JOIN patients p ON p.id = pr.patient_id
            INNER JOIN doctors d ON d.id = pr.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE pr.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $prescription = $stmt->fetch();

        if (!$prescription) {
            Session::setFlash('error', 'الوصفة الطبية غير موجودة.');
            $this->redirect('prescriptions');
        }

        $stmtItems = $this->db->prepare("SELECT * FROM prescription_items WHERE prescription_id = :id");
        $stmtItems->execute([':id' => $id]);
        $items = $stmtItems->fetchAll();

        // Clinic settings for header
        $clinic = $this->db->query("SELECT key_name, value_content FROM clinic_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->render('prescriptions/show', [
            'prescription' => $prescription,
            'items' => $items,
            'clinic' => $clinic
        ]);
    }
}
