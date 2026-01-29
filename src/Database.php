<?php

class Database {
    private static $connection = null;
    private $config;
    
    public function __construct($config) {
        $this->config = $config;
    }
    
    public function connect() {
        try {
            $this->connection = new mysqli(
                $this->config['host'],
                $this->config['user'],
                $this->config['password'],
                $this->config['database']
            );
            
            if ($this->connection->connect_error) {
                throw new Exception('Erreur de connexion: ' . $this->connection->connect_error);
            }
            
            $this->connection->set_charset($this->config['charset']);
            return $this->connection;
        } catch (Exception $e) {
            die('Erreur DB: ' . $e->getMessage());
        }
    }
    
    public static function getInstance($config) {
        if (self::$connection === null) {
            $db = new self($config);
            self::$connection = $db->connect();
        }
        return self::$connection;
    }
}
