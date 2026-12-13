<?php
/**
 * DENTAL PRO - Core Router
 */

require_once __DIR__ . '/../app/Helpers/Session.php';
require_once __DIR__ . '/../app/Helpers/Security.php';

class Router {
    private array $routes = [];
    private array $publicRoutes = ['login', 'login.submit'];

    public function get(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, string $handler, array $middleware = []): void {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, string $handler, array $middleware): void {
        $path = trim($path, '/');
        $this->routes[$method][$path] = [
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }

    /**
     * Resolve and dispatch incoming HTTP request
     */
    public function dispatch(): void {
        Session::start();

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $route = $_GET['route'] ?? '';
        $route = trim($route, '/');

        // Verify CSRF token on all POST requests
        if ($method === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!Security::validateCsrf($token)) {
                http_response_code(419);
                die("Error 419: رمز حماية CSRF منتهي الصلاحية أو غير صالح. يرجى تحديث الصفحة والمحاولة مجدداً.");
            }
        }

        // Authentication guard
        if (!in_array($route, $this->publicRoutes, true)) {
            if (!Session::check()) {
                $loginUrl = route_url('login');
                header("Location: $loginUrl");
                exit;
            }
        } else {
            // If already logged in and visiting login page, redirect to dashboard
            if (Session::check() && ($route === 'login' || $route === '')) {
                $dashboardUrl = route_url('dashboard');
                header("Location: $dashboardUrl");
                exit;
            }
        }

        // Match route
        if (isset($this->routes[$method][$route])) {
            $match = $this->routes[$method][$route];
            $this->executeHandler($match['handler'], $match['middleware']);
            return;
        }

        // 404 Not Found
        http_response_code(404);
        echo "<div style='text-align:center; padding:50px; font-family:sans-serif; direction:rtl;'>";
        echo "<h2>404 - الصفحة غير موجودة</h2>";
        echo "<p>الصفحة المطلوبة [ " . Security::e($route) . " ] غير متوفرة في النظام.</p>";
        echo "<a href='" . route_url('dashboard') . "' style='display:inline-block; padding:10px 20px; background:#0284c7; color:#fff; text-decoration:none; border-radius:5px;'>العودة للوحة التحكم</a>";
        echo "</div>";
    }

    private function executeHandler(string $handler, array $middleware): void {
        [$controllerName, $action] = explode('@', $handler);
        $controllerFile = __DIR__ . '/../app/Controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {
            die("Controller file not found: " . Security::e($controllerName));
        }

        require_once $controllerFile;

        if (!class_exists($controllerName)) {
            die("Controller class not found: " . Security::e($controllerName));
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $action)) {
            die("Action not found: " . Security::e($action));
        }

        // Execute controller method
        $controller->$action();
    }
}
