<?php

class Product {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function create($title, $author, $price, $file_path, $description = '') {
        $stmt = $this->db->prepare(
            "INSERT INTO products (title, author, price, file_path, description, created_at) 
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        
        $stmt->bind_param('ssdss', $title, $author, $price, $file_path, $description);
        
        if ($stmt->execute()) {
            return $this->db->insert_id;
        }
        
        return false;
    }
    
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getAll() {
        $result = $this->db->query("SELECT * FROM products ORDER BY created_at DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    public function update($id, $title, $author, $price, $description = '') {
        $stmt = $this->db->prepare(
            "UPDATE products SET title = ?, author = ?, price = ?, description = ? WHERE id = ?"
        );
        
        $stmt->bind_param('ssdsi', $title, $author, $price, $description, $id);
        
        return $stmt->execute();
    }
    
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        
        return $stmt->execute();
    }
}
