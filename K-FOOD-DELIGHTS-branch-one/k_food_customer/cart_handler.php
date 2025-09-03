<?php
session_start();
require_once 'config.php';
require_once 'Cart.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'User not logged in']));
}

$cart = new Cart($conn);
$action = $_POST['action'] ?? '';
$response = ['success' => false];

switch ($action) {
    case 'add':
        $productId = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        if ($cart->addToCart($_SESSION['user_id'], $productId, $quantity)) {
            $response = [
                'success' => true,
                'message' => 'Item added to cart',
                'cartTotal' => $cart->getCartTotal($_SESSION['user_id'])
            ];
        }
        break;
        
    case 'update':
        $cartId = $_POST['cart_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        if ($cart->updateQuantity($cartId, $quantity)) {
            $response = [
                'success' => true,
                'message' => 'Cart updated',
                'cartTotal' => $cart->getCartTotal($_SESSION['user_id'])
            ];
        }
        break;
        
    case 'remove':
        $cartId = $_POST['cart_id'] ?? 0;
        
        if ($cart->removeFromCart($cartId)) {
            $response = [
                'success' => true,
                'message' => 'Item removed from cart',
                'cartTotal' => $cart->getCartTotal($_SESSION['user_id'])
            ];
        }
        break;
        
    case 'get':
        $result = $cart->getCartItems($_SESSION['user_id']);
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $response = [
            'success' => true,
            'items' => $items,
            'cartTotal' => $cart->getCartTotal($_SESSION['user_id'])
        ];
        break;
}

header('Content-Type: application/json');
echo json_encode($response);
?>
