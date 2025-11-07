<?php
session_start();

// Si ya está autenticado completamente, redirigir al dashboard
if (isset($_SESSION['autenticado']) && isset($_SESSION['2fa_verificado'])) {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../classes/Sanitizer.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

$error = '';
$mostrar_2fa = false;

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['usuario']) && isset($_POST['password'])) {
        // FASE 1: Validar usuario y contraseña
        $usuario = Sanitizer::sanitizeUsername($_POST['usuario']);
        $password = $_POST['password'];
        
        try {
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT id, nombre, apellido, correo, HashMagic, secret_2fa 
                    FROM usuarios 
                    WHERE usuario = :usuario AND activo = 1";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':usuario', $usuario, PDO::PARAM_STR);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['HashMagic'])) {
                // Credenciales correctas
                $_SESSION['autenticado'] = true;
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre'];
                $_SESSION['usuario_correo'] = $user['correo'];
                $_SESSION['secret_2fa'] = $user['secret_2fa'];
                
                // Mostrar formulario 2FA
                $mostrar_2fa = true;
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
            
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            $error = 'Error del sistema. Intente nuevamente.';
        }
        
    } elseif (isset($_POST['codigo_2fa'])) {
        // FASE 2: Validar código 2FA
        $codigo = $_POST['codigo_2fa'];
        $secret = $_SESSION['secret_2fa'] ?? '';
        
        if (empty($secret)) {
            $error = 'Sesión expirada. Inicie sesión nuevamente.';
        } else {
            $g = new GoogleAuthenticator();
            
            if ($g->checkCode($secret, $codigo)) {
                $_SESSION['2fa_verificado'] = true;
                unset($_SESSION['secret_2fa']); 
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Código 2FA incorrecto. Intente nuevamente.';
                $mostrar_2fa = true;
            }
        }
    }
}

if (isset($_SESSION['autenticado']) && !isset($_SESSION['2fa_verificado'])) {
    $mostrar_2fa = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión - 2FA</title>
    <!-- 🔗 CSS externo -->
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>
    <div class="container">
        <?php if (!$mostrar_2fa): ?>
            <!-- FASE 1: Login con Usuario y Contraseña -->
            <h2>Inicio de Sesión</h2>
            <p class="subtitle">Ingrese sus credenciales</p>
            
            <div class="phase-indicator">
                <span class="active">1</span>
                <span>2</span>
            </div>
            
            <?php if ($error): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit">Continuar</button>
            </form>
            
            <div class="link">
                <a href="registrese_form.php">¿No tiene cuenta? Regístrese aquí</a>
            </div>
            
        <?php else: ?>
            <!-- FASE 2: Verificación 2FA -->
            <h2>Verificación 2FA</h2>
            <p class="subtitle">Ingrese el código de Google Authenticator</p>
            
            <div class="phase-indicator">
                <span class="completed">✓</span>
                <span class="active">2</span>
            </div>
            
            <?php if ($error): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <h3>📱 Abra Google Authenticator</h3>
                <p>Ingrese el código de 6 dígitos que aparece en su aplicación Google Authenticator.</p>
                <p style="margin-top: 10px;"><strong>Nota:</strong> El código cambia cada 30 segundos.</p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="codigo_2fa">Código de Verificación</label>
                    <input type="text" 
                           id="codigo_2fa" 
                           name="codigo_2fa" 
                           class="code-input"
                           maxlength="6" 
                           pattern="[0-9]{6}"
                           placeholder="000000"
                           required 
                           autofocus>
                </div>
                
                <button type="submit">Verificar e Ingresar</button>
            </form>
            
            <div class="link">
                <a href="?logout=1">Cancelar</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto-formateo del código 2FA
        const codigoInput = document.getElementById('codigo_2fa');
        if (codigoInput) {
            codigoInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 6) this.value = this.value.slice(0, 6);
            });
        }
    </script>
</body>
</html>
<?php
// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
