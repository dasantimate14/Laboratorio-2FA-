<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Sanitizer.php';

/**
 * Clase RegistroUsuario
 * Maneja el registro de usuarios con validaciones y encriptación
 * Principio de Responsabilidad Única: cada método tiene una función específica
 */
class RegistroUsuario {
    private $db;
    private $errores = [];
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Verifica si un correo ya existe en la base de datos
     * 
     * @param string $correo Correo a verificar
     * @return bool True si existe, False si no
     */
    public function correoExiste($correo) {
        try {
            $sql = "SELECT COUNT(*) as total FROM usuarios WHERE correo = :correo";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
            $stmt->execute();
            
            $resultado = $stmt->fetch();
            return $resultado['total'] > 0;
            
        } catch (PDOException $e) {
            $this->logError("Error verificando correo: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verifica si un nombre de usuario ya existe
     * 
     * @param string $usuario Usuario a verificar
     * @return bool True si existe, False si no
     */
    public function usuarioExiste($usuario) {
        try {
            $sql = "SELECT COUNT(*) as total FROM usuarios WHERE usuario = :usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':usuario', $usuario, PDO::PARAM_STR);
            $stmt->execute();
            
            $resultado = $stmt->fetch();
            return $resultado['total'] > 0;
            
        } catch (PDOException $e) {
            $this->logError("Error verificando usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Genera hash seguro de la contraseña usando PASSWORD_BCRYPT
     * 
     * @param string $password Contraseña en texto plano
     * @return string Hash de la contraseña
     */
    public function generarHash($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Valida todos los datos del formulario
     * Usa paso por referencia para modificar los datos
     * 
     * @param array &$datos Array con los datos del formulario
     * @return bool True si válido, False si hay errores
     */
    public function validarDatos(&$datos) {
        $this->errores = [];
        
        // Validar nombre
        if (empty($datos['nombre'])) {
            $this->errores[] = "El nombre es requerido";
        } else {
            $datos['nombre'] = Sanitizer::sanitizeText($datos['nombre']);
            if (strlen($datos['nombre']) < 2) {
                $this->errores[] = "El nombre debe tener al menos 2 caracteres";
            }
        }
        
        // Validar apellido
        if (empty($datos['apellido'])) {
            $this->errores[] = "El apellido es requerido";
        } else {
            $datos['apellido'] = Sanitizer::sanitizeText($datos['apellido']);
            if (strlen($datos['apellido']) < 2) {
                $this->errores[] = "El apellido debe tener al menos 2 caracteres";
            }
        }
        
        // Validar correo
        if (empty($datos['correo'])) {
            $this->errores[] = "El correo es requerido";
        } else {
            $datos['correo'] = Sanitizer::sanitizeEmail($datos['correo']);
            if ($datos['correo'] === false) {
                $this->errores[] = "El formato del correo es inválido";
            } elseif ($this->correoExiste($datos['correo'])) {
                $this->errores[] = "Este correo ya está registrado";
            }
        }
        
        // Validar usuario
        if (empty($datos['usuario'])) {
            $this->errores[] = "El nombre de usuario es requerido";
        } else {
            $datos['usuario'] = Sanitizer::sanitizeUsername($datos['usuario']);
            if ($datos['usuario'] === false) {
                $this->errores[] = "El usuario solo puede contener letras, números, guiones y guiones bajos";
            } elseif ($this->usuarioExiste($datos['usuario'])) {
                $this->errores[] = "Este nombre de usuario ya está en uso";
            }
        }
        
        // Validar sexo
        if (empty($datos['sexo'])) {
            $this->errores[] = "Debe seleccionar el sexo";
        } else {
            $datos['sexo'] = Sanitizer::sanitizeSexo($datos['sexo']);
            if ($datos['sexo'] === false) {
                $this->errores[] = "Valor de sexo inválido";
            }
        }
        
        // Validar contraseña
        if (empty($datos['password'])) {
            $this->errores[] = "La contraseña es requerida";
        } else {
            $validacion = Sanitizer::validatePassword($datos['password']);
            if (!$validacion['valido']) {
                $this->errores[] = $validacion['mensaje'];
            }
        }
        
        // Validar confirmación de contraseña
        if (empty($datos['password_confirm'])) {
            $this->errores[] = "Debe confirmar la contraseña";
        } elseif ($datos['password'] !== $datos['password_confirm']) {
            $this->errores[] = "Las contraseñas no coinciden";
        }
        
        return empty($this->errores);
    }
    
    /**
     * Guarda los datos del usuario en la base de datos
     * 
     * @param array $datos Datos sanitizados del usuario
     * @return int|false ID del usuario insertado o false en error
     */
    public function guardarUsuario($datos) {
        try {
            $sql = "INSERT INTO usuarios (nombre, apellido, correo, usuario, sexo, HashMagic) 
                    VALUES (:nombre, :apellido, :correo, :usuario, :sexo, :hash)";
            
            $stmt = $this->db->prepare($sql);
            
            $hash = $this->generarHash($datos['password']);
            
            $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
            $stmt->bindParam(':apellido', $datos['apellido'], PDO::PARAM_STR);
            $stmt->bindParam(':correo', $datos['correo'], PDO::PARAM_STR);
            $stmt->bindParam(':usuario', $datos['usuario'], PDO::PARAM_STR);
            $stmt->bindParam(':sexo', $datos['sexo'], PDO::PARAM_STR);
            $stmt->bindParam(':hash', $hash, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
            
            return false;
            
        } catch (PDOException $e) {
            $this->logError("Error guardando usuario: " . $e->getMessage());
            $this->errores[] = "Error al guardar el usuario. Intente nuevamente.";
            return false;
        }
    }
    
    /**
     * Guarda el secreto 2FA para un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @param string $secret Secreto generado por Google Authenticator
     * @return bool True si se guardó correctamente
     */
    public function guardarSecret2FA($usuarioId, $secret) {
        try {
            // Validar el secreto
            $secret = Sanitizer::sanitizeSecret2FA($secret);
            if ($secret === false) {
                $this->errores[] = "Secreto 2FA inválido";
                return false;
            }
            
            $sql = "UPDATE usuarios SET secret_2fa = :secret WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            $stmt->bindParam(':secret', $secret, PDO::PARAM_STR);
            $stmt->bindParam(':id', $usuarioId, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            $this->logError("Error guardando secreto 2FA: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Registra un nuevo usuario completo
     * Método principal que coordina todo el proceso
     * 
     * @param array $datos Datos del formulario
     * @return array Resultado con éxito y mensaje/usuario_id
     */
    public function registrarUsuario($datos) {
        // Validar datos
        if (!$this->validarDatos($datos)) {
            return [
                'exito' => false,
                'errores' => $this->errores
            ];
        }
        
        // Guardar usuario
        $usuarioId = $this->guardarUsuario($datos);
        
        if ($usuarioId === false) {
            return [
                'exito' => false,
                'errores' => $this->errores
            ];
        }
        
        return [
            'exito' => true,
            'usuario_id' => $usuarioId,
            'mensaje' => 'Usuario registrado exitosamente'
        ];
    }
    
    /**
     * Obtiene los errores acumulados
     * 
     * @return array Array de mensajes de error
     */
    public function getErrores() {
        return $this->errores;
    }
    
    /**
     * Registra errores en el archivo log
     * 
     * @param string $mensaje Mensaje de error
     */
    private function logError($mensaje) {
        $logFile = __DIR__ . '/../logs/errores.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$mensaje}" . PHP_EOL;
        
        $logDir = dirname($logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}