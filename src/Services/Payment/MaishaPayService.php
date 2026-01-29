<?php

/**
 * Service de paiement MaishaPay RDC
 * Intégration Airtel Money uniquement
 * 
 * @package BooksPays
 * @author BooksPays Team
 */
class MaishaPayService {
    private $config;
    private $logger;
    private $apiUrl;
    private $apiKey;
    private $secretKey;
    private $merchantId;
    
    public function __construct($config, $logger) {
        $this->config = $config;
        $this->logger = $logger;
        $this->apiUrl = $config['api_url'];
        $this->apiKey = $config['api_key'];
        $this->secretKey = $config['secret_key'];
        $this->merchantId = $config['merchant_id'];
    }
    
    /**
     * Initier un paiement via MaishaPay (Airtel Money RDC)
     * 
     * @param string $orderId ID de la commande
     * @param float $amount Montant à payer
     * @param string $phoneNumber Numéro Airtel du client
     * @param string $currency Devise (CDF ou USD)
     * @param string $description Description du paiement
     * @return array Résultat de l'opération
     */
    public function initiatePayment($orderId, $amount, $phoneNumber, $currency = 'CDF', $description = '') {
        // Valider le numéro de téléphone
        if (!$this->validatePhoneNumber($phoneNumber)) {
            return [
                'success' => false,
                'message' => 'Numéro de téléphone Airtel invalide. Format attendu: 081XXXXXXX ou 099XXXXXXX',
                'code' => 'INVALID_PHONE'
            ];
        }
        
        // Valider le montant
        if (!$this->validateAmount($amount)) {
            $min = $this->config['operators']['airtel']['min_amount'];
            $max = $this->config['operators']['airtel']['max_amount'];
            return [
                'success' => false,
                'message' => "Montant invalide. Min: $min, Max: $max",
                'code' => 'INVALID_AMOUNT'
            ];
        }
        
        // Générer une référence unique
        $reference = $this->generateReference($orderId);
        
        // Préparer le payload selon l'API MaishaPay v2
        $payload = [
            'amount' => (float) $amount,
            'phone' => $this->formatPhoneNumber($phoneNumber),
            'currency' => strtoupper($currency),
            'gateway' => 'AIRTELMONEY',
            'reference' => $reference,
            'app' => 'BooksPays',
            'description' => $description ?: "Achat livre - Commande #$orderId"
        ];
        
        $this->logger->info("MaishaPay: Initiating payment", [
            'order_id' => $orderId,
            'reference' => $reference,
            'amount' => $amount,
            'currency' => $currency,
            'phone' => $this->maskPhone($phoneNumber)
        ]);
        
        // Envoyer la requête de paiement
        $response = $this->sendRequest('/payment/collect', $payload, 'POST');
        
        if ($response['success']) {
            $this->logger->info("MaishaPay: Payment initiated successfully", [
                'reference' => $reference,
                'transaction_id' => $response['data']['transactionId'] ?? null
            ]);
            
            return [
                'success' => true,
                'message' => 'Paiement initié. Veuillez confirmer sur votre téléphone Airtel.',
                'data' => [
                    'reference' => $reference,
                    'transaction_id' => $response['data']['transactionId'] ?? null,
                    'status' => 'pending',
                    'amount' => $amount,
                    'currency' => $currency
                ]
            ];
        } else {
            $this->logger->error("MaishaPay: Payment initiation failed", [
                'reference' => $reference,
                'error' => $response['message']
            ]);
            
            return $response;
        }
    }
    
    /**
     * Vérifier le statut d'un paiement
     * 
     * @param string $reference Référence du paiement
     * @return array Statut du paiement
     */
    public function checkPaymentStatus($reference) {
        $this->logger->info("MaishaPay: Checking payment status", ['reference' => $reference]);
        
        $payload = [
            'reference' => $reference
        ];
        
        $response = $this->sendRequest('/payment/status', $payload, 'POST');
        
        if ($response['success']) {
            $status = $this->mapPaymentStatus($response['data']['status'] ?? 'unknown');
            
            return [
                'success' => true,
                'data' => [
                    'reference' => $reference,
                    'status' => $status,
                    'original_status' => $response['data']['status'] ?? null,
                    'transaction_id' => $response['data']['transactionId'] ?? null,
                    'amount' => $response['data']['amount'] ?? null,
                    'message' => $response['data']['message'] ?? null
                ]
            ];
        }
        
        return $response;
    }
    
    /**
     * Vérifier le solde du compte marchand
     * 
     * @return array Solde du compte
     */
    public function checkBalance() {
        $this->logger->info("MaishaPay: Checking merchant balance");
        
        $response = $this->sendRequest('/account/balance', [], 'GET');
        
        return $response;
    }
    
    /**
     * Effectuer un transfert (disbursement) vers un numéro Airtel
     * Utile pour les remboursements
     * 
     * @param string $phoneNumber Numéro du destinataire
     * @param float $amount Montant à transférer
     * @param string $currency Devise
     * @param string $reason Motif du transfert
     * @return array Résultat du transfert
     */
    public function disbursement($phoneNumber, $amount, $currency = 'CDF', $reason = '') {
        if (!$this->validatePhoneNumber($phoneNumber)) {
            return [
                'success' => false,
                'message' => 'Numéro de téléphone Airtel invalide',
                'code' => 'INVALID_PHONE'
            ];
        }
        
        $reference = 'DISB_' . time() . '_' . rand(1000, 9999);
        
        $payload = [
            'amount' => (float) $amount,
            'phone' => $this->formatPhoneNumber($phoneNumber),
            'currency' => strtoupper($currency),
            'gateway' => 'AIRTELMONEY',
            'reference' => $reference,
            'description' => $reason ?: 'Remboursement BooksPays'
        ];
        
        $this->logger->info("MaishaPay: Initiating disbursement", [
            'reference' => $reference,
            'amount' => $amount,
            'phone' => $this->maskPhone($phoneNumber)
        ]);
        
        $response = $this->sendRequest('/payment/disburse', $payload, 'POST');
        
        return $response;
    }
    
    /**
     * Valider un numéro de téléphone Airtel RDC
     */
    public function validatePhoneNumber($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Retirer le préfixe 243 si présent
        if (strpos($phone, '243') === 0) {
            $phone = '0' . substr($phone, 3);
        }
        
        // Vérifier la longueur
        if (strlen($phone) !== 10) {
            return false;
        }
        
        // Vérifier le préfixe Airtel
        $prefix = substr($phone, 0, 4);
        $airtelPrefixes = $this->config['operators']['airtel']['prefix'];
        
        return in_array($prefix, $airtelPrefixes);
    }
    
    /**
     * Formater le numéro de téléphone au format international
     */
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Convertir en format international 243
        if (strpos($phone, '0') === 0) {
            $phone = '243' . substr($phone, 1);
        }
        
        // Ajouter le + si pas présent
        if (strpos($phone, '243') === 0 && strpos($phone, '+') !== 0) {
            $phone = '+' . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Masquer le numéro de téléphone pour les logs
     */
    private function maskPhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) >= 10) {
            return substr($phone, 0, 4) . '****' . substr($phone, -2);
        }
        return '****';
    }
    
    /**
     * Valider le montant
     */
    private function validateAmount($amount) {
        $amount = (float) $amount;
        $min = $this->config['operators']['airtel']['min_amount'];
        $max = $this->config['operators']['airtel']['max_amount'];
        
        return $amount >= $min && $amount <= $max;
    }
    
    /**
     * Générer une référence unique pour la transaction
     */
    private function generateReference($orderId) {
        return 'BP_' . $this->merchantId . '_' . $orderId . '_' . time() . '_' . bin2hex(random_bytes(4));
    }
    
    /**
     * Mapper le statut MaishaPay vers notre statut interne
     */
    private function mapPaymentStatus($status) {
        $statusMap = [
            'SUCCESS' => 'completed',
            'SUCCESSFUL' => 'completed',
            'COMPLETED' => 'completed',
            'PENDING' => 'pending',
            'PROCESSING' => 'processing',
            'FAILED' => 'failed',
            'CANCELLED' => 'cancelled',
            'REJECTED' => 'failed',
            'TIMEOUT' => 'failed',
            'EXPIRED' => 'expired'
        ];
        
        return $statusMap[strtoupper($status)] ?? 'unknown';
    }
    
    /**
     * Générer la signature pour l'authentification
     */
    private function generateSignature($data) {
        $dataString = json_encode($data);
        return hash_hmac('sha256', $dataString, $this->secretKey);
    }
    
    /**
     * Envoyer une requête à l'API MaishaPay
     */
    private function sendRequest($endpoint, $data = [], $method = 'POST') {
        $url = $this->apiUrl . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'X-Merchant-ID: ' . $this->merchantId,
            'X-Secret-Key: ' . $this->secretKey
        ];
        
        // Ajouter la signature si données présentes
        if (!empty($data)) {
            $headers[] = 'X-Signature: ' . $this->generateSignature($data);
        }
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config['timeout'] ?? 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
            curl_setopt($ch, CURLOPT_URL, $url);
        }
        
        // SSL configuration
        if ($this->config['mode'] === 'production') {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        
        curl_close($ch);
        
        // Log de la requête
        $this->logger->debug("MaishaPay API Request", [
            'url' => $url,
            'method' => $method,
            'http_code' => $httpCode
        ]);
        
        // Erreur cURL
        if ($curlErrno) {
            $this->logger->error("MaishaPay CURL Error", [
                'errno' => $curlErrno,
                'error' => $curlError
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur de connexion au serveur de paiement. Veuillez réessayer.',
                'code' => 'CONNECTION_ERROR',
                'details' => $curlError
            ];
        }
        
        // Parser la réponse
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->logger->error("MaishaPay Invalid JSON Response", [
                'response' => substr($response, 0, 500)
            ]);
            
            return [
                'success' => false,
                'message' => 'Réponse invalide du serveur de paiement',
                'code' => 'INVALID_RESPONSE'
            ];
        }
        
        // Analyser le code HTTP
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'data' => $result,
                'http_code' => $httpCode
            ];
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Erreur lors du traitement';
            
            $this->logger->error("MaishaPay API Error", [
                'http_code' => $httpCode,
                'message' => $errorMessage,
                'response' => $result
            ]);
            
            return [
                'success' => false,
                'message' => $this->translateError($errorMessage),
                'code' => $result['code'] ?? 'API_ERROR',
                'http_code' => $httpCode
            ];
        }
    }
    
    /**
     * Traduire les messages d'erreur en français
     */
    private function translateError($error) {
        $translations = [
            'Insufficient balance' => 'Solde insuffisant sur le compte',
            'Invalid phone number' => 'Numéro de téléphone invalide',
            'Transaction failed' => 'La transaction a échoué',
            'Network error' => 'Erreur réseau. Veuillez réessayer.',
            'Timeout' => 'Délai d\'attente dépassé. Veuillez réessayer.',
            'Invalid amount' => 'Montant invalide',
            'Duplicate transaction' => 'Transaction en double détectée',
            'User cancelled' => 'Transaction annulée par l\'utilisateur',
            'Invalid credentials' => 'Erreur d\'authentification marchand'
        ];
        
        foreach ($translations as $en => $fr) {
            if (stripos($error, $en) !== false) {
                return $fr;
            }
        }
        
        return $error;
    }
    
    /**
     * Valider le callback/webhook de MaishaPay
     */
    public function validateWebhook($payload, $signature) {
        $expectedSignature = hash_hmac('sha256', json_encode($payload), $this->secretKey);
        return hash_equals($expectedSignature, $signature);
    }
}
