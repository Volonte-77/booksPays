<?php

/**
 * Classe de validation des données
 */
class Validator {
    private $errors = [];
    
    public function validate($data, $rules) {
        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            
            foreach ($fieldRules as $rule) {
                $this->checkRule($field, $data[$field] ?? null, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    private function checkRule($field, $value, $rule) {
        if (strpos($rule, ':') !== false) {
            list($ruleName, $param) = explode(':', $rule);
        } else {
            $ruleName = $rule;
            $param = null;
        }
        
        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    $this->errors[$field][] = "$field est requis";
                }
                break;
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "$field doit être un email valide";
                }
                break;
            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->errors[$field][] = "$field doit être numérique";
                }
                break;
            case 'min':
                if ($value && strlen($value) < $param) {
                    $this->errors[$field][] = "$field doit avoir au minimum $param caractères";
                }
                break;
            case 'max':
                if ($value && strlen($value) > $param) {
                    $this->errors[$field][] = "$field ne doit pas dépasser $param caractères";
                }
                break;
        }
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function hasErrors() {
        return !empty($this->errors);
    }
}
