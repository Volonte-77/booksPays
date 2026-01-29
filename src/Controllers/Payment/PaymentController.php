<?php

/**
 * Contrôleur de paiement BooksPays
 * Gère les transactions MaishaPay (Airtel Money RDC)
 * 
 * @package BooksPays
 */
class PaymentController {
    private $maishaPay;
    private $orderModel;
    private $logger;
    private $db;
    
    public function __construct($maishaPay, $orderModel, $logger, $db = null) {
        $this->maishaPay = $maishaPay;
        $this->orderModel = $orderModel;
        $this->logger = $logger;
        $this->db = $db;
    }
    
    /**
     * Afficher le formulaire de paiement
     */
    public function showPaymentForm($orderId) {
        $order = $this->orderModel->getById($orderId);
        
        if (!$order) {
            return $this->jsonResponse(['error' => 'Commande non trouvée'], 404);
        }
        
        if ($order['status'] !== 'pending') {
            return $this->jsonResponse(['error' => 'Cette commande a déjà été traitée'], 400);
        }
        
        return ['order' => $order];
    }
    
    /**
     * Initier un nouveau paiement
     */
    public function initiatePayment() {
        // Récupérer les données POST
        $input = $this->getJsonInput();
        
        if (!$input) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }
        
        // Valider les champs requis
        $required = ['order_id', 'phone'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => "Le champ '$field' est requis"
                ], 400);
            }
        }
        
        $orderId = (int) $input['order_id'];
        $phone = $input['phone'];
        $currency = $input['currency'] ?? 'CDF';
        
        // Récupérer la commande
        $order = $this->orderModel->getById($orderId);
        
        if (!$order) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);
        }
        
        if ($order['status'] !== 'pending') {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Cette commande ne peut plus être payée. Statut: ' . $order['status']
            ], 400);
        }
        
        // Valider le numéro de téléphone
        if (!$this->maishaPay->validatePhoneNumber($phone)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Numéro Airtel invalide. Utilisez le format: 081XXXXXXX ou 099XXXXXXX'
            ], 400);
        }
        
        // Initier le paiement via MaishaPay
        $result = $this->maishaPay->initiatePayment(
            $orderId,
            $order['amount'],
            $phone,
            $currency,
            $order['description'] ?? "Achat livre - Commande #$orderId"
        );
        
        if ($result['success']) {
            // Mettre à jour la commande
            $this->orderModel->update($orderId, [
                'status' => 'processing',
                'payment_reference' => $result['data']['reference'],
                'payment_phone' => $phone,
                'payment_initiated_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->logger->info("Payment initiated for order #$orderId", [
                'reference' => $result['data']['reference']
            ]);
            
            return $this->jsonResponse([
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'order_id' => $orderId,
                    'reference' => $result['data']['reference'],
                    'amount' => $order['amount'],
                    'currency' => $currency,
                    'status' => 'processing'
                ]
            ]);
        } else {
            $this->logger->error("Payment initiation failed for order #$orderId", [
                'error' => $result['message']
            ]);
            
            return $this->jsonResponse([
                'success' => false,
                'message' => $result['message']
            ], 400);
        }
    }
    
    /**
     * Vérifier le statut d'un paiement
     */
    public function checkStatus($orderId = null) {
        if (!$orderId) {
            $input = $this->getJsonInput();
            $orderId = $input['order_id'] ?? null;
        }
        
        if (!$orderId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'ID de commande requis'
            ], 400);
        }
        
        $order = $this->orderModel->getById($orderId);
        
        if (!$order) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);
        }
        
        // Si pas de référence de paiement, retourner le statut local
        if (empty($order['payment_reference'])) {
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'order_id' => $orderId,
                    'status' => $order['status'],
                    'message' => 'Aucun paiement initié pour cette commande'
                ]
            ]);
        }
        
        // Vérifier le statut auprès de MaishaPay
        $result = $this->maishaPay->checkPaymentStatus($order['payment_reference']);
        
        if ($result['success']) {
            $paymentStatus = $result['data']['status'];
            
            // Mettre à jour le statut de la commande si nécessaire
            if ($paymentStatus === 'completed' && $order['status'] !== 'completed') {
                $this->orderModel->update($orderId, [
                    'status' => 'completed',
                    'paid_at' => date('Y-m-d H:i:s'),
                    'payment_transaction_id' => $result['data']['transaction_id'] ?? null
                ]);
                
                $this->logger->info("Order #$orderId completed successfully");
                
                // Ici vous pouvez déclencher l'envoi du livre PDF
                $this->onPaymentCompleted($order);
            } elseif ($paymentStatus === 'failed' && $order['status'] !== 'failed') {
                $this->orderModel->update($orderId, [
                    'status' => 'failed',
                    'failed_at' => date('Y-m-d H:i:s')
                ]);
                
                $this->logger->info("Order #$orderId payment failed");
            }
            
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'order_id' => $orderId,
                    'reference' => $order['payment_reference'],
                    'status' => $paymentStatus,
                    'original_status' => $result['data']['original_status'],
                    'amount' => $order['amount'],
                    'message' => $this->getStatusMessage($paymentStatus)
                ]
            ]);
        }
        
        return $this->jsonResponse([
            'success' => true,
            'data' => [
                'order_id' => $orderId,
                'status' => $order['status'],
                'message' => 'Vérification du statut en cours...'
            ]
        ]);
    }
    
    /**
     * Webhook callback de MaishaPay
     */
    public function webhookCallback() {
        $input = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
        $payload = json_decode($input, true);
        
        $this->logger->info("MaishaPay webhook received", ['payload' => $payload]);
        
        if (!$payload) {
            return $this->jsonResponse(['error' => 'Invalid payload'], 400);
        }
        
        // Valider la signature
        if (!$this->maishaPay->validateWebhook($payload, $signature)) {
            $this->logger->warning("Invalid webhook signature");
            return $this->jsonResponse(['error' => 'Invalid signature'], 401);
        }
        
        $reference = $payload['reference'] ?? null;
        $status = strtolower($payload['status'] ?? '');
        
        if (!$reference) {
            return $this->jsonResponse(['error' => 'Missing reference'], 400);
        }
        
        // Trouver la commande par référence
        $order = $this->orderModel->getByReference($reference);
        
        if (!$order) {
            $this->logger->warning("Webhook: Order not found for reference: $reference");
            return $this->jsonResponse(['error' => 'Order not found'], 404);
        }
        
        // Traiter selon le statut
        if (in_array($status, ['success', 'successful', 'completed'])) {
            if ($order['status'] !== 'completed') {
                $this->orderModel->update($order['id'], [
                    'status' => 'completed',
                    'paid_at' => date('Y-m-d H:i:s'),
                    'payment_transaction_id' => $payload['transactionId'] ?? null
                ]);
                
                $this->logger->info("Order #{$order['id']} completed via webhook");
                $this->onPaymentCompleted($order);
            }
        } elseif (in_array($status, ['failed', 'cancelled', 'rejected'])) {
            if (!in_array($order['status'], ['failed', 'cancelled'])) {
                $this->orderModel->update($order['id'], [
                    'status' => 'failed',
                    'failed_at' => date('Y-m-d H:i:s'),
                    'failure_reason' => $payload['message'] ?? 'Transaction échouée'
                ]);
                
                $this->logger->info("Order #{$order['id']} failed via webhook");
            }
        }
        
        return $this->jsonResponse(['success' => true]);
    }
    
    /**
     * Callback quand un paiement est complété
     * À personnaliser selon vos besoins
     */
    private function onPaymentCompleted($order) {
        // TODO: Envoyer le livre PDF par email ou créer un lien de téléchargement
        // TODO: Envoyer une notification au client
        // TODO: Mettre à jour l'inventaire si nécessaire
        
        $this->logger->info("Processing completed payment for order #{$order['id']}", [
            'product_id' => $order['product_id'] ?? null,
            'user_email' => $order['user_email'] ?? null
        ]);
    }
    
    /**
     * Créer une nouvelle commande de test
     */
    public function createTestOrder() {
        $input = $this->getJsonInput();
        
        $amount = $input['amount'] ?? 1000;
        $description = $input['description'] ?? 'Commande de test';
        $userEmail = $input['email'] ?? 'test@bookspays.com';
        
        $orderId = $this->orderModel->create([
            'amount' => $amount,
            'currency' => 'CDF',
            'description' => $description,
            'user_email' => $userEmail,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return $this->jsonResponse([
            'success' => true,
            'message' => 'Commande créée avec succès',
            'data' => [
                'order_id' => $orderId,
                'amount' => $amount,
                'status' => 'pending'
            ]
        ]);
    }
    
    /**
     * Obtenir le message correspondant au statut
     */
    private function getStatusMessage($status) {
        $messages = [
            'pending' => 'Paiement en attente de confirmation',
            'processing' => 'Paiement en cours de traitement',
            'completed' => 'Paiement reçu avec succès ! Votre livre sera bientôt disponible.',
            'failed' => 'Le paiement a échoué. Veuillez réessayer.',
            'cancelled' => 'Le paiement a été annulé.',
            'expired' => 'Le délai de paiement a expiré. Veuillez créer une nouvelle commande.'
        ];
        
        return $messages[$status] ?? 'Statut inconnu';
    }
    
    /**
     * Récupérer les données JSON de la requête
     */
    private function getJsonInput() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?: [];
    }
    
    /**
     * Envoyer une réponse JSON
     */
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
