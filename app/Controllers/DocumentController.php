<?php
/**
 * DENTAL PRO - Document & X-Ray Controller
 * Secure file storage outside public directory with MIME validation and permission-guarded download
 */

require_once __DIR__ . '/../../core/Controller.php';

class DocumentController extends Controller {

    public function upload(): void {
        $this->authorize('patients.edit');

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $visitId = !empty($_POST['visit_id']) ? (int)$_POST['visit_id'] : null;
        $description = trim($_POST['description'] ?? '');

        if ($patientId <= 0 || empty($_FILES['document']['name'])) {
            Session::setFlash('error', 'يرجى اختيار ملف صالح لتسجيله.');
            $this->redirect('patients/show', ['id' => $patientId]);
        }

        $file = $_FILES['document'];

        // File upload error check
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('error', 'حدث خطأ أثناء رفع الملف. كود الخطأ: ' . $file['error']);
            $this->redirect('patients/show', ['id' => $patientId]);
        }

        // Limit size (e.g. 15MB)
        if ($file['size'] > 15 * 1024 * 1024) {
            Session::setFlash('error', 'حجم الملف يتجاوز الحد الأقصى المسموح به (15 ميجابايت).');
            $this->redirect('patients/show', ['id' => $patientId]);
        }

        // Real MIME type verification using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'application/pdf' => 'pdf'
        ];

        if (!array_key_exists($mimeType, $allowedMimes)) {
            Session::setFlash('error', 'نوع الملف غير مدعوم. الأنواع المسموح بها هي: JPG, PNG, PDF فقط.');
            $this->redirect('patients/show', ['id' => $patientId]);
        }

        // Generate sanitized unique storage filename
        $ext = $allowedMimes[$mimeType];
        $storageDir = dirname(__DIR__, 2) . '/storage/documents';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0750, true);
        }

        $uniqueName = sprintf("doc_%d_%s.%s", $patientId, bin2hex(random_bytes(8)), $ext);
        $destination = $storageDir . '/' . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            Session::setFlash('error', 'تعذر نقل الملف إلى مجلد التخزين الآمن.');
            $this->redirect('patients/show', ['id' => $patientId]);
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO patient_files (
                    patient_id, visit_id, file_name, original_name, 
                    file_type, file_size, storage_path, description, uploaded_by, created_at
                ) VALUES (
                    :pid, :vid, :fname, :oname, 
                    :ftype, :fsize, :spath, :desc, :uid, NOW()
                )
            ");
            $stmt->execute([
                ':pid' => $patientId,
                ':vid' => $visitId,
                ':fname' => $uniqueName,
                ':oname' => mb_substr($file['name'], 0, 200),
                ':ftype' => $mimeType,
                ':fsize' => $file['size'],
                ':spath' => $destination,
                ':desc' => $description ?: null,
                ':uid' => Session::id()
            ]);

            Security::logAudit(Session::id(), 'upload_document', 'patients', $patientId, null, ['file' => $uniqueName]);
            Session::setFlash('success', 'تم رفع الملف وحفظه بأمان.');

        } catch (Exception $e) {
            @unlink($destination);
            Session::setFlash('error', 'فشل حفظ بيانات الملف في قاعدة البيانات: ' . $e->getMessage());
        }

        $this->redirect('patients/show', ['id' => $patientId]);
    }

    public function download(): void {
        $this->authorize('patients.view');

        $id = (int)($_GET['id'] ?? 0);
        $stmt = $this->db->prepare("SELECT * FROM patient_files WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $file = $stmt->fetch();

        if (!$file || !file_exists($file['storage_path'])) {
            http_response_code(404);
            die("الملف غير متوفر في الخادم.");
        }

        header('Content-Type: ' . $file['file_type']);
        header('Content-Disposition: inline; filename="' . basename($file['original_name']) . '"');
        header('Content-Length: ' . filesize($file['storage_path']));
        header('Cache-Control: private, max-age=3600');

        readfile($file['storage_path']);
        exit;
    }
}
