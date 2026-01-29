<?php

/**
 * API Payment Endpoint - BooksPays
 * Point d'entrée pour toutes les opérations de paiement MaishaPay
 */

// Headers CORS et JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Définir les chemins
define('BASE_PATH', dirname(__DIR__, 2));
define('CONFIG_PATH', BASE_PATH . '/config');
define('SRC_PATH', BASE_PATH . '/src');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');

// Charger les classes
require_once SRC_PATH . '/Logger.php';
require_once SRC_PATH . '/Models/Order.php';
require_once SRC_PATH . '/Services/Payment/MaishaPayService.php';
require_once SRC_PATH . '/Controllers/Payment/PaymentController.php';

// Charger la configuration
$maishapayConfig = require CONFIG_PATH . '/maishapay.php';

// Initialiser les services
$logger = new Logger(LOG_PATH);
$orderModel = new Order(); // Utilise le stockage fichier par défaut
$maishaPay = new MaishaPayService($maishapayConfig, $logger);
$paymentController = new PaymentController($maishaPay, $orderModel, $logger);

// Router simple
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Extraire l'action de l'URL
$basePath = '/booksPays/api/payment';
$action = str_replace($basePath, '', parse_url($requestUri, PHP_URL_PATH));
$action = trim($action, '/');

// Logger la requête
$logger->info("API Request: $requestMethod $action", ['uri' => $requestUri]);

try {
    switch ($action) {
        case 'initiate':
        case 'process':
            // POST: Initier un paiement
            if ($requestMethod !== 'POST') {
                throw new Exception('Method not allowed', 405);
            }
            $paymentController->initiatePayment();
            break;
            
        case 'status':
            // POST ou GET: Vérifier le statut
            $orderId = $_GET['order_id'] ?? null;
            $paymentController->checkStatus($orderId);
            break;
            
        case 'callback':
        case 'webhook':
            // POST: Callback de MaishaPay
            if ($requestMethod !== 'POST') {
                throw new Exception('Method not allowed', 405);
            }
            $paymentController->webhookCallback();
            break;
            
        case 'create-order':
        case 'test-order':
            // POST: Créer une commande de test
            if ($requestMethod !== 'POST') {
                throw new Exception('Method not allowed', 405);
            }
            $paymentController->createTestOrder();
            break;
            
        case 'validate-phone':
            // POST: Valider un numéro de téléphone
            $input = json_decode(file_get_contents('php://input'), true);
            $phone = $input['phone'] ?? '';
            $isValid = $maishaPay->validatePhoneNumber($phone);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'phone' => $phone,
                    'valid' => $isValid,
                    'message' => $isValid 
                        ? 'Numéro Airtel valide' 
                        : 'Numéro invalide. Utilisez un numéro Airtel RDC (081x ou 099x)'
                ]
            ]);
            break;
            
        case 'health':
        case '':
            // Health check
            echo json_encode([
                'success' => true,
                'message' => 'BooksPays Payment API is running',
                'version' => '1.0.0',
                'timestamp' => date('Y-m-d H:i:s'),
                'endpoints' => [
                    'POST /api/payment/create-order' => 'Créer une commande de test',
                    'POST /api/payment/initiate' => 'Initier un paiement',
                    'POST /api/payment/status' => 'Vérifier le statut',
                    'POST /api/payment/callback' => 'Webhook MaishaPay',
                    'POST /api/payment/validate-phone' => 'Valider un numéro Airtel'
                ]
            ]);
            break;
            
        default:
            throw new Exception('Endpoint not found: ' . $action, 404);
    }
} catch (Exception $e) {
    $code = $e->getCode() ?: 500;
    http_response_code($code);
    
    $logger->error("API Error: " . $e->getMessage(), ['code' => $code]);
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'code' => $code
    ]);
}
