<?php
// create_order.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Idempotency-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Only POST method is allowed.']);
    exit;
}

require_once 'db.php';

// ১. JSON ডেটা রিসিভ করা
$input = json_decode(file_get_contents('php://input'), true);

// ২. Idempotency-Key রিসিভ করা (Header অথবা Body যেকোনো একটি থেকে)
$headers = array_change_key_case(getallheaders(), CASE_LOWER);
$idempotencyKey = $headers['idempotency-key'] ?? ($input['idempotency_key'] ?? '');
$idempotencyKey = trim($idempotencyKey);

if (empty($idempotencyKey)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Idempotency-Key is required.']);
    exit;
}

$customerName = trim($input['customer_name'] ?? 'Guest Customer');
$productName  = trim($input['product_name'] ?? 'Classic Running Shoes');
$quantity     = max(1, (int)($input['quantity'] ?? 1));
$unitPrice    = (float)($input['unit_price'] ?? 2500.00);
$totalAmount  = $quantity * $unitPrice;

// আগের অর্ডার খুঁজে বের করার হেল্পার ফাংশন
function getExistingOrder(PDO $pdo, string $key): ?array {
    $stmt = $pdo->prepare("SELECT order_code, product_name, quantity, total_amount, status, created_at FROM orders WHERE idempotency_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $order = $stmt->fetch();
    return $order ?: null;
}

try {
    // ৩. প্রথম চেক: অর্ডারটি আগে থেকেই সেভ করা আছে কি না
    $existingOrder = getExistingOrder($pdo, $idempotencyKey);
    if ($existingOrder) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'is_duplicate' => true,
            'message' => 'Order already placed! Returning existing order.',
            'order' => $existingOrder
        ]);
        exit;
    }

    // ৪. ট্রানজেকশন শুরু করে নতুন অর্ডার ইনসার্ট করা
    $pdo->beginTransaction();

    $orderCode = 'ORD-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));

    $stmt = $pdo->prepare("
        INSERT INTO orders (order_code, product_name, quantity, unit_price, total_amount, customer_name, idempotency_key, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed')
    ");
    $stmt->execute([
        $orderCode,
        $productName,
        $quantity,
        $unitPrice,
        $totalAmount,
        $customerName,
        $idempotencyKey
    ]);

    $pdo->commit();

    $newOrder = getExistingOrder($pdo, $idempotencyKey);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'is_duplicate' => false,
        'message' => 'Order placed successfully!',
        'order' => $newOrder
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // ৫. Race Condition হ্যান্ডলিং: MySQL Duplicate Entry Error (Code 23000 / 1062)
    if ($e->getCode() == 23000 && isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
        $existingOrder = getExistingOrder($pdo, $idempotencyKey);
        if ($existingOrder) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'is_duplicate' => true,
                'message' => 'Duplicate request caught safely! Only one order was created.',
                'order' => $existingOrder
            ]);
            exit;
        }
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to process order.'
    ]);
}