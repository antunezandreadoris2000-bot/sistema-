<?php
// solicitud_acceso.php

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

    // Insertar en la tabla solicitudes_acceso
    $sql = "INSERT INTO solicitudes_acceso (nombre, email, contraseña, estado) VALUES (?, ?, ?, 'pendiente')";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $msg = "Error preparando la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("sss", $nombre, $email, $contraseña);
        if ($stmt->execute()) {
            $msg = "Solicitud de acceso enviada correctamente. Espera aprobación.";
        } else {
            $msg = "Error al enviar la solicitud: " . $stmt->error;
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
    <title>Solicitud de Acceso</title>
   <style>
    /* Establecer la imagen de fondo en el body */
    body { 
        font-family: Arial, sans-serif; 
        background: url('eee.jpg') no-repeat center center fixed; 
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
        color:rgb(253, 254, 255); 
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
        width: 85%; /* Se redujo el ancho de los inputs */
        padding: 8px;
        margin: 8px 0;
        border: 1px solid #ddd; 
        border-radius: 3px;
    }

    .btn { 
        background-color: rgb(23, 76, 133); 
        color: white; 
        padding: 8px 12px; /* Se hizo el botón más compacto */
        border: none; 
        border-radius: 3px; 
        cursor: pointer; 
    }

    .btn:hover { 
        background-color: rgb(23, 76, 133); 
    }

    .btn-regresar {
        background-color: rgb(23, 76, 133); 
        margin-top: 15px; 
        display: inline-block;
        padding: 8px 10px; 
        text-decoration: none;
        color: white;
        border-radius: 3px;
    }

    .message { 
        margin-top: 12px; 
        padding: 8px; 
        background-color: #ffc107; 
        border-radius: 3px; 
    }

    .logo-container { 
        text-align: center; 
        margin-bottom: 8px; 
    }

    /* Reducir tamaño del logo */
    .logo-container img { 
        width: 80px; /* Se redujo el tamaño del logo */
        height: auto;
    }

    /* Agregar una imagen dentro del contenedor */
    .image-container { 
        text-align: center; 
        margin-bottom: 15px;
    }

    .image-container img { 
        width: 120px; /* Se ajustó el tamaño de la imagen */
        border-radius: 5px;
    }
</style>

</head>
<body>
    <div class="container">
        <div class="logo-container">
            <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
        </div>
        <h2>Solicitud de Acceso</h2>
        <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
        <form method="POST" action="acceso.php">
            <input type="text" name="nombre" placeholder="Nombre" required><br>
            <input type="email" name="email" placeholder="Gmail" required><br>
            <input type="password" name="contraseña" placeholder="Contraseña" required><br>
            <button type="submit" class="btn">Enviar Solicitud</button>
        </form>
         <a href="index.html" class="btn btn-regresar">Regresar</a>
    </div>
</body>
</html>
