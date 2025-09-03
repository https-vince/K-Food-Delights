<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and has permission
requireAdminLogin();
if (!hasPermission('manage_inventory')) {
    http_response_code(403);
    exit(json_encode(['error' => 'Unauthorized access']));
}

// Set JSON response type
header('Content-Type: application/json');

// Helper function to log inventory changes
function logInventoryChange($itemType, $itemId, $action, $changes) {
    global $conn;
    $adminId = $_SESSION['admin_id'];
    $changes = json_encode($changes);
    
    $stmt = $conn->prepare("
        INSERT INTO audit_logs (admin_id, action_type, table_name, record_id, changes)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issss", $adminId, $action, $itemType, $itemId, $changes);
    $stmt->execute();
}

// Get inventory items (raw materials or finished products)
function getInventoryItems($type = 'raw') {
    global $conn;
    
    if ($type === 'raw') {
        $query = "
            SELECT r.*, c.category_name, s.supplier_name
            FROM raw_materials r
            LEFT JOIN inventory_categories c ON r.category_id = c.category_id
            LEFT JOIN suppliers s ON r.supplier_id = s.supplier_id
            ORDER BY r.material_name
        ";
    } else {
        $query = "
            SELECT p.*, c.category_name
            FROM finished_products p
            LEFT JOIN inventory_categories c ON p.category_id = c.category_id
            ORDER BY p.product_name
        ";
    }
    
    $result = $conn->query($query);
    $items = [];
    
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

// Handle raw materials CRUD
function handleRawMaterials($action) {
    global $conn;
    
    switch ($action) {
        case 'create':
        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            $materialId = $data['material_id'] ?? null;
            
            $stmt = $conn->prepare("
                " . ($action === 'create' ? "
                INSERT INTO raw_materials (
                    material_name, category_id, supplier_id, unit, 
                    current_stock, minimum_stock, cost_per_unit, 
                    expiration_date, storage_location, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                " : "
                UPDATE raw_materials SET
                    material_name = ?, category_id = ?, supplier_id = ?, 
                    unit = ?, current_stock = ?, minimum_stock = ?, 
                    cost_per_unit = ?, expiration_date = ?, 
                    storage_location = ?
                WHERE material_id = ?
                ")
            );
            
            if ($action === 'create') {
                $stmt->bind_param(
                    "siisdddssi",
                    $data['name'], $data['category_id'], $data['supplier_id'],
                    $data['unit'], $data['current_stock'], $data['minimum_stock'],
                    $data['cost_per_unit'], $data['expiration_date'],
                    $data['storage_location'], $_SESSION['admin_id']
                );
            } else {
                $stmt->bind_param(
                    "siisdddsssi",
                    $data['name'], $data['category_id'], $data['supplier_id'],
                    $data['unit'], $data['current_stock'], $data['minimum_stock'],
                    $data['cost_per_unit'], $data['expiration_date'],
                    $data['storage_location'], $materialId
                );
            }
            
            if ($stmt->execute()) {
                $id = $action === 'create' ? $stmt->insert_id : $materialId;
                logInventoryChange('raw_materials', $id, $action, $data);
                return ['success' => true, 'id' => $id];
            }
            return ['error' => $stmt->error];
            
        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            $materialId = $data['material_id'];
            
            $stmt = $conn->prepare("DELETE FROM raw_materials WHERE material_id = ?");
            $stmt->bind_param("i", $materialId);
            
            if ($stmt->execute()) {
                logInventoryChange('raw_materials', $materialId, 'delete', []);
                return ['success' => true];
            }
            return ['error' => $stmt->error];
            
        case 'get':
            return ['data' => getInventoryItems('raw')];
    }
}

// Handle finished products CRUD
function handleFinishedProducts($action) {
    global $conn;
    
    switch ($action) {
        case 'create':
        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            $productId = $data['product_id'] ?? null;
            
            $stmt = $conn->prepare("
                " . ($action === 'create' ? "
                INSERT INTO finished_products (
                    product_name, category_id, unit, current_stock,
                    minimum_stock, selling_price, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
                " : "
                UPDATE finished_products SET
                    product_name = ?, category_id = ?, unit = ?,
                    current_stock = ?, minimum_stock = ?, selling_price = ?
                WHERE product_id = ?
                ")
            );
            
            if ($action === 'create') {
                $stmt->bind_param(
                    "sisddi",
                    $data['name'], $data['category_id'], $data['unit'],
                    $data['current_stock'], $data['minimum_stock'],
                    $data['selling_price'], $_SESSION['admin_id']
                );
            } else {
                $stmt->bind_param(
                    "sisdddi",
                    $data['name'], $data['category_id'], $data['unit'],
                    $data['current_stock'], $data['minimum_stock'],
                    $data['selling_price'], $productId
                );
            }
            
            if ($stmt->execute()) {
                $id = $action === 'create' ? $stmt->insert_id : $productId;
                logInventoryChange('finished_products', $id, $action, $data);
                return ['success' => true, 'id' => $id];
            }
            return ['error' => $stmt->error];
            
        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            $productId = $data['product_id'];
            
            $stmt = $conn->prepare("DELETE FROM finished_products WHERE product_id = ?");
            $stmt->bind_param("i", $productId);
            
            if ($stmt->execute()) {
                logInventoryChange('finished_products', $productId, 'delete', []);
                return ['success' => true];
            }
            return ['error' => $stmt->error];
            
        case 'get':
            return ['data' => getInventoryItems('finished')];
    }
}

// Handle inventory transactions
function handleTransactions($action) {
    global $conn;
    
    switch ($action) {
        case 'create':
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert transaction record
                $stmt = $conn->prepare("
                    INSERT INTO inventory_transactions (
                        transaction_type, item_type, item_id, quantity,
                        unit_price, total_amount, reference_no, notes, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $totalAmount = $data['quantity'] * $data['unit_price'];
                $stmt->bind_param(
                    "ssiiddssI",
                    $data['transaction_type'], $data['item_type'], $data['item_id'],
                    $data['quantity'], $data['unit_price'], $totalAmount,
                    $data['reference'], $data['notes'], $_SESSION['admin_id']
                );
                
                $stmt->execute();
                $transactionId = $stmt->insert_id;
                
                // Update item stock
                $table = $data['item_type'] === 'raw_material' ? 'raw_materials' : 'finished_products';
                $idField = $data['item_type'] === 'raw_material' ? 'material_id' : 'product_id';
                
                $operator = $data['transaction_type'] === 'stock_in' ? '+' : '-';
                $query = "
                    UPDATE {$table} SET
                    current_stock = current_stock {$operator} ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE {$idField} = ?
                ";
                
                $stmt = $conn->prepare($query);
                $stmt->bind_param("di", $data['quantity'], $data['item_id']);
                $stmt->execute();
                
                // Check for low stock after update
                checkLowStock($table, $idField, $data['item_id']);
                
                $conn->commit();
                return ['success' => true, 'id' => $transactionId];
                
            } catch (Exception $e) {
                $conn->rollback();
                return ['error' => $e->getMessage()];
            }
            
        case 'get':
            $query = "
                SELECT t.*, 
                    CASE 
                        WHEN t.item_type = 'raw_material' THEN rm.material_name
                        ELSE fp.product_name
                    END as item_name,
                    au.username as created_by_name
                FROM inventory_transactions t
                LEFT JOIN raw_materials rm ON t.item_type = 'raw_material' AND t.item_id = rm.material_id
                LEFT JOIN finished_products fp ON t.item_type = 'finished_product' AND t.item_id = fp.product_id
                LEFT JOIN admin_users au ON t.created_by = au.admin_id
                ORDER BY t.created_at DESC
            ";
            
            $result = $conn->query($query);
            $transactions = [];
            
            while ($row = $result->fetch_assoc()) {
                $transactions[] = $row;
            }
            
            return ['data' => $transactions];
    }
}

// Check and create alerts for low stock
function checkLowStock($table, $idField, $itemId) {
    global $conn;
    
    $query = "
        SELECT 
            CASE 
                WHEN '{$table}' = 'raw_materials' THEN 'raw_material'
                ELSE 'finished_product'
            END as item_type,
            {$idField} as item_id,
            CASE 
                WHEN '{$table}' = 'raw_materials' THEN material_name
                ELSE product_name
            END as item_name,
            current_stock,
            minimum_stock
        FROM {$table}
        WHERE {$idField} = ? AND current_stock <= minimum_stock
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $itemId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Create low stock alert
        $message = "Low stock alert for {$row['item_name']}. Current stock: {$row['current_stock']} (Minimum: {$row['minimum_stock']})";
        
        $stmt = $conn->prepare("
            INSERT INTO stock_alerts (item_type, item_id, alert_type, message)
            VALUES (?, ?, 'low_stock', ?)
        ");
        
        $stmt->bind_param("sis", $row['item_type'], $row['item_id'], $message);
        $stmt->execute();
    }
}

// Handle alerts
function handleAlerts($action) {
    global $conn;
    
    switch ($action) {
        case 'get':
            $query = "
                SELECT a.*,
                    CASE 
                        WHEN a.item_type = 'raw_material' THEN rm.material_name
                        ELSE fp.product_name
                    END as item_name,
                    au.username as resolved_by_name
                FROM stock_alerts a
                LEFT JOIN raw_materials rm ON a.item_type = 'raw_material' AND a.item_id = rm.material_id
                LEFT JOIN finished_products fp ON a.item_type = 'finished_product' AND a.item_id = fp.product_id
                LEFT JOIN admin_users au ON a.resolved_by = au.admin_id
                WHERE a.is_active = 1
                ORDER BY a.created_at DESC
            ";
            
            $result = $conn->query($query);
            $alerts = [];
            
            while ($row = $result->fetch_assoc()) {
                $alerts[] = $row;
            }
            
            return ['data' => $alerts];
            
        case 'resolve':
            $data = json_decode(file_get_contents('php://input'), true);
            $alertId = $data['alert_id'];
            
            $stmt = $conn->prepare("
                UPDATE stock_alerts 
                SET is_active = 0, resolved_at = CURRENT_TIMESTAMP, resolved_by = ?
                WHERE alert_id = ?
            ");
            
            $stmt->bind_param("ii", $_SESSION['admin_id'], $alertId);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            return ['error' => $stmt->error];
    }
}

// Main request handler
$type = $_GET['type'] ?? '';
$action = $_GET['action'] ?? '';

try {
    switch ($type) {
        case 'raw_materials':
            $response = handleRawMaterials($action);
            break;
            
        case 'finished_products':
            $response = handleFinishedProducts($action);
            break;
            
        case 'transactions':
            $response = handleTransactions($action);
            break;
            
        case 'alerts':
            $response = handleAlerts($action);
            break;
            
        default:
            $response = ['error' => 'Invalid request type'];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
