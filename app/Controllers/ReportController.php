<?php
/**
 * DENTAL PRO - Report Controller
 * Comprehensive Financial, Clinical, and Inventory Analytics with Print and Export capability
 */

require_once __DIR__ . '/../../core/Controller.php';

class ReportController extends Controller {

    public function financial(): void {
        $this->authorize('reports.financial');

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');

        // Total Revenues in period
        $stmtRev = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0) FROM payments 
            WHERE DATE(payment_date) BETWEEN :sdate AND :edate
        ");
        $stmtRev->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $totalRevenue = (float)$stmtRev->fetchColumn();

        // Total Expenses in period
        $stmtExp = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0) FROM expenses 
            WHERE expense_date BETWEEN :sdate AND :edate
        ");
        $stmtExp->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $totalExpenses = (float)$stmtExp->fetchColumn();

        // Net Operating Income
        $netIncome = $totalRevenue - $totalExpenses;

        // Payment Methods Breakdown
        $stmtMethods = $this->db->prepare("
            SELECT payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM payments 
            WHERE DATE(payment_date) BETWEEN :sdate AND :edate
            GROUP BY payment_method
        ");
        $stmtMethods->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $methodsBreakdown = $stmtMethods->fetchAll();

        // Expenses Categories Breakdown
        $stmtCat = $this->db->prepare("
            SELECT category, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM expenses 
            WHERE expense_date BETWEEN :sdate AND :edate
            GROUP BY category
            ORDER BY total DESC
        ");
        $stmtCat->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $expensesBreakdown = $stmtCat->fetchAll();

        // Debts / Outstanding Invoices
        $stmtDebts = $this->db->query("
            SELECT inv.*, p.full_name as patient_name, p.phone as patient_phone
            FROM invoices inv
            INNER JOIN patients p ON p.id = inv.patient_id
            WHERE inv.status IN ('unpaid', 'partially_paid')
            ORDER BY inv.remaining_amount DESC
            LIMIT 20
        ");
        $debts = $stmtDebts->fetchAll();

        $this->render('reports/financial', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalRevenue' => $totalRevenue,
            'totalExpenses' => $totalExpenses,
            'netIncome' => $netIncome,
            'methodsBreakdown' => $methodsBreakdown,
            'expensesBreakdown' => $expensesBreakdown,
            'debts' => $debts
        ]);
    }

    public function medical(): void {
        $this->authorize('reports.medical');

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');

        // Total Visits
        $stmtVisits = $this->db->prepare("
            SELECT COUNT(*) FROM visits WHERE DATE(visit_date) BETWEEN :sdate AND :edate
        ");
        $stmtVisits->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $totalVisits = (int)$stmtVisits->fetchColumn();

        // Top Services Rendered
        $stmtTopSrv = $this->db->prepare("
            SELECT s.name as service_name, s.category, COUNT(ii.id) as count, COALESCE(SUM(ii.total_price), 0) as total_value
            FROM invoice_items ii
            INNER JOIN services s ON s.id = ii.service_id
            INNER JOIN invoices inv ON inv.id = ii.invoice_id
            WHERE inv.invoice_date BETWEEN :sdate AND :edate
            GROUP BY s.id, s.name, s.category
            ORDER BY count DESC
            LIMIT 15
        ");
        $stmtTopSrv->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $topServices = $stmtTopSrv->fetchAll();

        // New Patients Registered in Period
        $stmtPats = $this->db->prepare("
            SELECT COUNT(*) FROM patients WHERE registration_date BETWEEN :sdate AND :edate
        ");
        $stmtPats->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $newPatients = (int)$stmtPats->fetchColumn();

        $this->render('reports/medical', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalVisits' => $totalVisits,
            'topServices' => $topServices,
            'newPatients' => $newPatients
        ]);
    }

    public function inventory(): void {
        $this->authorize('reports.inventory');

        // Total items and valuation
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as items_count,
                COALESCE(SUM(current_quantity * unit_cost), 0) as total_valuation,
                SUM(CASE WHEN current_quantity <= min_quantity THEN 1 ELSE 0 END) as low_stock_count,
                SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date <= CURDATE() THEN 1 ELSE 0 END) as expired_count
            FROM inventory_items
        ");
        $summary = $stmt->fetch();

        // Recent Movements
        $stmtM = $this->db->query("
            SELECT im.*, i.name as item_name, i.unit, u.full_name as user_name
            FROM inventory_movements im
            INNER JOIN inventory_items i ON i.id = im.item_id
            LEFT JOIN users u ON u.id = im.performed_by
            ORDER BY im.movement_date DESC, im.id DESC
            LIMIT 50
        ");
        $movements = $stmtM->fetchAll();

        $this->render('reports/inventory', [
            'summary' => $summary,
            'movements' => $movements
        ]);
    }
}
