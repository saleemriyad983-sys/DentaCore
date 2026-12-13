<?php
/**
 * DENTAL PRO - Inventory, Suppliers & Purchases Controller
 * Strict movement tracking, expiry alerts, low-stock thresholds, and vendor orders
 */

require_once __DIR__ . '/../../core/Controller.php';

class InventoryController extends Controller {

    public function index(): void {
        $this->authorize('inventory.manage');

        $categoryId = (int)($_GET['category_id'] ?? 0);
        $filterAlert = $_GET['alert'] ?? 'all';

        $query = "
            SELECT i.*, c.name as category_name, s.name as supplier_name
            FROM inventory_items i
            LEFT JOIN inventory_categories c ON c.id = i.category_id
            LEFT JOIN suppliers s ON s.id = i.supplier_id
            WHERE 1=1
        ";
        $params = [];

        if ($categoryId > 0) {
            $query .= " AND i.category_id = :cid";
            $params[':cid'] = $categoryId;
        }

        if ($filterAlert === 'low_stock') {
            $query .= " AND i.current_quantity <= i.min_quantity";
        } elseif ($filterAlert === 'expired') {
            $query .= " AND i.expiry_date IS NOT NULL AND i.expiry_date <= CURDATE()";
        } elseif ($filterAlert === 'expiring_soon') {
            $query .= " AND i.expiry_date IS NOT NULL AND i.expiry_date > CURDATE() AND i.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)";
        }

        $query .= " ORDER BY i.name ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        // Categories
        $categories = $this->db->query("SELECT * FROM inventory_categories ORDER BY name ASC")->fetchAll();
        // Suppliers
        $suppliers = $this->db->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();

        // Metrics
        $totalItems = count($items);
        $lowStockCount = (int)$this->db->query("SELECT COUNT(*) FROM inventory_items WHERE current_quantity <= min_quantity")->fetchColumn();
        $expiredCount = (int)$this->db->query("SELECT COUNT(*) FROM inventory_items WHERE expiry_date IS NOT NULL AND expiry_date <= CURDATE()")->fetchColumn();

        $this->render('inventory/index', [
            'items' => $items,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'selectedCategory' => $categoryId,
            'filterAlert' => $filterAlert,
            'lowStockCount' => $lowStockCount,
            'expiredCount' => $expiredCount
        ]);
    }

    public function storeItem(): void {
        $this->authorize('inventory.manage');

        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $code = trim($_POST['item_code'] ?? '');
        $unit = trim($_POST['unit'] ?? 'قطعة');
        $minQty = max(0, (int)($_POST['min_quantity'] ?? 5));
        $initialQty = max(0, (int)($_POST['initial_quantity'] ?? 0));
        $cost = (float)($_POST['unit_cost'] ?? 0);
        $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        $batch = trim($_POST['batch_number'] ?? '');

        if (empty($name)) {
            Session::setFlash('error', 'يرجى إدخال اسم المادة.');
            $this->redirect('inventory');
        }

        if (empty($code)) {
            $code = 'MAT-' . strtoupper(substr(uniqid(), -6));
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO inventory_items (
                    category_id, item_code, name, unit, min_quantity, 
                    current_quantity, unit_cost, supplier_id, expiry_date, batch_number, created_at
                ) VALUES (
                    :cid, :code, :name, :unit, :min_q, 
                    :cur_q, :cost, :sid, :exp, :batch, NOW()
                )
            ");
            $stmt->execute([
                ':cid' => $categoryId,
                ':code' => $code,
                ':name' => $name,
                ':unit' => $unit,
                ':min_q' => $minQty,
                ':cur_q' => $initialQty,
                ':cost' => $cost,
                ':sid' => $supplierId,
                ':exp' => $expiryDate,
                ':batch' => $batch ?: null
            ]);
            $itemId = (int)$this->db->lastInsertId();

            // Record initial movement if initial quantity > 0
            if ($initialQty > 0) {
                $stmtM = $this->db->prepare("
                    INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, reference_type, notes, performed_by, movement_date)
                    VALUES (:iid, 'in', :qty, :cost, 'initial_stock', 'رصيد افتتاحي للمادة', :uid, NOW())
                ");
                $stmtM->execute([
                    ':iid' => $itemId,
                    ':qty' => $initialQty,
                    ':cost' => $cost,
                    ':uid' => Session::id()
                ]);
            }

            $this->db->commit();

            Security::logAudit(Session::id(), 'create', 'inventory', $itemId, null, ['name' => $name, 'code' => $code]);
            Session::setFlash('success', 'تمت إضافة المادة بنجاح.');

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل إضافة المادة: ' . $e->getMessage());
        }

        $this->redirect('inventory');
    }

    public function recordMovement(): void {
        $this->authorize('inventory.manage');

        $itemId = (int)($_POST['item_id'] ?? 0);
        $type = $_POST['movement_type'] ?? 'out'; // in, out, damaged, adjustment, return
        $qty = (int)($_POST['quantity'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($itemId <= 0 || $qty <= 0) {
            Session::setFlash('error', 'يرجى تحديد مادة وكمية صحيحة للحركة.');
            $this->redirect('inventory');
        }

        $stmt = $this->db->prepare("SELECT * FROM inventory_items WHERE id = :id");
        $stmt->execute([':id' => $itemId]);
        $item = $stmt->fetch();

        if (!$item) {
            Session::setFlash('error', 'المادة غير موجودة.');
            $this->redirect('inventory');
        }

        // Check availability if deducting
        if (in_array($type, ['out', 'damaged'], true) && $item['current_quantity'] < $qty) {
            Session::setFlash('error', "الكمية المتوفرة في المخزن ({$item['current_quantity']} {$item['unit']}) أقل من الكمية المطلوبة خصمها ($qty).");
            $this->redirect('inventory');
        }

        try {
            $this->db->beginTransaction();

            $qtyDiff = in_array($type, ['in', 'return'], true) ? $qty : -$qty;

            $stmtUp = $this->db->prepare("UPDATE inventory_items SET current_quantity = current_quantity + :diff, updated_at = NOW() WHERE id = :id");
            $stmtUp->execute([':diff' => $qtyDiff, ':id' => $itemId]);

            $stmtM = $this->db->prepare("
                INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, reference_type, notes, performed_by, movement_date)
                VALUES (:iid, :type, :qty, :cost, 'manual_movement', :notes, :uid, NOW())
            ");
            $stmtM->execute([
                ':iid' => $itemId,
                ':type' => $type,
                ':qty' => $qty,
                ':cost' => $item['unit_cost'],
                ':notes' => $notes ?: "حركة مخزون: $type",
                ':uid' => Session::id()
            ]);

            $this->db->commit();

            Security::logAudit(Session::id(), 'stock_movement', 'inventory', $itemId, null, ['type' => $type, 'qty' => $qty]);
            Session::setFlash('success', 'تم تسجيل حركة المخزون بنجاح.');

        } catch (Exception $e) {
            $this->db->rollBack();
            Session::setFlash('error', 'فشل تسجيل الحركة: ' . $e->getMessage());
        }

        $this->redirect('inventory');
    }

    public function suppliers(): void {
        $this->authorize('purchases.manage');

        $suppliers = $this->db->query("
            SELECT s.*, 
                (SELECT COUNT(*) FROM purchases p WHERE p.supplier_id = s.id) as purchases_count
            FROM suppliers s 
            ORDER BY s.name ASC
        ")->fetchAll();

        $this->render('inventory/suppliers', ['suppliers' => $suppliers]);
    }

    public function storeSupplier(): void {
        $this->authorize('purchases.manage');

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $contact = trim($_POST['contact_person'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name) || empty($phone)) {
            Session::setFlash('error', 'اسم المورد ورقم الهاتف حقول مطلوبة.');
            $this->redirect('suppliers');
        }

        $stmt = $this->db->prepare("
            INSERT INTO suppliers (name, contact_person, phone, email, address, created_at)
            VALUES (:name, :contact, :phone, :email, :address, NOW())
        ");
        $stmt->execute([
            ':name' => $name,
            ':contact' => $contact ?: null,
            ':phone' => $phone,
            ':email' => $email ?: null,
            ':address' => $address ?: null
        ]);

        Session::setFlash('success', 'تم تسجيل المورد بنجاح.');
        $this->redirect('suppliers');
    }
}
