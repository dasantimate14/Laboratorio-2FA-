<?php
session_start();

// Verificar que esté autenticado Y que haya pasado 2FA
if (!isset($_SESSION['autenticado']) || !isset($_SESSION['2fa_verificado'])) {
    header('Location: login.php');
    exit;
}

$nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
$correo = $_SESSION['usuario_correo'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema 2FA</title>
    <!-- 🔗 Enlace al CSS externo -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <h1>🔐 Sistema con 2FA</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($nombre); ?></span>
                <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="welcome-card">
            <div class="success-icon">✓</div>
            <h2>¡Bienvenido, <?php echo htmlspecialchars($nombre); ?>!</h2>
            <p>Has iniciado sesión correctamente con autenticación de dos factores</p>
            <p style="margin-top: 10px; font-size: 14px; color: #999;">
                <?php echo htmlspecialchars($correo); ?>
            </p>
            <span class="security-badge">🛡️ Cuenta Protegida con 2FA</span>
        </div>
        
        <div class="info-cards">
            <div class="info-card">
                <div class="icon">🔒</div>
                <h3>Seguridad Mejorada</h3>
                <p>
                    Tu cuenta está protegida con autenticación de dos factores (2FA), 
                    agregando una capa adicional de seguridad más allá de tu contraseña.
                </p>
            </div>
            
            <div class="info-card">
                <div class="icon">📱</div>
                <h3>Google Authenticator</h3>
                <p>
                    Utilizas códigos de un solo uso basados en tiempo (TOTP) generados 
                    por Google Authenticator para verificar tu identidad.
                </p>
            </div>
            
            <div class="info-card">
                <div class="icon">✅</div>
                <h3>Verificación Exitosa</h3>
                <p>
                    Has completado exitosamente ambas fases de autenticación: 
                    contraseña y código 2FA. Tu sesión es segura.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
