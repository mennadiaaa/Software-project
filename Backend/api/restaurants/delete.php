<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Admin only
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden: admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id    = intval($input['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid id']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

// Manual cascade: delete order_items -> orders -> menu_items -> menu_sections -> tables -> staff_assignments -> reservations -> restaurant
$pdo->beginTransaction();
try {
    // Delete order_items for orders belonging to this restaurant
    $pdo->prepare(
        'DELETE oi FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         WHERE o.restaurant_id = ?'
    )->execute([$id]);

    // Delete orders
    $pdo->prepare('DELETE FROM orders WHERE restaurant_id = ?')->execute([$id]);

    // Delete menu_items for sections of this restaurant
    $pdo->prepare(
        'DELETE mi FROM menu_items mi
         JOIN menu_sections ms ON ms.id = mi.section_id
         WHERE ms.restaurant_id = ?'
    )->execute([$id]);

    // Delete menu_sections
    $pdo->prepare('DELETE FROM menu_sections WHERE restaurant_id = ?')->execute([$id]);

    // Delete tables
    $pdo->prepare('DELETE FROM tables WHERE restaurant_id = ?')->execute([$id]);

    // Delete reservations
    $pdo->prepare('DELETE FROM reservations WHERE restaurant_id = ?')->execute([$id]);

    // Delete staff assignments
    $pdo->prepare('DELETE FROM staff_assignments WHERE restaurant_id = ?')->execute([$id]);

    // Delete the restaurant itself
    $stmt = $pdo->prepare('DELETE FROM restaurants WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Restaurant not found']);
        exit;
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Delete failed: ' . $e->getMessage()]);
}
