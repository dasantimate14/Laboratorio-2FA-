<?php
/**
 * Clase Sanitizer
 * Métodos estáticos para sanitizar datos de entrada
 * Previene XSS, SQL Injection y otros ataques
 */
class Sanitizer {
    
    /**
     * Sanitiza texto general (nombres, apellidos)
     * Elimina tags HTML, convierte caracteres especiales
     * Mantiene caracteres válidos como tildes y apóstrofes
     * 
     * @param string $input Texto a sanitizar
     * @return string Texto sanitizado
     */
    public static function sanitizeText($input) {
        // Eliminar espacios al inicio y final
        $input = trim($input);
        
        // Eliminar tags HTML y PHP
        $input = strip_tags($input);
        
        // Convertir caracteres especiales a entidades HTML
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        // Eliminar espacios múltiples
        $input = preg_replace('/\s+/', ' ', $input);
        
        return $input;
    }
    
    /**
     * Sanitiza y valida correo electrónico
     * Aplica filtros de PHP y validación RFC
     * 
     * @param string $email Correo a sanitizar
     * @return string|false Correo sanitizado o false si inválido
     */
    public static function sanitizeEmail($email) {
        // Eliminar espacios
        $email = trim($email);
        
        // Sanitizar el correo
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        // Validar formato de correo
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Validación adicional con expresión regular
            $pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
            if (preg_match($pattern, $email)) {
                return strtolower($email);
            }
        }
        
        return false;
    }
    
    /**
     * Sanitiza nombre de usuario
     * Solo permite letras, números, guiones y guiones bajos
     * 
     * @param string $username Usuario a sanitizar
     * @return string|false Usuario sanitizado o false si inválido
     */
    public static function sanitizeUsername($username) {
        // Eliminar espacios
        $username = trim($username);
        
        // Convertir a minúsculas
        $username = strtolower($username);
        
        // Eliminar caracteres no permitidos
        $username = preg_replace('/[^a-z0-9_-]/', '', $username);
        
        // Validar longitud (mínimo 3, máximo 20 caracteres)
        if (strlen($username) >= 3 && strlen($username) <= 20) {
            return $username;
        }
        
        return false;
    }
    
    /**
     * Valida y sanitiza selección de sexo
     * Solo permite valores predefinidos
     * 
     * @param string $sexo Valor a validar
     * @return string|false Valor válido o false
     */
    public static function sanitizeSexo($sexo) {
        $valoresPermitidos = ['M', 'F', 'Otro'];
        
        $sexo = trim($sexo);
        $sexo = strtoupper($sexo);
        
        if (in_array($sexo, $valoresPermitidos)) {
            return $sexo;
        }
        
        return false;
    }
    
    /**
     * Sanitiza el secreto 2FA
     * Valida que sea una cadena base32 válida
     * 
     * @param string $secret Secreto a validar
     * @return string|false Secreto válido o false
     */
    public static function sanitizeSecret2FA($secret) {
        // El secreto debe ser alfanumérico en base32
        if (preg_match('/^[A-Z2-7=]+$/', $secret)) {
            return $secret;
        }
        
        return false;
    }
    
    /**
     * Valida contraseña
     * Verifica requisitos de seguridad
     * 
     * @param string $password Contraseña a validar
     * @return array ['valido' => bool, 'mensaje' => string]
     */
    public static function validatePassword($password) {
        $errores = [];
        
        // Longitud mínima
        if (strlen($password) < 8) {
            $errores[] = "La contraseña debe tener al menos 8 caracteres";
        }
        
        // Al menos una mayúscula
        if (!preg_match('/[A-Z]/', $password)) {
            $errores[] = "Debe contener al menos una letra mayúscula";
        }
        
        // Al menos una minúscula
        if (!preg_match('/[a-z]/', $password)) {
            $errores[] = "Debe contener al menos una letra minúscula";
        }
        
        // Al menos un número
        if (!preg_match('/[0-9]/', $password)) {
            $errores[] = "Debe contener al menos un número";
        }
        
        // Al menos un carácter especial
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?]/', $password)) {
            $errores[] = "Debe contener al menos un carácter especial";
        }
        
        return [
            'valido' => empty($errores),
            'mensaje' => implode(". ", $errores)
        ];
    }
}