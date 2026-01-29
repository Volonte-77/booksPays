<?php

/**
 * Configuration MaishaPay RDC - Airtel Money Only
 * Les valeurs sont lues depuis le fichier .env
 */

// Charger les variables d'environnement
require_once dirname(__DIR__) . '/src/Env.php';
Env::load();

// Récupérer l'URL de base
$baseUrl = Env::get('APP_URL', 'http://localhost/booksPays');

return [
    // URL API MaishaPay
    'api_url' => Env::get('MAISHAPAY_API_URL', 'https://api.maishapay.net/v2'),
    
    // Clés API
    'api_key' => Env::get('MAISHAPAY_API_KEY', ''),
    'secret_key' => Env::get('MAISHAPAY_SECRET_KEY', ''),
    'merchant_id' => Env::get('MAISHAPAY_MERCHANT_ID', ''),
    
    // Mode: test ou production
    'mode' => Env::get('MAISHAPAY_MODE', 'production'),
    
    // Opérateurs acceptés (Airtel RDC uniquement)
    'operators' => [
        'airtel' => [
            'code' => 'AIRTELMONEY',
            'name' => 'Airtel Money RDC',
            'enabled' => true,
            'min_amount' => 100,
            'max_amount' => 5000000,
            'prefix' => ['0810', '0811', '0812', '0813', '0814', '0815', '0816', '0817', '0818', '0819',
                         '0990', '0991', '0992', '0993', '0994', '0995', '0996', '0997', '0998', '0999']
        ]
    ],
    
    // Devise
    'currency' => 'CDF',
    'currency_usd' => 'USD',
    
    // URLs de callback (IMPORTANT pour MaishaPay)
    'base_url' => $baseUrl,
    'callback_url' => $baseUrl . '/api/payment/callback',
    'return_url' => $baseUrl . '/payment/success',
    'cancel_url' => $baseUrl . '/payment/cancel',
    
    // Paramètres de timeout
    'timeout' => 60,
    'retry_count' => 3,
];
