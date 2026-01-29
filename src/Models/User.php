<?php

class User {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function create($email, $name, $password) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare(
            "INSERT INTO users (email, name, password, created_at) 
             VALUES (?, ?, ?, NOW())"
        );
        
        $stmt->bind_param('sss', $email, $name, $hashedPassword);
        
        if ($stmt->execute()) {
            return $this->db->insert_id;
        }
        
        return false;
    }
    
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public function update($id, $name, $email) {
        $stmt = $this->db->prepare(
            "UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?"
        );
        
        $stmt->bind_param('ssi', $name, $email, $id);
        
        return $stmt->execute();
    }
}
