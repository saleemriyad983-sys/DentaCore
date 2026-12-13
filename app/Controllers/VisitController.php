<?php
/**
 * DENTAL PRO - Visit Controller (Medical Records)
 * Clinical visits, examinations, diagnoses, vital signs, and history tracking
 */

require_once __DIR__ . '/../../core/Controller.php';

class VisitController extends Controller {

    public function create(): void {
        $this->authorize('medical.create');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        $appointmentId = (int)($_GET['appointment_id'] ?? 0);

        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
        $stmt->execute([':id' => $patientId]);
        $patient = $stmt->fetch();

        if (!$patient) {
            Session::setFlash('error', 'يرجى تحديد مريض لإنشاء الزيارة الطبية.');
            $this->redirect('patients');
        }

        // Fetch doctors
        $doctors = $this->db->query("
            SELECT d.id, u.full_name, d.specialization 
            FROM doctors d 
            INNER JOIN users u ON u.id = d.user_id 
            WHERE u.status = 'active'
        ")->fetchAll();

        // Common Dental Services for quick reference
        $services = $this->db->query("SELECT id, name, category, default_price FROM services WHERE is_active = 1 ORDER BY category ASC, name ASC")->fetchAll();

        $this->render('visits/create', [
            'patient' => $patient,
            'appointmentId' => $appointmentId,
            'doctors' => $doctors,
            'services' => $services
        ]);
    }

    public function store(): void {
        $this->authorize('medical.create');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $chiefComplaint = trim($_POST['chief_complaint'] ?? '');
        $examination = trim($_POST['clinical_examination'] ?? '');
        $diagnosisSummary = trim($_POST['diagnosis_summary'] ?? '');
        $doctorNotes = trim($_POST['doctor_notes'] ?? '');

        // Vitals
        $bpSystolic = !empty($_POST['bp_systolic']) ? (int)$_POST['bp_systolic'] : null;
        $bpDiastolic = !empty($_POST['bp_diastolic']) ? (int)$_POST['bp_diastolic'] : null;
        $heartRate = !empty($_POST['heart_rate']) ? (int)$_POST['heart_rate'] : null;
        $temp = !empty($_POST['temperature']) ? (float)$_POST['temperature'] : null;
        $sugar = !empty($_POST['blood_sugar']) ? (int)$_POST['blood_sugar'] : null;

        if ($patientId <= 0 || $doctorId <= 0 || empty($chiefComplaint)) {
            Session::setFlash('error', 'الشكوى الرئيسية وبيانات المريض والطبيب حقول إلزامية.');
            $this->redirect('visits/create', ['patient_id' => $patientId]);
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO visits (
                    patient_id, doctor_id, appointment_id, visit_date, 
                    chief_complaint, clinical_examination, diagnosis_summary, 
                    doctor_notes, status, created_at
                ) VALUES (
                    :pid, :did, :aid, NOW(), 
                    :cc, :exam, :diag, 
                    :notes, 'completed', NOW()
                )
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':did' => $doctorId,
                ':aid' => $appointmentId > 0 ? $appointmentId : null,
                ':cc' => $chiefComplaint,
                ':exam' => $examination ?: null,
                ':diag' => $diagnosisSummary ?: null,
                ':notes' => $doctorNotes ?: null
            ]);
            $visitId = (int)$this->db->lastInsertId();

            // Record vitals if provided
            if ($bpSystolic || $bpDiastolic || $heartRate || $temp || $sugar) {
                $stmtV = $this->db->prepare("
                    INSERT INTO patient_vitals (
                        patient_id, visit_id, bp_systolic, bp_diastolic, 
                        heart_rate, temperature, blood_sugar, recorded_at
                    ) VALUES (
                        :pid, :vid, :bps, :bpd, 
                        :hr, :temp, :sugar, NOW()
                    )
                ");
                $stmtV->execute([
                    ':pid' => $patientId,
                    ':vid' => $visitId,
                    ':bps' => $bpSystolic,
                    ':bpd' => $bpDiastolic,
                    ':hr' => $heartRate,
                    ':temp' => $temp,
                    ':sugar' => $sugar
                ]);
            }

            // Insert specific diagnosis if provided
            if (!empty($diagnosisSummary)) {
                $stmtD = $this->db->prepare("
                    INSERT INTO diagnoses (visit_id, patient_id, diagnosis_text, severity, notes, created_at)
                    VALUES (:vid, :pid, :dtext, 'moderate', :dnotes, NOW())
                ");
                $stmtD->execute([
                    ':vid' => $visitId,
                    ':pid' => $patientId,
                    ':dtext' => $diagnosisSummary,
                    ':dnotes' => $doctorNotes ?: null
                ]);
            }

            // If linked to an appointment, mark appointment as completed
            if ($appointmentId > 0) {
                $stmtA = $this->db->prepare("UPDATE appointments SET status = 'completed', updated_at = NOW() WHERE id = :aid");
                $stmtA->execute([':aid' => $appointmentId]);
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'visits', $visitId, null, ['patient_id' => $patientId, 'chief_complaint' => $chiefComplaint]);
            Session::setFlash('success', 'تم حفظ السجل الطبي للزيارة بنجاح.');
            $this->redirect('visits/show', ['id' => $visitId]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل حفظ الزيارة: ' . $e->getMessage());
            $this->redirect('visits/create', ['patient_id' => $patientId]);
        }
    }

    public function show(): void {
        $this->authorize('medical.view');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("
            SELECT v.*, 
                   p.full_name as patient_name, p.patient_number, p.phone as patient_phone, p.gender, p.date_of_birth,
                   u.full_name as doctor_name, d.specialization
            FROM visits v
            INNER JOIN patients p ON p.id = v.patient_id
            INNER JOIN doctors d ON d.id = v.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE v.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $visit = $stmt->fetch();

        if (!$visit) {
            Session::setFlash('error', 'سجل الزيارة غير موجود.');
            $this->redirect('patients');
        }

        // Vitals
        $stmtV = $this->db->prepare("SELECT * FROM patient_vitals WHERE visit_id = :id");
        $stmtV->execute([':id' => $id]);
        $vitals = $stmtV->fetch();

        // Diagnoses
        $stmtD = $this->db->prepare("SELECT * FROM diagnoses WHERE visit_id = :id");
        $stmtD->execute([':id' => $id]);
        $diagnoses = $stmtD->fetchAll();

        // Linked Prescriptions
        $stmtP = $this->db->prepare("
            SELECT pr.*, 
                (SELECT COUNT(*) FROM prescription_items pi WHERE pi.prescription_id = pr.id) as items_count
            FROM prescriptions pr 
            WHERE pr.visit_id = :id
        ");
        $stmtP->execute([':id' => $id]);
        $prescriptions = $stmtP->fetchAll();

        // Linked Invoices
        $stmtI = $this->db->prepare("SELECT * FROM invoices WHERE visit_id = :id");
        $stmtI->execute([':id' => $id]);
        $invoices = $stmtI->fetchAll();

        $this->render('visits/show', [
            'visit' => $visit,
            'vitals' => $vitals,
            'diagnoses' => $diagnoses,
            'prescriptions' => $prescriptions,
            'invoices' => $invoices
        ]);
    }
}
