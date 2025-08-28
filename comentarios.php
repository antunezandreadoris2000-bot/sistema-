<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Conexión a la base de datos "sistema_tickets"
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

// Si se envía el formulario de comentarios, se inserta en la tabla comentarios
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_type']) && $_POST['form_type'] == "comentario") {
    $nombre    = trim($_POST["nombre"]);
    $email     = trim($_POST["email"]);
    $comentario= trim($_POST["comentario"]);
    
    // Inserción en la tabla comentarios
    $sql = "INSERT INTO comentarios (nombre, email, comentario) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $msg = "Error preparando la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("sss", $nombre, $email, $comentario);
        if ($stmt->execute()) {
            $msg = "Comentario enviado correctamente.";
        } else {
            $msg = "Error al enviar el comentario: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Consulta para obtener los comentarios existentes (ordenados del más reciente al más antiguo)
$sqlComments = "SELECT * FROM comentarios ORDER BY fecha DESC";
$resultComments = $conn->query($sqlComments);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comentarios</title>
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
      margin-bottom: 20px;
      border-radius: 5px;
      box-shadow: 0px 0px 10px #ccc;
    }
    .form-container h2 {
      margin-top: 0;
      color: #007bff;
    }
    input[type="text"],
    input[type="email"],
    textarea {
      width: 95%;
      padding: 10px;
      margin: 8px 0;
      border: 1px solid #ddd;
      border-radius: 3px;
    }
    textarea {
      resize: vertical;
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
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    table, th, td {
      border: 1px solid #ddd;
    }
    th, td {
      padding: 10px;
      text-align: center;
    }
    th {
      background-color: #007bff;
      color: white;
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
    <h1>Comentarios</h1>
  </div>
  <div class="nav">
    <a href="index.html">Inicio</a>
    <a href="tickets.php">Tickets</a>
    <a href="tecnico.php">Panel Técnico</a>
    <a href="login.php">Cerrar Sesión</a>
  </div>
  <div class="container">
    <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
    
    <!-- Formulario de registro de comentario -->
    <div class="form-container">
      <h2>Deja tu Comentario</h2>
      <form method="POST" action="comentarios.php">
        <!-- Campo oculto para identificar el formulario -->
        <input type="hidden" name="form_type" value="comentario">
        <label>Nombre:</label><br>
        <input type="text" name="nombre" placeholder="Tu nombre" required><br>
        <label>Email:</label><br>
        <input type="email" name="email" placeholder="Tu email" required><br>
        <label>Comentario:</label><br>
        <textarea name="comentario" placeholder="Escribe aquí tu comentario" rows="4" required></textarea><br>
        <button type="submit" class="btn">Enviar Comentario</button>
      </form>
    </div>
    
    <!-- Listado de comentarios -->
    <div class="form-container">
      <h2>Comentarios Recientes</h2>
      <?php if($resultComments && $resultComments->num_rows > 0): ?>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Comentario</th>
          <th>Fecha</th>
        </tr>
        <?php while($row = $resultComments->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['nombre']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= nl2br(htmlspecialchars($row['comentario'])) ?></td>
          <td><?= $row['fecha'] ?></td>
        </tr>
        <?php endwhile; ?>
      </table>
      <?php else: ?>
      <p>No hay comentarios aún.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
<?php
$conn->close();
?>
