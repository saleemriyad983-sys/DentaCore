<?php
/**
 * DENTAL PRO - Patient Controller
 * Comprehensive patient file, medical history, allergies, notes, and profile
 */

require_once __DIR__ . '/../../core/Controller.php';

class PatientController extends Controller {

    public function index(): void {
        $this->authorize('patients.view');

        $search = trim($_GET['search'] ?? '');
        $status = $_GET['status'] ?? 'active';

        $query = "SELECT p.*, 
            (SELECT COUNT(*) FROM visits v WHERE v.patient_id = p.id) as visits_count,
            (SELECT COALESCE(SUM(remaining_amount), 0) FROM invoices inv WHERE inv.patient_id = p.id AND inv.status IN ('unpaid', 'partially_paid')) as outstanding_balance
            FROM patients p 
            WHERE 1=1";
        $params = [];

        if ($status !== 'all') {
            $query .= " AND p.status = :status";
            $params[':status'] = $status;
        }

        if (!empty($search)) {
            $like = "%$search%";
            $query .= " AND (p.full_name LIKE :s1 OR p.phone LIKE :s2 OR p.patient_number LIKE :s3 OR p.national_id LIKE :s4)";
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
        }

        $query .= " ORDER BY p.id DESC LIMIT 100";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $patients = $stmt->fetchAll();

        $this->render('patients/index', [
            'patients' => $patients,
            'search' => $search,
            'status' => $status
        ]);
    }

    public function create(): void {
        $this->authorize('patients.create');
        $this->render('patients/create');
    }

    public function store(): void {
        $this->authorize('patients.create');

        $fullName = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'male';
        $dob = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $phone = trim($_POST['phone'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $bloodGroup = trim($_POST['blood_group'] ?? '');
        $medicalNotes = trim($_POST['medical_notes'] ?? '');

        if (empty($fullName) || empty($phone)) {
            Session::setFlash('error', 'يرجى إدخال اسم المريض ورقم الهاتف كحقول إجبارية.');
            $this->redirect('patients/create');
        }

        // Generate unique Patient Number (e.g., P-2026-0001)
        $year = date('Y');
        $stmt = $this->db->query("SELECT MAX(id) FROM patients");
        $nextId = ((int)$stmt->fetchColumn()) + 1;
        $patientNumber = sprintf("P-%s-%04d", $year, $nextId);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO patients (
                    patient_number, full_name, gender, date_of_birth, phone, 
                    national_id, address, emergency_contact_name, emergency_contact_phone, 
                    blood_group, registration_date, medical_notes, status, created_at
                ) VALUES (
                    :pnum, :fname, :gender, :dob, :phone, 
                    :nid, :address, :ename, :ephone, 
                    :bgroup, CURDATE(), :mnotes, 'active', NOW()
                )
            ");
            $stmt->execute([
                ':pnum' => $patientNumber,
                ':fname' => $fullName,
                ':gender' => $gender,
                ':dob' => $dob,
                ':phone' => $phone,
                ':nid' => $nationalId ?: null,
                ':address' => $address ?: null,
                ':ename' => $emergencyName ?: null,
                ':ephone' => $emergencyPhone ?: null,
                ':bgroup' => $bloodGroup ?: null,
                ':mnotes' => $medicalNotes ?: null
            ]);
            $patientId = (int)$this->db->lastInsertId();

            // Insert initial medical alerts if provided
            if (!empty($_POST['chronic_diseases'])) {
                foreach ($_POST['chronic_diseases'] as $disease) {
                    if (!empty($disease)) {
                        $stmtM = $this->db->prepare("
                            INSERT INTO patient_medical_history (patient_id, condition_name, is_present, details, created_at)
                            VALUES (:pid, :cond, 1, 'مسجل عند فتح الملف', NOW())
                        ");
                        $stmtM->execute([':pid' => $patientId, ':cond' => trim($disease)]);
                    }
                }
            }

            // Insert initial allergies if provided
            if (!empty($_POST['allergies'])) {
                foreach ($_POST['allergies'] as $allergy) {
                    if (!empty($allergy)) {
                        $stmtA = $this->db->prepare("
                            INSERT INTO patient_allergies (patient_id, allergy_type, severity, details, created_at)
                            VALUES (:pid, :atype, 'moderate', 'تحسس دوائي/طبي', NOW())
                        ");
                        $stmtA->execute([':pid' => $patientId, ':atype' => trim($allergy)]);
                    }
                }
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'patients', $patientId, null, ['patient_number' => $patientNumber, 'name' => $fullName]);
            Session::setFlash('success', "تم تسجيل المريض بنجاح برقم: $patientNumber");
            $this->redirect('patients/show', ['id' => $patientId]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'حدث خطأ أثناء حفظ بيانات المريض: ' . $e->getMessage());
            $this->redirect('patients/create');
        }
    }

    public function show(): void {
        $this->authorize('patients.view');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $patient = $stmt->fetch();

        if (!$patient) {
            Session::setFlash('error', 'المريض المطلوب غير موجود.');
            $this->redirect('patients');
        }

        // Fetch medical conditions
        $stmt = $this->db->prepare("SELECT * FROM patient_medical_history WHERE patient_id = :id ORDER BY id DESC");
        $stmt->execute([':id' => $id]);
        $medicalHistory = $stmt->fetchAll();

        // Fetch allergies
        $stmt = $this->db->prepare("SELECT * FROM patient_allergies WHERE patient_id = :id ORDER BY id DESC");
        $stmt->execute([':id' => $id]);
        $allergies = $stmt->fetchAll();

        // Fetch notes
        $stmt = $this->db->prepare("
            SELECT n.*, u.full_name as author_name 
            FROM patient_notes n
            LEFT JOIN users u ON u.id = n.user_id
            WHERE n.patient_id = :id 
            ORDER BY n.id DESC
        ");
        $stmt->execute([':id' => $id]);
        $notes = $stmt->fetchAll();

        // Fetch visits
        $stmt = $this->db->prepare("
            SELECT v.*, u.full_name as doctor_name
            FROM visits v
            LEFT JOIN doctors d ON d.id = v.doctor_id
            LEFT JOIN users u ON u.id = d.user_id
            WHERE v.patient_id = :id
            ORDER BY v.visit_date DESC
        ");
        $stmt->execute([':id' => $id]);
        $visits = $stmt->fetchAll();

        // Fetch appointments
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name as doctor_name
            FROM appointments a
            LEFT JOIN doctors d ON d.id = a.doctor_id
            LEFT JOIN users u ON u.id = d.user_id
            WHERE a.patient_id = :id
            ORDER BY a.appointment_date DESC, a.start_time DESC
        ");
        $stmt->execute([':id' => $id]);
        $appointments = $stmt->fetchAll();

        // Fetch treatment plans
        $stmt = $this->db->prepare("
            SELECT tp.*, u.full_name as doctor_name
            FROM treatment_plans tp
            LEFT JOIN doctors d ON d.id = tp.doctor_id
            LEFT JOIN users u ON u.id = d.user_id
            WHERE tp.patient_id = :id
            ORDER BY tp.id DESC
        ");
        $stmt->execute([':id' => $id]);
        $treatmentPlans = $stmt->fetchAll();

        // Fetch prescriptions
        $stmt = $this->db->prepare("
            SELECT pr.*, u.full_name as doctor_name,
                (SELECT COUNT(*) FROM prescription_items pi WHERE pi.prescription_id = pr.id) as items_count
            FROM prescriptions pr
            LEFT JOIN doctors d ON d.id = pr.doctor_id
            LEFT JOIN users u ON u.id = d.user_id
            WHERE pr.patient_id = :id
            ORDER BY pr.id DESC
        ");
        $stmt->execute([':id' => $id]);
        $prescriptions = $stmt->fetchAll();

        // Fetch invoices
        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE patient_id = :id ORDER BY invoice_date DESC, id DESC");
        $stmt->execute([':id' => $id]);
        $invoices = $stmt->fetchAll();

        // Fetch uploaded files
        $stmt = $this->db->prepare("
            SELECT pf.*, u.full_name as uploader_name
            FROM patient_files pf
            LEFT JOIN users u ON u.id = pf.uploaded_by
            WHERE pf.patient_id = :id
            ORDER BY pf.id DESC
        ");
        $stmt->execute([':id' => $id]);
        $files = $stmt->fetchAll();

        // Active dental chart summary
        $stmt = $this->db->prepare("
            SELECT tooth_number, condition_status, surface, diagnosis, proposed_treatment
            FROM dental_chart
            WHERE patient_id = :id AND condition_status != 'healthy'
            ORDER BY tooth_number ASC
        ");
        $stmt->execute([':id' => $id]);
        $activeTeethConditions = $stmt->fetchAll();

        $this->render('patients/show', [
            'patient' => $patient,
            'medicalHistory' => $medicalHistory,
            'allergies' => $allergies,
            'notes' => $notes,
            'visits' => $visits,
            'appointments' => $appointments,
            'treatmentPlans' => $treatmentPlans,
            'prescriptions' => $prescriptions,
            'invoices' => $invoices,
            'files' => $files,
            'activeTeethConditions' => $activeTeethConditions
        ]);
    }

    public function edit(): void {
        $this->authorize('patients.edit');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $patient = $stmt->fetch();

        if (!$patient) {
            Session::setFlash('error', 'المريض غير موجود.');
            $this->redirect('patients');
        }

        $this->render('patients/edit', ['patient' => $patient]);
    }

    public function update(): void {
        $this->authorize('patients.edit');
        $id = (int)($_POST['id'] ?? 0);

        $fullName = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'male';
        $dob = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $phone = trim($_POST['phone'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $bloodGroup = trim($_POST['blood_group'] ?? '');
        $medicalNotes = trim($_POST['medical_notes'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($fullName) || empty($phone)) {
            Session::setFlash('error', 'الاسم ورقم الهاتف حقول مطلوبة.');
            $this->redirect('patients/edit', ['id' => $id]);
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE patients SET
                    full_name = :fname,
                    gender = :gender,
                    date_of_birth = :dob,
                    phone = :phone,
                    national_id = :nid,
                    address = :address,
                    emergency_contact_name = :ename,
                    emergency_contact_phone = :ephone,
                    blood_group = :bgroup,
                    medical_notes = :mnotes,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':fname' => $fullName,
                ':gender' => $gender,
                ':dob' => $dob,
                ':phone' => $phone,
                ':nid' => $nationalId ?: null,
                ':address' => $address ?: null,
                ':ename' => $emergencyName ?: null,
                ':ephone' => $emergencyPhone ?: null,
                ':bgroup' => $bloodGroup ?: null,
                ':mnotes' => $medicalNotes ?: null,
                ':status' => $status,
                ':id' => $id
            ]);

            Security::logAudit(Session::id(), 'update', 'patients', $id, null, ['name' => $fullName]);
            Session::setFlash('success', 'تم تحديث بيانات المريض بنجاح.');
            $this->redirect('patients/show', ['id' => $id]);
        } catch (Exception $e) {
            Session::setFlash('error', 'حدث خطأ أثناء التحديث: ' . $e->getMessage());
            $this->redirect('patients/edit', ['id' => $id]);
        }
    }

    public function addNote(): void {
        $this->authorize('patients.edit');
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        $noteType = $_POST['note_type'] ?? 'general';
        $isAlert = isset($_POST['is_alert']) ? 1 : 0;

        if (!empty($content) && $patientId > 0) {
            $stmt = $this->db->prepare("
                INSERT INTO patient_notes (patient_id, user_id, note_type, content, is_alert, created_at)
                VALUES (:pid, :uid, :ntype, :content, :alert, NOW())
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':uid' => Session::id(),
                ':ntype' => $noteType,
                ':content' => $content,
                ':alert' => $isAlert
            ]);
            Session::setFlash('success', 'تمت إضافة الملاحظة بنجاح.');
        }

        $this->redirect('patients/show', ['id' => $patientId]);
    }

    public function addMedicalHistory(): void {
        $this->authorize('patients.edit');
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $condition = trim($_POST['condition_name'] ?? '');
        $details = trim($_POST['details'] ?? '');

        if (!empty($condition) && $patientId > 0) {
            $stmt = $this->db->prepare("
                INSERT INTO patient_medical_history (patient_id, condition_name, is_present, details, created_at)
                VALUES (:pid, :cond, 1, :details, NOW())
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':cond' => $condition,
                ':details' => $details
            ]);
            Session::setFlash('success', 'تمت إضافة الحالة المرضية.');
        }

        $this->redirect('patients/show', ['id' => $patientId]);
    }

    public function addAllergy(): void {
        $this->authorize('patients.edit');
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $allergyType = trim($_POST['allergy_type'] ?? '');
        $severity = $_POST['severity'] ?? 'moderate';
        $details = trim($_POST['details'] ?? '');

        if (!empty($allergyType) && $patientId > 0) {
            $stmt = $this->db->prepare("
                INSERT INTO patient_allergies (patient_id, allergy_type, severity, details, created_at)
                VALUES (:pid, :atype, :sev, :details, NOW())
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':atype' => $allergyType,
                ':sev' => $severity,
                ':details' => $details
            ]);
            Session::setFlash('success', 'تم تسجيل التحسس بنجاح.');
        }

        $this->redirect('patients/show', ['id' => $patientId]);
    }
}
