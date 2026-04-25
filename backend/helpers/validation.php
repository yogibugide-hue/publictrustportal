<?php
class Validation {
    private $errors = [];
    private $data = [];
    
    public function validate($data, $rules) {
        $this->data = $data;
        $this->errors = [];
        
        foreach ($rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            
            foreach ($rules as $rule) {
                $this->applyRule($field, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    private function applyRule($field, $rule) {
        $value = $this->data[$field] ?? null;
        
        if ($rule === 'required' && empty($value)) {
            $this->addError($field, 'The ' . $field . ' field is required');
            return;
        }
        
        if (empty($value) && $rule !== 'required') {
            return;
        }
        
        if (strpos($rule, 'min:') === 0) {
            $min = explode(':', $rule)[1];
            if (strlen($value) < $min) {
                $this->addError($field, 'The ' . $field . ' must be at least ' . $min . ' characters');
            }
        }
        
        if (strpos($rule, 'max:') === 0) {
            $max = explode(':', $rule)[1];
            if (strlen($value) > $max) {
                $this->addError($field, 'The ' . $field . ' may not be greater than ' . $max . ' characters');
            }
        }
        
        if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'The ' . $field . ' must be a valid email address');
        }
        
        if (strpos($rule, 'matches:') === 0) {
            $matchField = explode(':', $rule)[1];
            if ($value !== ($this->data[$matchField] ?? null)) {
                $this->addError($field, 'The ' . $field . ' confirmation does not match');
            }
        }
        
        if ($rule === 'numeric' && !is_numeric($value)) {
            $this->addError($field, 'The ' . $field . ' must be a number');
        }
        
        if ($rule === 'integer' && !filter_var($value, FILTER_VALIDATE_INT)) {
            $this->addError($field, 'The ' . $field . ' must be an integer');
        }
        
        if ($rule === 'boolean' && !is_bool($value) && !in_array($value, [0, 1, '0', '1', true, false])) {
            $this->addError($field, 'The ' . $field . ' must be true or false');
        }
        
        if (strpos($rule, 'in:') === 0) {
            $allowed = explode(',', explode(':', $rule)[1]);
            if (!in_array($value, $allowed)) {
                $this->addError($field, 'The selected ' . $field . ' is invalid');
            }
        }
    }
    
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    public function errors() {
        return $this->errors;
    }
    
    public function fails() {
        return !empty($this->errors);
    }
    
    public function validated() {
        return $this->data;
    }
}
?>