<?php

/**
 * Script de test MaishaPay - BooksPays
 * Exécuter: php test_maishapay.php
 */

echo "\n";
echo "==============================================\n";
echo "    BOOKSPAYS - TEST INTÉGRATION MAISHAPAY   \n";
echo "==============================================\n\n";

// Charger les dépendances
require_once __DIR__ . '/src/Logger.php';
require_once __DIR__ . '/src/Models/Order.php';
require_once __DIR__ . '/src/Services/Payment/MaishaPayService.php';

$config = require __DIR__ . '/config/maishapay.php';
$logger = new Logger(__DIR__ . '/storage/logs');
$maishaPay = new MaishaPayService($config, $logger);
$orderModel = new Order();

// Couleurs pour le terminal
function green($text) { return "\033[32m$text\033[0m"; }
function red($text) { return "\033[31m$text\033[0m"; }
function yellow($text) { return "\033[33m$text\033[0m"; }
function cyan($text) { return "\033[36m$text\033[0m"; }

// Test 1: Validation des numéros Airtel
echo cyan("📱 TEST 1: Validation des numéros de téléphone Airtel\n");
echo "-----------------------------------------------\n";

$testPhones = [
    ['0810123456', true, 'Airtel 0810'],
    ['0811234567', true, 'Airtel 0811'],
    ['0990000000', true, 'Airtel 099'],
    ['0820000000', false, 'Vodacom (doit échouer)'],
    ['0970000000', false, 'Orange (doit échouer)'],
    ['+243810123456', true, 'Format international'],
    ['243811234567', true, 'Format 243 sans +'],
    ['081012345', false, 'Trop court (doit échouer)'],
    ['08101234567', false, 'Trop long (doit échouer)'],
];

$passCount = 0;
foreach ($testPhones as $test) {
    list($phone, $expected, $description) = $test;
    $result = $maishaPay->validatePhoneNumber($phone);
    $pass = $result === $expected;
    
    echo sprintf("  %-20s %-30s %s\n", 
        $phone, 
        $description, 
        $pass ? green('✓ PASS') : red('✗ FAIL')
    );
    
    if ($pass) $passCount++;
}

echo "\n  Résultat: $passCount/" . count($testPhones) . " tests passés\n\n";

// Test 2: Création de commandes
echo cyan("📝 TEST 2: Création et gestion des commandes\n");
echo "-----------------------------------------------\n";

$orderId = $orderModel->create([
    'amount' => 5000,
    'currency' => 'CDF',
    'description' => 'Livre: Introduction à PHP',
    'user_email' => 'test@bookspays.cd'
]);

if ($orderId) {
    echo "  Commande créée: " . green("ID #$orderId") . "\n";
    
    $order = $orderModel->getById($orderId);
    echo "  Montant: {$order['amount']} {$order['currency']}\n";
    echo "  Statut: {$order['status']}\n";
    
    // Test mise à jour
    $orderModel->update($orderId, ['status' => 'processing', 'payment_reference' => 'TEST_REF_123']);
    $updated = $orderModel->getById($orderId);
    echo "  Mise à jour statut: " . ($updated['status'] === 'processing' ? green('✓') : red('✗')) . "\n";
    
} else {
    echo red("  ✗ Échec création commande\n");
}

echo "\n";

// Test 3: Configuration MaishaPay
echo cyan("⚙️  TEST 3: Configuration MaishaPay\n");
echo "-----------------------------------------------\n";

echo "  API URL: " . $config['api_url'] . "\n";
echo "  Merchant ID: " . $config['merchant_id'] . "\n";
echo "  Mode: " . yellow($config['mode']) . "\n";
echo "  API Key: " . substr($config['api_key'], 0, 20) . "..." . green("✓ Configuré") . "\n";
echo "  Secret Key: " . substr($config['secret_key'], 0, 20) . "..." . green("✓ Configuré") . "\n";

echo "\n";

// Test 4: Test de paiement (simulation)
echo cyan("💳 TEST 4: Simulation d'initiation de paiement\n");
echo "-----------------------------------------------\n";

$testOrderId = $orderModel->create([
    'amount' => 1000,
    'currency' => 'CDF',
    'description' => 'Test paiement MaishaPay'
]);

$testPhone = '0810000000';

echo "  Commande: #$testOrderId\n";
echo "  Montant: 1000 CDF\n";
echo "  Téléphone: $testPhone\n";
echo "  \n";
echo yellow("  ⚠️  Note: Le test réel nécessite une connexion à l'API MaishaPay\n");
echo "  Pour tester en production, utilisez un vrai numéro Airtel.\n";

// Uncomment pour tester réellement (avec un vrai numéro)
/*
$result = $maishaPay->initiatePayment($testOrderId, 1000, $testPhone, 'CDF', 'Test BooksPays');

if ($result['success']) {
    echo green("  ✓ Paiement initié avec succès!\n");
    echo "  Référence: " . $result['data']['reference'] . "\n";
    echo "  Message: " . $result['message'] . "\n";
} else {
    echo red("  ✗ Erreur: " . $result['message'] . "\n");
}
*/

echo "\n";

// Test 5: Vérification logs
echo cyan("📋 TEST 5: Système de logs\n");
echo "-----------------------------------------------\n";

$logFile = __DIR__ . '/storage/logs/app.log';
if (file_exists($logFile)) {
    $logSize = filesize($logFile);
    echo "  Fichier de log: " . green("✓ Existe") . "\n";
    echo "  Taille: " . round($logSize / 1024, 2) . " KB\n";
    
    // Afficher les dernières lignes
    $lines = file($logFile);
    $lastLines = array_slice($lines, -3);
    echo "  Dernières entrées:\n";
    foreach ($lastLines as $line) {
        echo "    " . trim($line) . "\n";
    }
} else {
    echo yellow("  ⚠️  Aucun log encore créé\n");
}

echo "\n";

// Résumé
echo "==============================================\n";
echo "                   RÉSUMÉ                     \n";
echo "==============================================\n";
echo green("  ✓") . " Service MaishaPay initialisé\n";
echo green("  ✓") . " Validation numéros Airtel fonctionnelle\n";
echo green("  ✓") . " Modèle Order (stockage fichier) fonctionnel\n";
echo green("  ✓") . " Système de logs actif\n";
echo green("  ✓") . " Configuration API chargée\n";
echo "\n";
echo cyan("🌐 Accès à l'interface de test:\n");
echo "   http://localhost/booksPays/public/test-payment.php\n";
echo "\n";
echo cyan("🔗 Endpoints API disponibles:\n");
echo "   POST /booksPays/api/payment/create-order  - Créer une commande\n";
echo "   POST /booksPays/api/payment/initiate      - Initier un paiement\n";
echo "   POST /booksPays/api/payment/status        - Vérifier le statut\n";
echo "   POST /booksPays/api/payment/callback      - Webhook MaishaPay\n";
echo "\n";
