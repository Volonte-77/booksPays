<?php

/**
 * Classe Router simple pour gérer les routes
 */
class Router {
    private $routes = [];
    
    public function post($path, $callback) {
        $this->routes['POST'][$path] = $callback;
    }
    
    public function get($path, $callback) {
        $this->routes['GET'][$path] = $callback;
    }
    
    public function dispatch($method, $path) {
        if (isset($this->routes[$method][$path])) {
            return call_user_func($this->routes[$method][$path]);
        }
        
        // Vérifier les routes avec paramètres
        foreach ($this->routes[$method] ?? [] as $route => $callback) {
            if (preg_match($route, $path, $matches)) {
                return call_user_func_array($callback, array_slice($matches, 1));
            }
        }
        
        return null;
    }
}
