<?php
/**
 * DENTAL PRO - Dental Chart Controller (Interactive Odontogram)
 * Supports FDI notation for permanent (11-48) & primary (51-85) teeth,
 * surface-level statuses, historical changes, and AJAX interactive updates.
 */

require_once __DIR__ . '/../../core/Controller.php';

class DentalChartController extends Controller {

    public function index(): void {
        $this->authorize('dental_chart.view');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) {
            Session::setFlash('error', 'يرجى اختيار مريض لعرض مخطط الأسنان.');
            $this->redirect('patients');
        }

        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
        $stmt->execute([':id' => $patientId]);
        $patient = $stmt->fetch();

        if (!$patient) {
            Session::setFlash('error', 'المريض غير موجود.');
            $this->redirect('patients');
        }

        // Fetch current active conditions from dental_chart
        $stmtC = $this->db->prepare("
            SELECT dc.*, u.full_name as updated_by_name
            FROM dental_chart dc
            LEFT JOIN users u ON u.id = dc.last_updated_by
            WHERE dc.patient_id = :pid
        ");
        $stmtC->execute([':pid' => $patientId]);
        $teethRows = $stmtC->fetchAll();

        // Organize teeth conditions by tooth_number and surface
        $chartData = [];
        foreach ($teethRows as $row) {
            $toothNum = (int)$row['tooth_number'];
            $surface = $row['surface'];
            $chartData[$toothNum][$surface] = $row;
            // Also store main condition for the tooth overall
            if ($surface === 'all' || !isset($chartData[$toothNum]['main'])) {
                $chartData[$toothNum]['main'] = $row;
            }
        }

        // Fetch history log
        $stmtH = $this->db->prepare("
            SELECT dch.*, u.full_name as author_name
            FROM dental_chart_history dch
            LEFT JOIN users u ON u.id = dch.updated_by
            WHERE dch.patient_id = :pid
            ORDER BY dch.created_at DESC
            LIMIT 50
        ");
        $stmtH->execute([':pid' => $patientId]);
        $history = $stmtH->fetchAll();

        // Available services for proposed treatments dropdown
        $services = $this->db->query("SELECT id, name, default_price FROM services WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

        $this->render('dental_chart/index', [
            'patient' => $patient,
            'chartData' => $chartData,
            'history' => $history,
            'services' => $services
        ]);
    }

    /**
     * AJAX endpoint to save tooth condition
     */
    public function updateTooth(): void {
        $this->authorize('dental_chart.update');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $toothNumber = (int)($_POST['tooth_number'] ?? 0);
        $toothType = $_POST['tooth_type'] ?? 'permanent';
        $surface = $_POST['surface'] ?? 'all';
        $conditionStatus = $_POST['condition_status'] ?? 'healthy';
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $proposedTreatment = trim($_POST['proposed_treatment'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $visitId = !empty($_POST['visit_id']) ? (int)$_POST['visit_id'] : null;

        if ($patientId <= 0 || $toothNumber <= 0) {
            $this->json(['success' => false, 'message' => 'بيانات المريض أو رقم السن غير صحيحة.'], 400);
        }

        try {
            $this->db->beginTransaction();

            // Upsert into dental_chart
            $stmt = $this->db->prepare("
                INSERT INTO dental_chart (
                    patient_id, tooth_number, tooth_type, surface, 
                    condition_status, diagnosis, proposed_treatment, notes, 
                    last_updated_by, updated_at
                ) VALUES (
                    :pid, :tnum, :ttype, :surf, 
                    :cstatus, :diag, :ptreat, :notes, 
                    :uid, NOW()
                )
                ON DUPLICATE KEY UPDATE 
                    condition_status = VALUES(condition_status),
                    diagnosis = VALUES(diagnosis),
                    proposed_treatment = VALUES(proposed_treatment),
                    notes = VALUES(notes),
                    last_updated_by = VALUES(last_updated_by),
                    updated_at = NOW()
            ");

            $stmt->execute([
                ':pid' => $patientId,
                ':tnum' => $toothNumber,
                ':ttype' => $toothType,
                ':surf' => $surface,
                ':cstatus' => $conditionStatus,
                ':diag' => $diagnosis ?: null,
                ':ptreat' => $proposedTreatment ?: null,
                ':notes' => $notes ?: null,
                ':uid' => Session::id()
            ]);

            // Add entry into dental_chart_history
            $stmtH = $this->db->prepare("
                INSERT INTO dental_chart_history (
                    patient_id, visit_id, tooth_number, condition_status, 
                    procedure_performed, notes, updated_by, created_at
                ) VALUES (
                    :pid, :vid, :tnum, :cstatus, 
                    :proc, :notes, :uid, NOW()
                )
            ");
            $stmtH->execute([
                ':pid' => $patientId,
                ':vid' => $visitId,
                ':tnum' => $toothNumber,
                ':cstatus' => $conditionStatus,
                ':proc' => $proposedTreatment ?: $conditionStatus,
                ':notes' => $notes ?: null,
                ':uid' => Session::id()
            ]);

            $this->db->commit();

            Security::logAudit(Session::id(), 'update', 'dental_chart', $patientId, null, [
                'tooth' => $toothNumber,
                'status' => $conditionStatus,
                'surface' => $surface
            ]);

            $this->json([
                'success' => true,
                'message' => "تم تحديث حالة السن رقم $toothNumber بنجاح.",
                'data' => [
                    'tooth_number' => $toothNumber,
                    'surface' => $surface,
                    'condition_status' => $conditionStatus
                ]
            ]);

        } catch (Exception $e) {
            $this->db->rollBack();
            $this->json(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()], 500);
        }
    }
}
