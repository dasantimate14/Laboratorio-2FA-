<?php
/**
 * procesar_registro.php
 * Procesa el formulario de registro y crea el usuario
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/RegistroUsuario.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'exito' => false,
        'errores' => ['Método no permitido']
    ]);
    exit;
}

// Recopilar datos del formulario
$datos = [
    'nombre' => $_POST['nombre'] ?? '',
    'apellido' => $_POST['apellido'] ?? '',
    'correo' => $_POST['correo'] ?? '',
    'usuario' => $_POST['usuario'] ?? '',
    'sexo' => $_POST['sexo'] ?? '',
    'password' => $_POST['password'] ?? '',
    'password_confirm' => $_POST['password_confirm'] ?? ''
];

try {
    // Crear instancia de RegistroUsuario
    $registro = new RegistroUsuario();
    
    // Registrar usuario (valida y guarda)
    $resultado = $registro->registrarUsuario($datos);
    
    if ($resultado['exito']) {
        // Guardar en sesión para el siguiente paso (generar QR)
        $_SESSION['usuario_registrado'] = $resultado['usuario_id'];
        $_SESSION['correo_usuario'] = $datos['correo'];
        
        echo json_encode([
            'exito' => true,
            'mensaje' => $resultado['mensaje'],
            'usuario_id' => $resultado['usuario_id']
        ]);
    } else {
        echo json_encode([
            'exito' => false,
            'errores' => $resultado['errores']
        ]);
    }
    
} catch (Exception $e) {
    // Log del error
    error_log("Error en registro: " . $e->getMessage());
    
    echo json_encode([
        'exito' => false,
        'errores' => ['Error del servidor. Intente nuevamente.']
    ]);
}