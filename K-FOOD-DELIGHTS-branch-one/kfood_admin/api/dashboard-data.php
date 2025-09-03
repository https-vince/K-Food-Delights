<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Ensure only authenticated admins can access this endpoint
requireAdminLogin();

// Get dashboard statistics
function getDashboardStats() {
    global $conn;
    
    // Get today's orders count and revenue
    $today = date('Y-m-d');
    $orderStats = $conn->query("
        SELECT COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as revenue
        FROM orders
        WHERE DATE(created_at) = '$today'
    ")->fetch_assoc();
    
    // Get low stock items count
    $lowStockCount = $conn->query("
        SELECT COUNT(*) as count
        FROM inventory_items
        WHERE current_stock <= minimum_stock
    ")->fetch_assoc()['count'];
    
    // Get active users count
    $activeUsers = $conn->query("
        SELECT COUNT(*) as count
        FROM users
        WHERE is_active = 1
    ")->fetch_assoc()['count'];
    
    return [
        'todayOrders' => $orderStats['order_count'],
        'todayRevenue' => $orderStats['revenue'],
        'lowStockCount' => $lowStockCount,
        'activeUsers' => $activeUsers
    ];
}

// Get sales chart data
function getSalesChartData() {
    global $conn;
    
    // Get last 30 days sales
    $result = $conn->query("
        SELECT DATE(created_at) as date,
               COUNT(*) as orders,
               SUM(total_amount) as revenue
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    
    $labels = [];
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = date('M j', strtotime($row['date']));
        $data[] = $row['revenue'];
    }
    
    return [
        'labels' => $labels,
        'data' => $data
    ];
}

// Get popular items data
function getPopularItemsData() {
    global $conn;
    
    // Get top 10 popular items from last 30 days
    $result = $conn->query("
        SELECT mi.name,
               COUNT(*) as order_count
        FROM order_items oi
        JOIN menu_items mi ON oi.menu_item_id = mi.item_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY mi.item_id
        ORDER BY order_count DESC
        LIMIT 10
    ");
    
    $labels = [];
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = $row['name'];
        $data[] = $row['order_count'];
    }
    
    return [
        'labels' => $labels,
        'data' => $data
    ];
}

// Get system alerts
function getSystemAlerts() {
    global $conn;
    
    $alerts = [];
    
    // Check for low stock items
    $lowStockItems = $conn->query("
        SELECT name, current_stock, minimum_stock
        FROM inventory_items
        WHERE current_stock <= minimum_stock
        LIMIT 5
    ");
    
    while ($item = $lowStockItems->fetch_assoc()) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'Low Stock Alert',
            'message' => "'{$item['name']}' is running low on stock ({$item['current_stock']} remaining)",
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    // Check for items nearing expiration
    $expiringItems = $conn->query("
        SELECT name, expiration_date
        FROM inventory_items
        WHERE expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        LIMIT 5
    ");
    
    while ($item = $expiringItems->fetch_assoc()) {
        $alerts[] = [
            'type' => 'danger',
            'title' => 'Expiration Alert',
            'message' => "'{$item['name']}' will expire on {$item['expiration_date']}",
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    // Add system maintenance notices if any
    $maintenanceNotices = $conn->query("
        SELECT message, created_at
        FROM system_settings
        WHERE setting_key = 'maintenance_notice'
        AND is_active = 1
        LIMIT 1
    ");
    
    if ($notice = $maintenanceNotices->fetch_assoc()) {
        $alerts[] = [
            'type' => 'info',
            'title' => 'System Maintenance',
            'message' => $notice['message'],
            'timestamp' => $notice['created_at']
        ];
    }
    
    return $alerts;
}

// Get recent orders
function getRecentOrders() {
    global $conn;
    
    $result = $conn->query("
        SELECT o.order_id,
               CONCAT(u.first_name, ' ', u.last_name) as customer_name,
               o.total_amount,
               o.status,
               o.created_at as order_time
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    return $orders;
}

// Compile all dashboard data
$dashboardData = [
    'stats' => getDashboardStats(),
    'charts' => [
        'sales' => getSalesChartData(),
        'popularItems' => getPopularItemsData()
    ],
    'alerts' => getSystemAlerts(),
    'recentOrders' => getRecentOrders()
];

// Return JSON response
header('Content-Type: application/json');
echo json_encode($dashboardData);
