<?php
/**
 * generar_qr.php
 * Genera el código QR para Google Authenticator después del registro
 */

session_start();

// Verificar que el usuario se haya registrado
if (!isset($_SESSION['usuario_registrado']) || !isset($_GET['id'])) {
    header('Location: registrese_form.php');
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../classes/RegistroUsuario.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

$usuario_id = intval($_GET['id']);
$correo = $_SESSION['correo_usuario'] ?? 'usuario@ejemplo.com';

// Generar secreto 2FA
$g = new GoogleAuthenticator();
$secret = $g->generateSecret();

// Guardar el secreto en la base de datos
$registro = new RegistroUsuario();
if ($registro->guardarSecret2FA($usuario_id, $secret)) {
    // Generar URL del QR
    $app = 'Sistema2FA-Lab';
    $url = GoogleQrUrl::generate($correo, $secret, $app);
    $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($url);
    
    // Guardar datos en sesión para el login
    $_SESSION['secret_generado'] = $secret;
} else {
    $error = "Error al generar el código 2FA";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar 2FA - Google Authenticator</title>
    <!-- 🔗 Enlace al CSS externo -->
    <link rel="stylesheet" href="../assets/css/generar_qr.css">
</head>
<body>
    <div class="container">
        <?php if (isset($error)): ?>
            <h2 style="color: #e74c3c;">Error</h2>
            <p><?php echo htmlspecialchars($error); ?></p>
            <a href="registrese_form.php" class="btn">Volver</a>
        <?php else: ?>
            <div class="success-icon">✓</div>
            <h2>¡Registro Exitoso!</h2>
            <p style="color: #666; margin-bottom: 20px;">
                Ahora configure la autenticación de dos factores (2FA)
            </p>
            
            <div class="instructions">
                <h3>📱 Instrucciones de Configuración</h3>
                <ol>
                    <li>Descargue <strong>Google Authenticator</strong> en su dispositivo móvil</li>
                    <li>Abra la aplicación y toque el botón <strong>"+"</strong></li>
                    <li>Seleccione <strong>"Escanear código QR"</strong></li>
                    <li>Escanee el código QR que aparece a continuación</li>
                    <li>La aplicación generará un código de 6 dígitos que cambia cada 30 segundos</li>
                </ol>
            </div>
            
            <div class="app-badges">
                <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" 
                   target="_blank" class="app-badge">
                    📲 Android (Play Store)
                </a>
                <a href="https://apps.apple.com/app/google-authenticator/id388497605" 
                   target="_blank" class="app-badge">
                    📲 iOS (App Store)
                </a>
            </div>
            
            <div class="qr-container">
                <img src="<?php echo htmlspecialchars($qr_url); ?>" 
                     alt="Código QR para Google Authenticator">
            </div>
            
            <div class="secret-code">
                <p>Si no puede escanear el código QR, ingrese manualmente este código:</p>
                <strong><?php echo htmlspecialchars($secret); ?></strong>
                <p>(Guarde este código en un lugar seguro)</p>
            </div>
            
            <div class="warning">
                <strong>⚠️ Importante:</strong> Guarde una captura de pantalla de este código QR 
                o el código secreto en un lugar seguro. Si pierde su dispositivo, necesitará 
                este código para restablecer su 2FA.
            </div>
            
            <a href="login.php" class="btn">Continuar al Login</a>
        <?php endif; ?>
    </div>
</body>
</html>
