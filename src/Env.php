<?php

/**
 * Chargement des variables d'environnement
 * Lit le fichier .env et définit les constantes
 */

class Env {
    private static $loaded = false;
    private static $vars = [];
    
    /**
     * Charger le fichier .env
     */
    public static function load($path = null) {
        if (self::$loaded) return;
        
        $path = $path ?: dirname(__DIR__) . '/.env';
        
        if (!file_exists($path)) {
            // Utiliser les valeurs par défaut si pas de .env
            return;
        }
        
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Ignorer les commentaires
            if (strpos(trim($line), '#') === 0) continue;
            
            // Parser KEY=value
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Supprimer les guillemets
                $value = trim($value, '"\'');
                
                self::$vars[$key] = $value;
                
                // Définir dans $_ENV et putenv
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
        
        self::$loaded = true;
    }
    
    /**
     * Récupérer une variable d'environnement
     */
    public static function get($key, $default = null) {
        // D'abord vérifier notre cache
        if (isset(self::$vars[$key])) {
            return self::$vars[$key];
        }
        
        // Puis $_ENV
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }
        
        // Puis getenv
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }
        
        return $default;
    }
    
    /**
     * Vérifier si on est en production
     */
    public static function isProduction() {
        return self::get('APP_ENV', 'production') === 'production';
    }
    
    /**
     * Vérifier si on est en développement
     */
    public static function isDevelopment() {
        return self::get('APP_ENV', 'production') === 'development';
    }
}
