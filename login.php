<?php
// login.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Conexión a la base de datos
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "sistema_tickets";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");

$msg = "";

// Procesar el formulario de inicio de sesión
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password_input = $_POST['contraseña'];
    
    // Primero, intenta en la tabla de técnicos
    $sql = "SELECT id, nombre, contraseña FROM tecnicos WHERE email = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password_input, $user['contraseña'])) {
                // Opcionalmente, guarda datos en sesión:
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nombre'] = $user['nombre'];
                $_SESSION['user_tipo'] = 'tecnico';
                header("Location: tecnico.php");
                exit();
            } else {
                $msg = "Contraseña incorrecta para técnico.";
            }
        } else {
            $stmt->close();
            // Si no se encontró en los técnicos, buscar en la tabla de clientes
            $sql = "SELECT id, nombre, contraseña FROM usuarios WHERE email = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                if($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    if (password_verify($password_input, $user['contraseña'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_nombre'] = $user['nombre'];
                        $_SESSION['user_tipo'] = 'cliente';
                        header("Location: tickets.php");
                        exit();
                    } else {
                        $msg = "Contraseña incorrecta para cliente.";
                    }
                } else {
                    $msg = "No se encontró usuario con ese email.";
                }
            } else {
                $msg = "Error preparando la consulta en usuarios: " . $conn->error;
            }
        }
        $stmt->close();
    } else {
        $msg = "Error preparando la consulta en técnicos: " . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión</title>
    <style>
        body {
    font-family: Arial, sans-serif;
    background-color:rgb(23, 105, 126);
    margin: 0;
    padding: 20px;
    /* --- Properties for background image --- */
    background-image: url('fe4456118e2c95e3416848c659e5337e.jpg'); /* Replace 'your-image-url.jpg' with the actual path to your image */
    background-size: cover; /* Ensures the image covers the entire background */
    background-repeat: no-repeat; /* Prevents the image from repeating */
    background-attachment: fixed; /* Keeps the image fixed while scrolling */
    /* -------------------------------------- */
}
        .container { 
            width: 40%; 
            margin: auto; 
            /* Si deseas que el contenedor blanco tenga una imagen de fondo, usa la siguiente línea: */
            background: white url('ddd.jpg') no-repeat center center; 
            background-size: cover; /* Asegura que la imagen cubra el contenedor */
            padding: 20px; 
            border-radius: 5px; 
            box-shadow: 0px 0px 10px #ccc; 
            text-align: center; 
        }
        h2 { 
            color:rgb(240, 243, 247); 
        }
        input[type="email"],
        input[type="password"] {
            width: 90%; 
            padding: 10px; 
            margin: 10px 0; 
            border: 1px solid #ddd; 
            border-radius: 3px;
        }
        .btn { 
            background-color:rgb(15, 88, 117); 
            color: white; 
            padding: 10px 15px; 
            border: none; 
            border-radius: 3px; 
            cursor: pointer; 
        }
        .btn:hover { 
            background-color:rgb(11, 89, 134); 
        }
        .btn-regresar {
            background-color:rgb(15, 88, 117); 
            margin-top: 20px; 
            display: inline-block;

        } 
        .message { 
            margin-top: 15px; 
            padding: 10px; 
            background-color: #ffc107; 
            border-radius: 3px; 
        }
        .logo-container { 
            text-align: center; 
            margin-bottom: 20px; 
        }
        .logo-container img { 
            width: 150px; 
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
        </div>
        <h2>Inicio de Sesión</h2>
        <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
        <form method="POST" action="login.php">
            <input type="email" name="email" placeholder="Gmail" required><br>
            <input type="password" name="contraseña" placeholder="Contraseña" required><br>
            <button type="submit" class="btn">Iniciar Sesión</button>
        </form>
         <a href="index.html" class="btn btn-regresar">Regresar</a>
    </div>
</body>
</html>
