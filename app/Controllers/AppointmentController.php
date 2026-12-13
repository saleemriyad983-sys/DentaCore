<?php
/**
 * DENTAL PRO - Appointment Controller
 * Conflict-free appointment booking, status progression, and calendar management
 */

require_once __DIR__ . '/../../core/Controller.php';

class AppointmentController extends Controller {

    public function index(): void {
        $this->authorize('appointments.view');

        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $statusFilter = $_GET['status'] ?? 'all';
        $doctorId = (int)($_GET['doctor_id'] ?? 0);

        $query = "
            SELECT a.*, 
                   p.full_name as patient_name, p.phone as patient_phone, p.patient_number,
                   u.full_name as doctor_name
            FROM appointments a
            INNER JOIN patients p ON p.id = a.patient_id
            INNER JOIN doctors d ON d.id = a.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($selectedDate)) {
            $query .= " AND a.appointment_date = :adate";
            $params[':adate'] = $selectedDate;
        }

        if ($statusFilter !== 'all') {
            $query .= " AND a.status = :status";
            $params[':status'] = $statusFilter;
        }

        if ($doctorId > 0) {
            $query .= " AND a.doctor_id = :doc_id";
            $params[':doc_id'] = $doctorId;
        }

        $query .= " ORDER BY a.appointment_date ASC, a.start_time ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();

        // Get doctors for filter dropdown
        $stmtD = $this->db->query("
            SELECT d.id, u.full_name 
            FROM doctors d
            INNER JOIN users u ON u.id = d.user_id
            WHERE u.status = 'active'
        ");
        $doctors = $stmtD->fetchAll();

        // Get count of statuses for the selected day
        $stmtCounts = $this->db->prepare("
            SELECT status, COUNT(*) as count 
            FROM appointments 
            WHERE appointment_date = :adate 
            GROUP BY status
        ");
        $stmtCounts->execute([':adate' => $selectedDate]);
        $statusCounts = $stmtCounts->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->render('appointments/index', [
            'appointments' => $appointments,
            'selectedDate' => $selectedDate,
            'statusFilter' => $statusFilter,
            'doctorId' => $doctorId,
            'doctors' => $doctors,
            'statusCounts' => $statusCounts
        ]);
    }

    public function create(): void {
        $this->authorize('appointments.create');

        $preSelectedPatientId = (int)($_GET['patient_id'] ?? 0);
        $selectedPatient = null;
        if ($preSelectedPatientId > 0) {
            $stmt = $this->db->prepare("SELECT id, full_name, patient_number, phone FROM patients WHERE id = :id");
            $stmt->execute([':id' => $preSelectedPatientId]);
            $selectedPatient = $stmt->fetch();
        }

        // Active doctors
        $stmtD = $this->db->query("
            SELECT d.id, u.full_name, d.specialization 
            FROM doctors d 
            INNER JOIN users u ON u.id = d.user_id 
            WHERE u.status = 'active'
        ");
        $doctors = $stmtD->fetchAll();

        // Active patients for search
        $patients = $this->db->query("SELECT id, full_name, patient_number, phone FROM patients WHERE status = 'active' ORDER BY full_name ASC LIMIT 100")->fetchAll();

        $this->render('appointments/create', [
            'doctors' => $doctors,
            'patients' => $patients,
            'selectedPatient' => $selectedPatient
        ]);
    }

    public function store(): void {
        $this->authorize('appointments.create');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $duration = (int)($_POST['duration_minutes'] ?? 30);
        $reason = trim($_POST['reason'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($patientId <= 0 || $doctorId <= 0 || empty($appointmentDate) || empty($startTime)) {
            Session::setFlash('error', 'يرجى ملء جميع الحقول الإلزامية للموعد.');
            $this->redirect('appointments/create');
        }

        // Calculate end time
        $startTimestamp = strtotime("$appointmentDate $startTime");
        $endTime = date('H:i:s', $startTimestamp + ($duration * 60));

        // 1. Conflict Check: Ensure doctor has no overlapping active appointment
        $stmtCheck = $this->db->prepare("
            SELECT COUNT(*) FROM appointments 
            WHERE doctor_id = :doc_id 
              AND appointment_date = :adate 
              AND status NOT IN ('cancelled', 'no_show')
              AND (
                  (start_time < :end_time AND end_time > :start_time)
              )
        ");
        $stmtCheck->execute([
            ':doc_id' => $doctorId,
            ':adate' => $appointmentDate,
            ':start_time' => $startTime,
            ':end_time' => $endTime
        ]);

        if ((int)$stmtCheck->fetchColumn() > 0) {
            Session::setFlash('error', 'يوجد تعارض في المواعيد: الطبيب لديه موعد محجوز في هذه الفترة الزمنية. يرجى اختيار وقت آخر.');
            $this->redirect('appointments/create', ['patient_id' => $patientId]);
        }

        // Generate appointment number (APT-YYYY-XXXX)
        $stmtMax = $this->db->query("SELECT MAX(id) FROM appointments");
        $nextId = ((int)$stmtMax->fetchColumn()) + 1;
        $aptNumber = sprintf("APT-%s-%04d", date('Y'), $nextId);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO appointments (
                    appointment_number, patient_id, doctor_id, appointment_date, 
                    start_time, end_time, duration_minutes, reason, status, notes, created_by, created_at
                ) VALUES (
                    :num, :pid, :did, :adate, 
                    :stime, :etime, :dur, :reason, 'pending', :notes, :cby, NOW()
                )
            ");
            $stmt->execute([
                ':num' => $aptNumber,
                ':pid' => $patientId,
                ':did' => $doctorId,
                ':adate' => $appointmentDate,
                ':stime' => $startTime,
                ':etime' => $endTime,
                ':dur' => $duration,
                ':reason' => $reason ?: null,
                ':notes' => $notes ?: null,
                ':cby' => Session::id()
            ]);
            $aptId = (int)$this->db->lastInsertId();

            // Record initial status history
            $stmtH = $this->db->prepare("
                INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by, notes, changed_at)
                VALUES (:aid, 'none', 'pending', :cby, 'حجز موعد جديد', NOW())
            ");
            $stmtH->execute([
                ':aid' => $aptId,
                ':cby' => Session::id()
            ]);

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'appointments', $aptId, null, ['apt_number' => $aptNumber, 'date' => $appointmentDate]);
            Session::setFlash('success', "تم حجز الموعد بنجاح برقم: $aptNumber");
            $this->redirect('appointments', ['date' => $appointmentDate]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل حفظ الموعد: ' . $e->getMessage());
            $this->redirect('appointments/create');
        }
    }

    public function updateStatus(): void {
        $this->authorize('appointments.status');

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        $notes = trim($_POST['notes'] ?? '');

        $validStatuses = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show'];
        if (!in_array($newStatus, $validStatuses, true) || $appointmentId <= 0) {
            Session::setFlash('error', 'الحالة المطلوبة غير صالحة.');
            $this->redirect('appointments');
        }

        $stmt = $this->db->prepare("SELECT * FROM appointments WHERE id = :id");
        $stmt->execute([':id' => $appointmentId]);
        $apt = $stmt->fetch();

        if (!$apt) {
            Session::setFlash('error', 'الموعد غير موجود.');
            $this->redirect('appointments');
        }

        $oldStatus = $apt['status'];

        try {
            $this->db->beginTransaction();

            $stmtUp = $this->db->prepare("UPDATE appointments SET status = :status, updated_at = NOW() WHERE id = :id");
            $stmtUp->execute([':status' => $newStatus, ':id' => $appointmentId]);

            $stmtH = $this->db->prepare("
                INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by, notes, changed_at)
                VALUES (:aid, :old_s, :new_s, :uid, :notes, NOW())
            ");
            $stmtH->execute([
                ':aid' => $appointmentId,
                ':old_s' => $oldStatus,
                ':new_s' => $newStatus,
                ':uid' => Session::id(),
                ':notes' => $notes ?: "تغيير الحالة من $oldStatus إلى $newStatus"
            ]);

            $this->db->commit();

            Security::logAudit(Session::id(), 'status_change', 'appointments', $appointmentId, ['old' => $oldStatus], ['new' => $newStatus]);
            Session::setFlash('success', 'تم تحديث حالة الموعد بنجاح.');

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'حدث خطأ أثناء تحديث حالة الموعد: ' . $e->getMessage());
        }

        $this->redirect('appointments', ['date' => $apt['appointment_date']]);
    }
}
