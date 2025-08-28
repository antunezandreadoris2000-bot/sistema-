<?php
// registro_tecnico.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_tickets";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password_input = $_POST['contraseña'];
    $contraseña = password_hash($password_input, PASSWORD_DEFAULT);

    // Insertar en la tabla tecnicos
    $sql = "INSERT INTO tecnicos (nombre, email, contraseña) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $msg = "Error preparando la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("sss", $nombre, $email, $contraseña);
        if ($stmt->execute()) {
            $msg = "Registro técnico exitoso.";
        } else {
            $msg = "Error al registrar técnico: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Técnico</title>
    <style>
        body { 
    font-family: Arial, sans-serif; 
    background: url('fdcf80fe3a49d0893a52cf2193f01d00.jpg') no-repeat center center fixed; 
    background-size: cover; 
    margin: 0; 
    padding: 20px; 
}

        .container { 
            width: 40%; 
            margin: auto; 
            /* Si deseas que el contenedor blanco tenga una imagen de fondo, usa la siguiente línea: */
            background: white url('fff.jpg') no-repeat center center; 
            background-size: cover; /* Asegura que la imagen cubra el contenedor */
            padding: 20px; 
            border-radius: 5px; 
            box-shadow: 0px 0px 10px #ccc; 
            text-align: center; 
        }
        h2 { 
            color:rgb(247, 249, 252); 
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 90%; 
            padding: 10px; 
            margin: 10px 0; 
            border: 1px solid #ddd; 
            border-radius: 3px;
        }
        .btn { 
            background-color:rgb(17, 71, 121); 
            color: white; 
            padding: 10px 15px; 
            border: none; 
            border-radius: 3px; 
            cursor: pointer; 
            text-decoration: none;
        }
        .btn:hover { 
            background-color:rgb(27, 81, 117); 
        }
        /* Estilo para el botón de regresar */
        .btn-regresar {
            background-color:rgb(23, 76, 133); 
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
            <!-- Coloca aquí tu imagen de logo o ajusta la ruta -->
            <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
        </div>
        <h2>Registro Técnico</h2>
        <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
        <form method="POST" action="registro.php">
            <input type="text" name="nombre" placeholder="Nombre" required><br>
            <input type="email" name="email" placeholder="Gmail" required><br>
            <input type="password" name="contraseña" placeholder="Contraseña" required><br>
            <button type="submit" class="btn">Registrar Técnico</button>
        </form>
        <!-- Botón para regresar al index -->
        <a href="index.html" class="btn btn-regresar">Regresar</a>
    </div>
</body>
</html>
