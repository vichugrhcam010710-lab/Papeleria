<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrarse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #7209b7;
            --accent-color: #4cc9f0;
            --error-color: #e63946;
            --success-color: #2a9d8f;
            --text-color: #2b2d42;
            --light-text: #edf2f4;
            --background: #f8f9fa;
            --card-bg: #ffffff;
            --input-bg: #f1f3f5;
            --shadow: 0 10px 30px rgba(67, 97, 238, 0.1);
            --gradient: linear-gradient(135deg, #4361ee, #7209b7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--background);
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(67, 97, 238, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 90% 5%, rgba(114, 9, 183, 0.1) 0%, transparent 30%),
                radial-gradient(circle at 60% 80%, rgba(76, 201, 240, 0.1) 0%, transparent 20%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
            animation: fadeInUp 1s ease;
        }

        .form-header {
            background: var(--gradient);
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .form-header::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            right: -50px;
        }

        .form-header::after {
            content: '';
            position: absolute;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            bottom: -70px;
            left: -50px;
        }

        .form-header h1 {
            color: var(--light-text);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 2;
        }

        .form-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 16px;
            position: relative;
            z-index: 2;
        }

        .form-content {
            padding: 30px;
        }

        .error-message {
            background-color: rgba(230, 57, 70, 0.1);
            color: var(--error-color);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            animation: shake 0.5s ease;
        }

        .error-message::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-right: 10px;
            font-size: 16px;
        }

        .success-message {
    background-color: rgba(42, 157, 143, 0.1);
    color: var(--success-color);
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    display: flex;
    align-items: center;
    animation: fadeIn 0.5s ease;
}

.success-message::before {
    content: '\f058';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-right: 10px;
    font-size: 16px;
}

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 8px;
            transition: all 0.3s;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input, 
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            font-size: 14px;
            border: 2px solid transparent;
            border-radius: 10px;
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: var(--card-bg);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: none;
        }

        .form-group .icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0a0a0;
            transition: all 0.3s ease;
        }

        .form-group input:focus + .icon {
            color: var(--primary-color);
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        button[type="submit"]::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.6s ease;
        }

        button[type="submit"]:hover::before {
            left: 100%;
        }

        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
        }

        .alternate-action {
            text-align: center;
            margin-top: 25px;
            color: var(--text-color);
            font-size: 14px;
        }

        .alternate-action a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            position: relative;
            transition: all 0.3s ease;
        }

        .alternate-action a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary-color);
            transition: width 0.3s ease;
        }

        .alternate-action a:hover {
            color: var(--secondary-color);
        }

        .alternate-action a:hover::after {
            width: 100%;
        }

        /* Animación del input al hacer focus */
        .input-focused {
            transform: translateY(-5px);
        }

        /* Decorativos */
        .decoration {
            position: absolute;
            border-radius: 50%;
            opacity: 0.8;
            filter: blur(40px);
            z-index: -1;
        }

        .decoration-1 {
            width: 150px;
            height: 150px;
            background-color: rgba(67, 97, 238, 0.2);
            top: -30px;
            right: -50px;
        }

        .decoration-2 {
            width: 100px;
            height: 100px;
            background-color: rgba(114, 9, 183, 0.15);
            bottom: 50px;
            left: -50px;
        }

        /* Animaciones */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        /* Animación de campo completado */
        .field-completed {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--success-color);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        input:valid ~ .field-completed {
            opacity: 1;
        }

        /* Media Queries */
        @media (max-width: 500px) {
            .container {
                border-radius: 15px;
            }
            
            .form-header {
                padding: 20px;
            }
            
            .form-content {
                padding: 20px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container animate__animated animate__fadeIn">
        <div class="decoration decoration-1"></div>
        <div class="decoration decoration-2"></div>
        
        <div class="form-header">
            <h1 class="animate__animated animate__fadeInDown">Crear cuenta</h1>
            <p class="animate__animated animate__fadeIn animate__delay-1s">Ingresa tus datos para registrarte</p>
        </div>
        
        <div class="form-content">
        <?php if (isset($_GET['mensaje'])) { 
    $esExito = (strpos($_GET['mensaje'], 'éxito') !== false || strpos($_GET['mensaje'], 'exito') !== false);
    $claseCSS = $esExito ? 'success-message' : 'error-message';
?>
    <div class="<?php echo $claseCSS; ?> animate__animated animate__fadeIn">
        <?php echo htmlspecialchars($_GET['mensaje']); ?>
    </div>
<?php } ?>
            
            <form action="accesoRegistro.php" method="POST">
                <div class="form-group animate__animated animate__fadeInUp animate__delay-1s">
                    <label for="nombre">Nombre</label>
                    <div class="input-wrapper">
                        <input type="text" name="nombre" id="nombre" required>
                        <i class="fas fa-user icon"></i>
                        <i class="fas fa-check field-completed"></i>
                    </div>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-2s">
                    <label for="apellido">Apellido</label>
                    <div class="input-wrapper">
                        <input type="text" name="apellido" id="apellido" required>
                        <i class="fas fa-user-tag icon"></i>
                        <i class="fas fa-check field-completed"></i>
                    </div>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-3s">
                    <label for="correo">Correo electrónico</label>
                    <div class="input-wrapper">
                        <input type="email" name="correo" id="correo" required>
                        <i class="fas fa-envelope icon"></i>
                        <i class="fas fa-check field-completed"></i>
                    </div>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-4s">
                    <label for="contrasena">Contraseña</label>
                    <div class="input-wrapper">
                        <input type="password" name="contrasena" id="contrasena" required>
                        
                    </div>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-5s">
                    <label for="telefono">Teléfono</label>
                    <div class="input-wrapper">
                        <input type="text" name="telefono" id="telefono">
                        <i class="fas fa-phone icon"></i>
                    </div>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-6s">
                    <label for="direccion">Dirección</label>
                    <textarea name="direccion" id="direccion"></textarea>
                </div>
                
                <div class="form-group animate__animated animate__fadeInUp animate__delay-7s">
                    <label for="clave_acceso">Clave de acceso</label>
                    <div class="input-wrapper">
                        <input type="password" name="clave_acceso" id="clave_acceso" required>
                    </div>
                </div>
                
                <button type="submit" class="animate__animated animate__fadeInUp animate__delay-8s">
                    Registrarse <i class="fas fa-arrow-right"></i>
                </button>
            </form>
            
            <div class="alternate-action animate__animated animate__fadeIn animate__delay-9s">
                <p>¿Ya tienes una cuenta? <a href="login.php">Iniciar Sesión</a></p>
            </div>
        </div>
    </div>

    <script>
        // Animación de enfoque en los campos
        const inputs = document.querySelectorAll('input, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.closest('.form-group').classList.add('input-focused');
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.closest('.form-group').classList.remove('input-focused');
            });
        });

        // Verificación para campos completados
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.trim() !== '') {
                    this.classList.add('has-content');
                } else {
                    this.classList.remove('has-content');
                }
            });
        });
    </script>
</body>
</html>


