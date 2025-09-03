<?php
include 'config.php';

// Set proper headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Get the raw POST data
    $jsonData = file_get_contents('php://input');
    $data = json_decode($jsonData, true);

    // Validate required fields
    $requiredFields = ['customerName', 'email', 'phone', 'address', 'product', 'quantity', 'totalPrice', 'deliveryDate'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Clean the total price (remove the ₱ symbol and convert to number)
    $totalPrice = str_replace('₱', '', $data['totalPrice']);
    $totalPrice = floatval($totalPrice);

    // Validate email format
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Validate phone number (basic validation)
    if (!preg_match("/^[0-9+\-\s()]*$/", $data['phone'])) {
        throw new Exception("Invalid phone number format");
    }

    // Validate quantity
    if (!is_numeric($data['quantity']) || $data['quantity'] < 1) {
        throw new Exception("Invalid quantity");
    }

    // Validate delivery date
    $deliveryDate = new DateTime($data['deliveryDate']);
    $today = new DateTime();
    if ($deliveryDate <= $today) {
        throw new Exception("Delivery date must be in the future");
    }

    // Prepare the SQL statement
    $sql = "INSERT INTO orders (customer_name, email, phone, address, product, quantity, total_price, order_date, delivery_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("sssssids", 
        $data['customerName'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $data['product'],
        $data['quantity'],
        $totalPrice,
        $data['deliveryDate']
    );

    // Execute the statement
    if (!$stmt->execute()) {
        throw new Exception("Error executing statement: " . $stmt->error);
    }

    // Get the inserted order ID
    $orderId = $conn->insert_id;

    echo json_encode(array(
        'success' => true,
        'message' => 'Order placed successfully',
        'orderId' => $orderId
    ));

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(array(
        'success' => false,
        'message' => $e->getMessage()
    ));
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>
