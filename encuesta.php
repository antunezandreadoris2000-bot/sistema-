<?php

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
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger datos del formulario
    $email = trim($_POST["email"]);
    $respuesta = trim($_POST["respuesta"]);  // valor del radio seleccionado
    $comentario = trim($_POST["comentario"]);  // comentario adicional, opcional

    // Buscar el usuario registrado a partir del email
    $sql = "SELECT id FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $usuario_id = $user["id"];
            // Si se ingresó un comentario adicional, lo concatenamos a la respuesta
            if (!empty($comentario)) {
                $respuesta_final = $respuesta . " [Comentario adicional: " . $comentario . "]";
            } else {
                $respuesta_final = $respuesta;
            }
            // Usamos una pregunta fija para la encuesta
            $pregunta = "¿Qué tan satisfecho está con nuestro servicio?";
            
            // Insertar la respuesta en la tabla encuestas
            $sqlIns = "INSERT INTO encuestas (usuario_id, pregunta, respuesta) VALUES (?, ?, ?)";
            $stmtIns = $conn->prepare($sqlIns);
            if ($stmtIns) {
                $stmtIns->bind_param("iss", $usuario_id, $pregunta, $respuesta_final);
                if ($stmtIns->execute()) {
                    $msg = "Encuesta enviada correctamente. ¡Gracias por tu opinión!";
                } else {
                    $msg = "Error al enviar la encuesta: " . $stmtIns->error;
                }
                $stmtIns->close();
            } else {
                $msg = "Error preparando inserción: " . $conn->error;
            }
        } else {
            $msg = "El email ingresado no corresponde a ningún usuario registrado.";
        }
        $stmt->close();
    } else {
        $msg = "Error preparando la consulta: " . $conn->error;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encuesta</title>
  <style>
    /* Estilos generales */
    body {
      font-family: Arial, sans-serif;
      background-color: #f4f4f4;
      margin: 0;
      padding: 0;
    }
    .header {
      background-color: #007bff;
      color: white;
      text-align: center;
      padding: 15px;
    }
    .header img {
      width: 150px;
      vertical-align: middle;
    }
    .header h1 {
      display: inline-block;
      margin: 0 10px;
      vertical-align: middle;
    }
    .nav {
      background-color: #0056b3;
      overflow: auto;
      text-align: center;
      padding: 10px;
    }
    .nav a {
      color: white;
      text-decoration: none;
      margin: 0 10px;
    }
    .nav a:hover {
      text-decoration: underline;
    }
    .container {
      width: 90%;
      margin: 20px auto;
      padding: 20px;
    }
    .form-container {
      background-color: white;
      padding: 20px;
      border-radius: 5px;
      box-shadow: 0px 0px 10px #ccc;
      text-align: center;
    }
    .form-container h2 {
      color: #007bff;
      margin-top: 0;
    }
    input[type="email"],
    textarea {
      width: 95%;
      padding: 10px;
      margin: 10px 0;
      border: 1px solid #ddd;
      border-radius: 3px;
    }
    .radio-container {
      text-align: left;
      display: inline-block;
      margin: 10px 0;
    }
    .radio-container input {
      margin-right: 5px;
    }
    .btn {
      background-color: #28a745;
      color: white;
      padding: 10px 15px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      margin-top: 10px;
    }
    .btn:hover {
      background-color: #218838;
    }
    .message {
      background-color: #ffc107;
      color: #212529;
      text-align: center;
      padding: 10px;
      margin-bottom: 15px;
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
  <div class="header">
    <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
    <h1>Encuesta</h1>
  </div>
  <div class="nav">
    <a href="index.html">Inicio</a>
    <a href="tickets.php">Tickets</a>
    <a href="tecnico.php">Panel Técnico</a>
    <a href="login.php">Cerrar Sesión</a>
  </div>
  <div class="container">
    <?php if (!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
    <div class="form-container">
      <h2>Encuesta de Satisfacción</h2>
      <form method="POST" action="encuesta.php">
        <label>Tu Email (Registro):</label><br>
        <input type="email" name="email" placeholder="Ingresa tu email" required><br>
        
        <label>¿Qué tan satisfecho estás con nuestro servicio?</label><br>
        <div class="radio-container">
          <input type="radio" id="muy-satisfecho" name="respuesta" value="Muy satisfecho" required>
          <label for="muy-satisfecho">Muy satisfecho</label><br>
          <input type="radio" id="satisfecho" name="respuesta" value="Satisfecho" required>
          <label for="satisfecho">Satisfecho</label><br>
          <input type="radio" id="neutral" name="respuesta" value="Neutral" required>
          <label for="neutral">Neutral</label><br>
          <input type="radio" id="insatisfecho" name="respuesta" value="Insatisfecho" required>
          <label for="insatisfecho">Insatisfecho</label><br>
          <input type="radio" id="muy-insatisfecho" name="respuesta" value="Muy insatisfecho" required>
          <label for="muy-insatisfecho">Muy insatisfecho</label><br>
        </div>
        
        <label>Comentarios Adicionales (Opcional):</label><br>
        <textarea name="comentario" placeholder="Escribe tus comentarios aquí..." rows="4"></textarea><br>
        
        <button type="submit" class="btn">Enviar Encuesta</button>
      </form>
    </div>
  </div>
</body>
</html>
