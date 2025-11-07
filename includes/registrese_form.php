<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario - 2FA</title>
    <!-- 🔗 CSS externo -->
    <link rel="stylesheet" href="../assets/css/registrese.css">
</head>
<body>
    <div class="container">
        <h2>Registro de Usuario</h2>
        
        <div id="alertBox" class="alert"></div>
        
        <form id="formRegistro" method="POST">
            <div class="form-group">
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required>
                <span class="error-message" id="error-nombre"></span>
            </div>
            
            <div class="form-group">
                <label for="apellido">Apellido *</label>
                <input type="text" id="apellido" name="apellido" required>
                <span class="error-message" id="error-apellido"></span>
            </div>
            
            <div class="form-group">
                <label for="correo">Correo Electrónico *</label>
                <input type="email" id="correo" name="correo" required>
                <span class="error-message" id="error-correo"></span>
                <span class="success-message" id="success-correo">✓ Correo disponible</span>
            </div>
            
            <div class="form-group">
                <label for="usuario">Nombre de Usuario *</label>
                <input type="text" id="usuario" name="usuario" required>
                <span class="info-text">Solo letras, números, guiones y guiones bajos (3-20 caracteres)</span>
                <span class="error-message" id="error-usuario"></span>
            </div>
            
            <div class="form-group">
                <label for="sexo">Sexo *</label>
                <select id="sexo" name="sexo" required>
                    <option value="">Seleccione...</option>
                    <option value="M">Masculino</option>
                    <option value="F">Femenino</option>
                    <option value="Otro">Otro</option>
                </select>
                <span class="error-message" id="error-sexo"></span>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" required>
                <div class="password-strength">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                <span class="info-text">Mínimo 8 caracteres, mayúsculas, minúsculas, números y símbolos</span>
                <span class="error-message" id="error-password"></span>
            </div>
            
            <div class="form-group">
                <label for="password_confirm">Confirmar Contraseña *</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
                <span class="error-message" id="error-password_confirm"></span>
            </div>
            
            <button type="submit" id="btnSubmit">Registrarse</button>
        </form>
    </div>

    <!-- 🔗 jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- ⚙️ Script del formulario -->
    <script>
        $(document).ready(function() {
            let correoValido = false;
            let verificandoCorreo = false;
            
            $('#correo').on('blur', function() {
                const correo = $(this).val().trim();
                if (correo === '') return;
                
                const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
                if (!emailRegex.test(correo)) {
                    mostrarError('correo', 'Formato de correo inválido');
                    return;
                }
                
                verificandoCorreo = true;
                $('#btnSubmit').prop('disabled', true);
                
                $.ajax({
                    url: 'verificar_correo.php',
                    method: 'POST',
                    data: { correo },
                    dataType: 'json',
                    success: function(response) {
                        verificandoCorreo = false;
                        $('#btnSubmit').prop('disabled', false);
                        
                        if (response.existe) {
                            correoValido = false;
                            mostrarError('correo', 'Este correo ya está registrado');
                        } else {
                            correoValido = true;
                            limpiarError('correo');
                            $('#success-correo').addClass('show');
                        }
                    },
                    error: function() {
                        verificandoCorreo = false;
                        $('#btnSubmit').prop('disabled', false);
                        mostrarError('correo', 'Error al verificar el correo');
                    }
                });
            });
            
            $('#password').on('input', function() {
                const password = $(this).val();
                let strength = 0;
                if (password.length >= 8) strength++;
                if (/[a-z]/.test(password)) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[!@#$%^&*()_+\-=\[\]{};:'",.<>?]/.test(password)) strength++;
                
                const bar = $('#passwordStrengthBar');
                bar.removeClass('strength-weak strength-medium strength-strong');
                if (strength <= 2) bar.addClass('strength-weak');
                else if (strength <= 4) bar.addClass('strength-medium');
                else bar.addClass('strength-strong');
            });
            
            $('#password_confirm').on('input', function() {
                const password = $('#password').val();
                const confirm = $(this).val();
                if (confirm !== '' && password !== confirm)
                    mostrarError('password_confirm', 'Las contraseñas no coinciden');
                else limpiarError('password_confirm');
            });
            
            $('#formRegistro').on('submit', function(e) {
                e.preventDefault();
                if (!correoValido) {
                    mostrarAlerta('Debe verificar que el correo sea válido', 'error');
                    return;
                }
                if ($('#password').val() !== $('#password_confirm').val()) {
                    mostrarAlerta('Las contraseñas no coinciden', 'error');
                    return;
                }
                
                $('#btnSubmit').prop('disabled', true).text('Registrando...');
                
                $.ajax({
                    url: 'procesar_registro.php',
                    method: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.exito) {
                            mostrarAlerta(response.mensaje, 'success');
                            setTimeout(function() {
                                window.location.href = 'generar_qr.php?id=' + response.usuario_id;
                            }, 1500);
                        } else {
                            mostrarAlerta(response.errores.join('<br>'), 'error');
                            $('#btnSubmit').prop('disabled', false).text('Registrarse');
                        }
                    },
                    error: function() {
                        mostrarAlerta('Error en el servidor. Intente nuevamente.', 'error');
                        $('#btnSubmit').prop('disabled', false).text('Registrarse');
                    }
                });
            });
            
            function mostrarError(campo, mensaje) {
                $('#' + campo).addClass('error');
                $('#error-' + campo).text(mensaje).addClass('show');
                $('#success-' + campo).removeClass('show');
            }
            
            function limpiarError(campo) {
                $('#' + campo).removeClass('error');
                $('#error-' + campo).removeClass('show');
            }
            
            function mostrarAlerta(mensaje, tipo) {
                const alertBox = $('#alertBox');
                alertBox.removeClass('alert-error alert-success');
                alertBox.addClass('alert-' + tipo);
                alertBox.html(mensaje);
                alertBox.addClass('show');
                setTimeout(() => alertBox.removeClass('show'), 5000);
            }
        });
    </script>
</body>
</html>
