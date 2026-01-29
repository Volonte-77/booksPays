<?php

/**
 * Logger simple pour BooksPays
 */
class Logger {
    private $logPath;
    private $logFile;
    
    public function __construct($logPath) {
        $this->logPath = rtrim($logPath, '/\\');
        $this->logFile = $this->logPath . '/app.log';
        
        // Créer le dossier si nécessaire
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }
    
    public function log($message, $level = 'INFO', $context = []) {
        $timestamp = date('Y-m-d H:i:s');
        
        // Formater le contexte
        $contextString = '';
        if (!empty($context)) {
            if (is_array($context)) {
                $contextString = ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
            } else {
                $contextString = ' ' . (string) $context;
            }
        }
        
        // Formater le message
        if (is_array($message)) {
            $message = json_encode($message, JSON_UNESCAPED_UNICODE);
        }
        
        $logMessage = "[$timestamp] [$level] $message$contextString" . PHP_EOL;
        
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    public function error($message, $context = []) {
        $this->log($message, 'ERROR', $context);
    }
    
    public function info($message, $context = []) {
        $this->log($message, 'INFO', $context);
    }
    
    public function debug($message, $context = []) {
        $this->log($message, 'DEBUG', $context);
    }
    
    public function warning($message, $context = []) {
        $this->log($message, 'WARNING', $context);
    }
}

