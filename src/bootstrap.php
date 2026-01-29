<?php

/**
 * Bootstrap - Initialisation de l'application BooksPays
 */

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Chemins de base
define('BASE_PATH', dirname(__DIR__));
define('SRC_PATH', BASE_PATH . '/src');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('PUBLIC_PATH', BASE_PATH . '/public');

// Créer les dossiers nécessaires
if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}
if (!is_dir(STORAGE_PATH)) {
    mkdir(STORAGE_PATH, 0755, true);
}

// Configuration d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', LOG_PATH . '/php_errors.log');

// Charger les configurations
$appConfig = file_exists(CONFIG_PATH . '/app.php') 
    ? require CONFIG_PATH . '/app.php' 
    : ['name' => 'BooksPays', 'debug' => true];

$maishapayConfig = require CONFIG_PATH . '/maishapay.php';

// Charger les classes de base
require_once SRC_PATH . '/Logger.php';

// Charger les models
require_once SRC_PATH . '/Models/Order.php';

// Charger les services
require_once SRC_PATH . '/Services/Payment/MaishaPayService.php';

// Charger les contrôleurs
require_once SRC_PATH . '/Controllers/Payment/PaymentController.php';

// Initialiser les dépendances
$logger = new Logger(LOG_PATH);

// Connexion DB optionnelle (le modèle Order fonctionne sans)
$database = null;
if (file_exists(CONFIG_PATH . '/database.php')) {
    $dbConfig = require CONFIG_PATH . '/database.php';
    if (!empty($dbConfig['host']) && !empty($dbConfig['database'])) {
        try {
            if (file_exists(SRC_PATH . '/Database.php')) {
                require_once SRC_PATH . '/Database.php';
                $database = Database::getInstance($dbConfig);
            }
        } catch (Exception $e) {
            $logger->warning("Database connection failed, using file storage", ['error' => $e->getMessage()]);
        }
    }
}

// Instances des models
$orderModel = new Order($database);

// Instances des services
$maishapayService = new MaishaPayService($maishapayConfig, $logger);

// Instances des contrôleurs
$paymentController = new PaymentController($maishapayService, $orderModel, $logger, $database);

// Variables globales disponibles
$GLOBALS['logger'] = $logger;
$GLOBALS['database'] = $database;
$GLOBALS['orderModel'] = $orderModel;
$GLOBALS['maishapayService'] = $maishapayService;
$GLOBALS['paymentController'] = $paymentController;
$GLOBALS['appConfig'] = $appConfig;
$GLOBALS['maishapayConfig'] = $maishapayConfig;
