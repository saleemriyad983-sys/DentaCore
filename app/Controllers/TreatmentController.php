<?php
/**
 * DENTAL PRO - Treatment & Services Controller
 * Dynamic dental services, pricing, and treatment plans with prioritized item tracking
 */

require_once __DIR__ . '/../../core/Controller.php';

class TreatmentController extends Controller {

    // ==========================================
    // SERVICES & PRICING
    // ==========================================

    public function services(): void {
        $this->authorize('services.manage');

        $category = $_GET['category'] ?? 'all';
        $query = "SELECT * FROM services WHERE 1=1";
        $params = [];

        if ($category !== 'all') {
            $query .= " AND category = :cat";
            $params[':cat'] = $category;
        }

        $query .= " ORDER BY category ASC, name ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $services = $stmt->fetchAll();

        // Get distinct categories
        $categories = $this->db->query("SELECT DISTINCT category FROM services ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

        $this->render('treatments/services', [
            'services' => $services,
            'categories' => $categories,
            'selectedCategory' => $category
        ]);
    }

    public function storeService(): void {
        $this->authorize('services.manage');

        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'عام');
        $code = trim($_POST['code'] ?? '');
        $price = (float)($_POST['default_price'] ?? 0);
        $duration = (int)($_POST['duration_minutes'] ?? 30);
        $description = trim($_POST['description'] ?? '');

        if (empty($name) || $price < 0) {
            Session::setFlash('error', 'يرجى إدخال اسم الخدمة وسعر صحيح.');
            $this->redirect('services');
        }

        if (empty($code)) {
            $stmtM = $this->db->query("SELECT MAX(id) FROM services");
            $nextId = ((int)$stmtM->fetchColumn()) + 1;
            $code = sprintf("SRV-%03d", $nextId);
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO services (category, code, name, description, default_price, duration_minutes, is_active, created_at)
                VALUES (:cat, :code, :name, :desc, :price, :dur, 1, NOW())
            ");
            $stmt->execute([
                ':cat' => $category,
                ':code' => $code,
                ':name' => $name,
                ':desc' => $description ?: null,
                ':price' => $price,
                ':dur' => $duration
            ]);

            Security::logAudit(Session::id(), 'create', 'services', (int)$this->db->lastInsertId(), null, ['name' => $name, 'price' => $price]);
            Session::setFlash('success', 'تمت إضافة الخدمة بنجاح.');
        } catch (Exception $e) {
            Session::setFlash('error', 'فشل إضافة الخدمة: ' . $e->getMessage());
        }

        $this->redirect('services');
    }

    public function updateService(): void {
        $this->authorize('services.manage');

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = (float)($_POST['default_price'] ?? 0);
        $duration = (int)($_POST['duration_minutes'] ?? 30);
        $description = trim($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || empty($name)) {
            Session::setFlash('error', 'بيانات الخدمة غير صحيحة.');
            $this->redirect('services');
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE services SET
                    name = :name,
                    category = :cat,
                    default_price = :price,
                    duration_minutes = :dur,
                    description = :desc,
                    is_active = :active
                WHERE id = :id
            ");
            $stmt->execute([
                ':name' => $name,
                ':cat' => $category,
                ':price' => $price,
                ':dur' => $duration,
                ':desc' => $description ?: null,
                ':active' => $isActive,
                ':id' => $id
            ]);

            Security::logAudit(Session::id(), 'update', 'services', $id, null, ['name' => $name, 'price' => $price]);
            Session::setFlash('success', 'تم تحديث بيانات الخدمة.');
        } catch (Exception $e) {
            Session::setFlash('error', 'فشل تحديث الخدمة: ' . $e->getMessage());
        }

        $this->redirect('services');
    }

    // ==========================================
    // TREATMENT PLANS
    // ==========================================

    public function plans(): void {
        $this->authorize('treatment_plans.create');

        $patientId = (int)($_GET['patient_id'] ?? 0);
        $query = "
            SELECT tp.*, p.full_name as patient_name, p.patient_number, u.full_name as doctor_name,
                (SELECT COUNT(*) FROM treatment_plan_items tpi WHERE tpi.plan_id = tp.id) as items_count,
                (SELECT COUNT(*) FROM treatment_plan_items tpi WHERE tpi.plan_id = tp.id AND tpi.status = 'completed') as completed_items_count
            FROM treatment_plans tp
            INNER JOIN patients p ON p.id = tp.patient_id
            INNER JOIN doctors d ON d.id = tp.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE 1=1
        ";
        $params = [];

        if ($patientId > 0) {
            $query .= " AND tp.patient_id = :pid";
            $params[':pid'] = $patientId;
        }

        $query .= " ORDER BY tp.id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $plans = $stmt->fetchAll();

        $this->render('treatments/plans', [
            'plans' => $plans,
            'patientId' => $patientId
        ]);
    }

    public function createPlan(): void {
        $this->authorize('treatment_plans.create');

        $patientId = (int)($_GET['patient_id'] ?? 0);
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
        $services = $this->db->query("SELECT id, name, category, default_price FROM services WHERE is_active = 1 ORDER BY category ASC, name ASC")->fetchAll();

        $this->render('treatments/create_plan', [
            'selectedPatient' => $patient,
            'patients' => $patients,
            'doctors' => $doctors,
            'services' => $services
        ]);
    }

    public function storePlan(): void {
        $this->authorize('treatment_plans.create');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d');
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        if ($patientId <= 0 || $doctorId <= 0 || empty($title) || empty($items)) {
            Session::setFlash('error', 'يرجى تحديد المريض والطبيب وعنوان الخطة وبند علاجي واحد على الأقل.');
            $this->redirect('treatment_plans/create', ['patient_id' => $patientId]);
        }

        try {
            $this->db->beginTransaction();

            $totalEstimated = 0;
            foreach ($items as $item) {
                $totalEstimated += (float)($item['cost'] ?? 0);
            }

            $stmt = $this->db->prepare("
                INSERT INTO treatment_plans (patient_id, doctor_id, title, estimated_cost, status, start_date, notes, created_at)
                VALUES (:pid, :did, :title, :cost, 'proposed', :sdate, :notes, NOW())
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':did' => $doctorId,
                ':title' => $title,
                ':cost' => $totalEstimated,
                ':sdate' => $startDate,
                ':notes' => $notes ?: null
            ]);
            $planId = (int)$this->db->lastInsertId();

            $stmtItem = $this->db->prepare("
                INSERT INTO treatment_plan_items (plan_id, service_id, tooth_number, cost, priority, status, notes)
                VALUES (:plid, :sid, :tnum, :cost, :prio, 'pending', :notes)
            ");

            foreach ($items as $item) {
                $serviceId = (int)($item['service_id'] ?? 0);
                if ($serviceId > 0) {
                    $stmtItem->execute([
                        ':plid' => $planId,
                        ':sid' => $serviceId,
                        ':tnum' => !empty($item['tooth_number']) ? (int)$item['tooth_number'] : null,
                        ':cost' => (float)($item['cost'] ?? 0),
                        ':prio' => $item['priority'] ?? 'medium',
                        ':notes' => !empty($item['notes']) ? trim($item['notes']) : null
                    ]);
                }
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'treatment_plans', $planId, null, ['title' => $title, 'cost' => $totalEstimated]);
            Session::setFlash('success', 'تم حفظ الخطة العلاجية بنجاح.');
            $this->redirect('treatment_plans/show', ['id' => $planId]);

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل حفظ الخطة: ' . $e->getMessage());
            $this->redirect('treatment_plans/create', ['patient_id' => $patientId]);
        }
    }

    public function showPlan(): void {
        $this->authorize('treatment_plans.create');
        $id = (int)($_GET['id'] ?? 0);

        $stmt = $this->db->prepare("
            SELECT tp.*, p.full_name as patient_name, p.patient_number, p.phone, u.full_name as doctor_name
            FROM treatment_plans tp
            INNER JOIN patients p ON p.id = tp.patient_id
            INNER JOIN doctors d ON d.id = tp.doctor_id
            INNER JOIN users u ON u.id = d.user_id
            WHERE tp.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $plan = $stmt->fetch();

        if (!$plan) {
            Session::setFlash('error', 'الخطة العلاجية غير موجودة.');
            $this->redirect('treatment_plans');
        }

        $stmtItems = $this->db->prepare("
            SELECT tpi.*, s.name as service_name, s.code as service_code
            FROM treatment_plan_items tpi
            INNER JOIN services s ON s.id = tpi.service_id
            WHERE tpi.plan_id = :id
            ORDER BY FIELD(tpi.priority, 'high', 'medium', 'low'), tpi.id ASC
        ");
        $stmtItems->execute([':id' => $id]);
        $items = $stmtItems->fetchAll();

        $this->render('treatments/show_plan', [
            'plan' => $plan,
            'items' => $items
        ]);
    }

    public function updatePlanStatus(): void {
        $this->authorize('treatment_plans.edit');

        $planId = (int)($_POST['plan_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $validStatuses = ['proposed', 'approved', 'in_progress', 'completed', 'cancelled'];

        if ($planId > 0 && in_array($status, $validStatuses, true)) {
            $stmt = $this->db->prepare("UPDATE treatment_plans SET status = :status, updated_at = NOW() WHERE id = :id");
            $stmt->execute([':status' => $status, ':id' => $planId]);

            Security::logAudit(Session::id(), 'update_status', 'treatment_plans', $planId, null, ['status' => $status]);
            Session::setFlash('success', 'تم تحديث حالة الخطة العلاجية.');
        }

        $this->redirect('treatment_plans/show', ['id' => $planId]);
    }
}
