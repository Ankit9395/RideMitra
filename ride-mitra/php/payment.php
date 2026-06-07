<?php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDBConnection();

if ($method === 'POST') {
    // 1. POST Process Payment
    $input = getJsonInput();
    
    $bookingId = isset($input['bookingId']) ? $input['bookingId'] : '';
    $paymentMethod = isset($input['paymentMethod']) ? strtolower(trim($input['paymentMethod'])) : '';
    $amount = isset($input['amount']) ? floatval($input['amount']) : 0.0;
    
    if (empty($bookingId) || empty($paymentMethod) || $amount <= 0) {
        sendResponse(["error" => "Missing required payment parameters"], 400);
    }
    
    if ($paymentMethod !== 'esewa' && $paymentMethod !== 'khalti') {
        sendResponse(["error" => "Invalid payment method. Choose eSewa or Khalti."], 400);
    }
    
    try {
        // Retrieve booking details
        $bookStmt = $pdo->prepare("SELECT total_price, payment_status, status FROM bookings WHERE id = ?");
        $bookStmt->execute([$bookingId]);
        $booking = $bookStmt->fetch();
        
        if (!$booking) {
            sendResponse(["error" => "Booking not found"], 404);
        }
        
        if ($booking['payment_status'] === 'paid') {
            sendResponse(["error" => "Booking has already been paid for"], 400);
        }
        
        // In a real eSewa/Khalti flow, we would call their validation API here
        // We will simulate a successful transaction:
        $txnId = strtoupper($paymentMethod[0]) . "TXN" . rand(10000000, 99999999);
        
        // Update booking: payment status to 'paid', status to 'approved' (since payment succeeds)
        $updateStmt = $pdo->prepare("
            UPDATE bookings 
            SET payment_status = 'paid', status = 'approved' 
            WHERE id = ?
        ");
        $updateStmt->execute([$bookingId]);
        
        sendResponse([
            "message" => "Payment successful",
            "transactionId" => $txnId,
            "paymentMethod" => ucfirst($paymentMethod),
            "amount" => $amount,
            "bookingId" => $bookingId,
            "status" => "approved",
            "paymentStatus" => "paid"
        ]);
        
    } catch (PDOException $e) {
        sendResponse(["error" => "Database error: " . $e->getMessage()], 500);
    }
}
else {
    sendResponse(["error" => "Method not supported"], 405);
}
?>
