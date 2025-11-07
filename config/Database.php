<?php
/**
 * Clase Database
 * Maneja la conexión a la base de datos usando PDO
 * Patrón Singleton para una única instancia
 */
class Database {
    private static $instance = null;
    private $connection;
    
    // Configuración de la base de datos (NO usar root)
    private $host = "localhost";
    private $database = "lab_2fa";
    private $username = "usuario_lab2fa";
    private $password = "Password123!";
    private $charset = "utf8mb4";
    
    /**
     * Constructor privado para Singleton
     */
    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->database};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch (PDOException $e) {
            $this->logError("Error de conexión: " . $e->getMessage());
            die("Error de conexión a la base de datos. Consulte los logs.");
        }
    }
    
    /**
     * Obtener instancia única de la clase
     * 
     * @return Database Instancia de la clase
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtener la conexión PDO
     * 
     * @return PDO Objeto de conexión
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Registrar errores en archivo log
     * 
     * @param string $mensaje Mensaje de error
     */
    private function logError($mensaje) {
        $logFile = __DIR__ . '/../logs/errores.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$mensaje}" . PHP_EOL;
        
        // Crear directorio logs si no existe
        $logDir = dirname($logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
    
    /**
     * Prevenir clonación del objeto
     */
    private function __clone() {}
    
    /**
     * Prevenir deserialización
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un singleton");
    }
}