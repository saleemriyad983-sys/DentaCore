<?php
/**
 * DENTAL PRO - Dashboard Controller
 * Real-time clinical and financial metrics, Charts data, and Activity feed
 */

require_once __DIR__ . '/../../core/Controller.php';

class DashboardController extends Controller {

    public function index(): void {
        $this->authorize('dashboard.view');

        // 1. Metric: Total active patients
        $stmt = $this->db->query("SELECT COUNT(*) FROM patients WHERE status = 'active'");
        $totalPatients = (int)$stmt->fetchColumn();

        // 2. Metric: New patients this month
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM patients 
            WHERE status = 'active' 
              AND registration_date >= DATE_FORMAT(NOW(), '%Y-%m-01')
        ");
        $newPatientsThisMonth = (int)$stmt->fetchColumn();

        // 3. Metric: Today's appointments
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM appointments 
            WHERE appointment_date = CURDATE() 
              AND status != 'cancelled'
        ");
        $todayAppointments = (int)$stmt->fetchColumn();

        // 4. Metric: Upcoming appointments
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM appointments 
            WHERE appointment_date > CURDATE() 
              AND status NOT IN ('cancelled', 'completed')
        ");
        $upcomingAppointments = (int)$stmt->fetchColumn();

        // 5. Metric: Completed visits today
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM visits 
            WHERE DATE(visit_date) = CURDATE()
        ");
        $completedVisitsToday = (int)$stmt->fetchColumn();

        // 6. Metric: Today's revenue (Payments received)
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(amount), 0) FROM payments 
            WHERE DATE(payment_date) = CURDATE()
        ");
        $todayRevenue = (float)$stmt->fetchColumn();

        // 7. Metric: Today's expenses
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(amount), 0) FROM expenses 
            WHERE expense_date = CURDATE()
        ");
        $todayExpenses = (float)$stmt->fetchColumn();

        // 8. Metric: Total Outstanding Debt (Unpaid & Partially Paid Invoices)
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(remaining_amount), 0) FROM invoices 
            WHERE status IN ('unpaid', 'partially_paid')
        ");
        $outstandingDebt = (float)$stmt->fetchColumn();

        // 9. Metric: Low stock inventory alerts
        $stmt = $this->db->query("
            SELECT COUNT(*) FROM inventory_items 
            WHERE current_quantity <= min_quantity
        ");
        $lowStockCount = (int)$stmt->fetchColumn();

        // 10. Today's appointments list for the dashboard widget
        $stmt = $this->db->prepare("
            SELECT a.*, p.full_name as patient_name, p.phone as patient_phone, d_user.full_name as doctor_name
            FROM appointments a
            INNER JOIN patients p ON p.id = a.patient_id
            INNER JOIN doctors d ON d.id = a.doctor_id
            INNER JOIN users d_user ON d_user.id = d.user_id
            WHERE a.appointment_date = CURDATE()
            ORDER BY a.start_time ASC
            LIMIT 6
        ");
        $stmt->execute();
        $todayAppointmentsList = $stmt->fetchAll();

        // 11. Recent registered patients
        $stmt = $this->db->query("
            SELECT * FROM patients 
            ORDER BY id DESC 
            LIMIT 5
        ");
        $recentPatients = $stmt->fetchAll();

        // 12. Recent audit logs / clinic operations
        $stmt = $this->db->query("
            SELECT a.*, u.full_name as user_name
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.user_id
            ORDER BY a.id DESC
            LIMIT 6
        ");
        $recentLogs = $stmt->fetchAll();

        // 13. Monthly Revenue Chart (Last 6 Months)
        $stmt = $this->db->query("
            SELECT 
                DATE_FORMAT(payment_date, '%Y-%m') as ym,
                DATE_FORMAT(payment_date, '%b %Y') as month_label,
                COALESCE(SUM(amount), 0) as total
            FROM payments
            WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY ym, month_label
            ORDER BY ym ASC
        ");
        $monthlyRevenueData = $stmt->fetchAll();

        // 14. Top services distribution
        $stmt = $this->db->query("
            SELECT s.name as service_name, COUNT(ii.id) as count
            FROM invoice_items ii
            INNER JOIN services s ON s.id = ii.service_id
            GROUP BY s.id, s.name
            ORDER BY count DESC
            LIMIT 5
        ");
        $topServices = $stmt->fetchAll();

        $this->render('dashboard/index', [
            'totalPatients' => $totalPatients,
            'newPatientsThisMonth' => $newPatientsThisMonth,
            'todayAppointments' => $todayAppointments,
            'upcomingAppointments' => $upcomingAppointments,
            'completedVisitsToday' => $completedVisitsToday,
            'todayRevenue' => $todayRevenue,
            'todayExpenses' => $todayExpenses,
            'outstandingDebt' => $outstandingDebt,
            'lowStockCount' => $lowStockCount,
            'todayAppointmentsList' => $todayAppointmentsList,
            'recentPatients' => $recentPatients,
            'recentLogs' => $recentLogs,
            'monthlyRevenueData' => $monthlyRevenueData,
            'topServices' => $topServices
        ]);
    }
}
