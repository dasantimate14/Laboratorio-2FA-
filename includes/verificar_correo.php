<?php
/**
 * verificar_correo.php
 * Verifica si un correo ya está registrado (llamada AJAX)
 */

// Activar errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido', 'existe' => false]);
    exit;
}

// Obtener el correo enviado
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';

// Validar que no esté vacío
if (empty($correo)) {
    echo json_encode(['error' => 'Correo no proporcionado', 'existe' => false]);
    exit;
}

// Validar formato básico
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'existe' => false,
        'error' => 'Formato de correo inválido'
    ]);
    exit;
}

try {
    // Incluir las clases necesarias
    require_once __DIR__ . '/../config/Database.php';
    
    // Conectar a la base de datos
    $db = Database::getInstance()->getConnection();
    
    // Verificar si el correo existe
    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE correo = :correo";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
    $stmt->execute();
    
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $existe = $resultado['total'] > 0;
    
    echo json_encode([
        'existe' => $existe,
        'correo' => $correo,
        'mensaje' => $existe ? 'Correo ya registrado' : 'Correo disponible'
    ]);
    
} catch (Exception $e) {
    // Log del error
    error_log("Error verificando correo: " . $e->getMessage());
    
    // Devolver que NO existe para permitir continuar
    echo json_encode([
        'error' => 'Error al verificar: ' . $e->getMessage(),
        'existe' => false
    ]);
}