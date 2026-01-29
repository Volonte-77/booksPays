<?php

/**
 * Modèle Order - Gestion des commandes
 */
class Order {
    private $db;
    private $table = 'orders';
    
    // Mode fichier JSON si pas de DB
    private $useFileStorage = false;
    private $storageFile;
    
    public function __construct($db = null) {
        $this->db = $db;
        
        // Si pas de connexion DB, utiliser le stockage fichier
        if (!$db || !($db instanceof mysqli) || $db->connect_error) {
            $this->useFileStorage = true;
            $this->storageFile = dirname(__DIR__, 2) . '/storage/orders.json';
            $this->initFileStorage();
        }
    }
    
    /**
     * Initialiser le stockage fichier
     */
    private function initFileStorage() {
        $dir = dirname($this->storageFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (!file_exists($this->storageFile)) {
            file_put_contents($this->storageFile, json_encode(['orders' => [], 'next_id' => 1]));
        }
    }
    
    /**
     * Lire les données du fichier
     */
    private function readStorage() {
        $content = file_get_contents($this->storageFile);
        return json_decode($content, true) ?: ['orders' => [], 'next_id' => 1];
    }
    
    /**
     * Écrire les données dans le fichier
     */
    private function writeStorage($data) {
        file_put_contents($this->storageFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    
    /**
     * Créer une nouvelle commande
     */
    public function create($data) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            $id = $storage['next_id'];
            
            $order = array_merge([
                'id' => $id,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ], $data);
            
            $storage['orders'][$id] = $order;
            $storage['next_id'] = $id + 1;
            
            $this->writeStorage($storage);
            
            return $id;
        }
        
        // Version MySQL
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $types = str_repeat('s', count($data));
        
        $sql = "INSERT INTO {$this->table} ($columns, created_at) VALUES ($placeholders, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...array_values($data));
        
        if ($stmt->execute()) {
            return $this->db->insert_id;
        }
        
        return false;
    }
    
    /**
     * Récupérer une commande par ID
     */
    public function getById($id) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            return $storage['orders'][$id] ?? null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Récupérer une commande par référence de paiement
     */
    public function getByReference($reference) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            foreach ($storage['orders'] as $order) {
                if (isset($order['payment_reference']) && $order['payment_reference'] === $reference) {
                    return $order;
                }
            }
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE payment_reference = ?");
        $stmt->bind_param('s', $reference);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Mettre à jour une commande
     */
    public function update($id, $data) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            if (!isset($storage['orders'][$id])) {
                return false;
            }
            
            $data['updated_at'] = date('Y-m-d H:i:s');
            $storage['orders'][$id] = array_merge($storage['orders'][$id], $data);
            $this->writeStorage($storage);
            
            return true;
        }
        
        $sets = [];
        $values = [];
        $types = '';
        
        foreach ($data as $key => $value) {
            $sets[] = "$key = ?";
            $values[] = $value;
            $types .= 's';
        }
        
        $values[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . ", updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$values);
        
        return $stmt->execute();
    }
    
    /**
     * Mettre à jour le statut
     */
    public function updateStatus($id, $status) {
        return $this->update($id, ['status' => $status]);
    }
    
    /**
     * Récupérer toutes les commandes
     */
    public function getAll($limit = 50) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            $orders = array_values($storage['orders']);
            usort($orders, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
            return array_slice($orders, 0, $limit);
        }
        
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Récupérer les commandes d'un utilisateur
     */
    public function getUserOrders($userId) {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            return array_filter($storage['orders'], fn($o) => ($o['user_id'] ?? null) == $userId);
        }
        
        $stmt = $this->db->prepare(
            "SELECT o.*, p.title, p.author FROM {$this->table} o 
             LEFT JOIN products p ON o.product_id = p.id 
             WHERE o.user_id = ? 
             ORDER BY o.created_at DESC"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Statistiques
     */
    public function getStats() {
        if ($this->useFileStorage) {
            $storage = $this->readStorage();
            $orders = $storage['orders'];
            
            return [
                'total_orders' => count($orders),
                'total_revenue' => array_sum(array_column($orders, 'amount')),
                'completed_orders' => count(array_filter($orders, fn($o) => $o['status'] === 'completed')),
                'pending_orders' => count(array_filter($orders, fn($o) => $o['status'] === 'pending'))
            ];
        }
        
        $result = $this->db->query(
            "SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(amount), 0) as total_revenue,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders
            FROM {$this->table}"
        );
        
        return $result->fetch_assoc();
    }
}
