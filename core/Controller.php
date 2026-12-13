<?php
/**
 * DENTAL PRO - Base Controller
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Helpers/Security.php';
require_once __DIR__ . '/../app/Helpers/Session.php';

abstract class Controller {

    protected PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Render a view file inside an application layout
     */
    protected function render(string $viewPath, array $data = [], string $layout = 'main'): void {
        // Extract variables to view scope
        extract($data);

        // Standard global view variables
        $currentUser = Session::user();
        $flashMessages = Session::getFlash();
        $csrfToken = Security::csrfToken();
        $csrfField = Security::csrfField();

        // Fetch unread notifications count for header
        $unreadNotifications = 0;
        if ($currentUser) {
            try {
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) FROM notifications 
                    WHERE (user_id = :uid OR user_id IS NULL) AND is_read = 0
                ");
                $stmt->execute([':uid' => $currentUser['id']]);
                $unreadNotifications = (int)$stmt->fetchColumn();
            } catch (Exception $e) {}
        }

        // Buffer the view content
        $viewFile = __DIR__ . '/../resources/views/' . $viewPath . '.php';
        if (!file_exists($viewFile)) {
            die("Error: View file not found: " . Security::e($viewPath));
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // If no layout is requested, output content directly
        if ($layout === 'none') {
            echo $content;
            return;
        }

        // Render through layout
        $layoutFile = __DIR__ . '/../resources/views/layouts/' . $layout . '.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Output JSON Response
     */
    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redirect to route
     */
    protected function redirect(string $route, array $params = []): void {
        $url = route_url($route, $params);
        header("Location: $url");
        exit;
    }

    /**
     * Enforce permission or abort
     */
    protected function authorize(string $permission): void {
        if (!Session::can($permission)) {
            http_response_code(403);
            $this->render('errors/403', ['permission' => $permission], 'main');
            exit;
        }
    }
}
