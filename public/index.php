<?php

require '../src/bootstrap.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/booksPays/public', '', $path);

// Routes API pour les paiements
if (strpos($path, '/api/payment') === 0) {
    
    // POST /api/payment/process
    if ($method === 'POST' && $path === '/api/payment/process') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $orderId = $data['order_id'] ?? null;
        $phoneNumber = $data['phone'] ?? null;
        $operator = $data['operator'] ?? 'airtel';
        
        if (!$orderId || !$phoneNumber) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            exit;
        }
        
        echo $GLOBALS['paymentController']->processPayment($orderId, $phoneNumber, $operator);
        exit;
    }
    
    // GET /api/payment/status/:id
    if ($method === 'GET' && preg_match('/^\/api\/payment\/status\/(\d+)$/', $path, $matches)) {
        $orderId = $matches[1];
        echo $GLOBALS['paymentController']->checkStatus($orderId);
        exit;
    }
    
    // POST /api/payment/webhook
    if ($method === 'POST' && $path === '/api/payment/webhook') {
        echo $GLOBALS['paymentController']->webhookCallback();
        exit;
    }
}

// Page d'accueil
if ($path === '/' || $path === '') {
    include '../resources/views/home.php';
    exit;
}

// 404
http_response_code(404);
echo json_encode(['error' => 'Route not found']);
