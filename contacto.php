<?php
// contacto.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Incluir el autoload de Composer para PHPMailer
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger los datos del formulario
    $nombre   = trim($_POST["nombre"]);
    $correo   = trim($_POST["correo"]);
    $asunto   = trim($_POST["asunto"]);
    $mensaje  = trim($_POST["mensaje"]);

    // Crear una instancia de PHPMailer
    $mail = new PHPMailer(true);

    try {
        // Configurar el servidor SMTP (ej. Gmail)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';               // Servidor SMTP de Gmail
        $mail->SMTPAuth   = true;
        $mail->Username   = 'tu_correo@gmail.com';            // Reemplaza con tu correo
        $mail->Password   = 'tu_contraseña_de_aplicacion';      // Reemplaza con tu contraseña de aplicación
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;     // TLS
        $mail->Port       = 587;                              // Puerto TLS

        // Configurar el correo: Remitente y destinatario
        $mail->setFrom($correo, $nombre);                    // Remitente: correo y nombre del usuario
        $mail->addAddress('dorisantunez52@gmail.com');        // Destinatario
        
        // Opciones de contenido
        $mail->isHTML(false);                                // Se envía en texto plano (puedes cambiar a HTML si lo deseas)
        $mail->Subject = "Mensaje de Contacto - " . $asunto;
        
        $email_body  = "Has recibido un nuevo mensaje de contacto:\n\n";
        $email_body .= "Detalles del Remitente:\n";
        $email_body .= "Nombre: " . $nombre . "\n";
        $email_body .= "Correo: " . $correo . "\n";
        $email_body .= "Asunto: " . $asunto . "\n\n";
        $email_body .= "Mensaje:\n" . $mensaje . "\n\n";
        $email_body .= "Este mensaje viene desde el formulario de contacto y refleja el sentir de alguien que confía en nosotros. ¡Cada palabra es valiosa y nos impulsa a ser mejores!\n";
        
        $mail->Body = $email_body;
        
        // Intentar enviar el correo
        $mail->send();
        $msg = "¡Gracias por contactarnos! Tu mensaje ha sido enviado correctamente.";
    } catch (Exception $e) {
        $msg = "Lo sentimos, no se pudo enviar tu mensaje. Error: " . $mail->ErrorInfo;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contacto - Nombre de la Empresa</title>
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
      padding: 20px;
    }
    .header img {
      width: 150px;
      display: block;
      margin: 0 auto;
    }
    .header h1 {
      margin-top: 10px;
      font-size: 36px;
    }
    .nav {
      background-color: #0056b3;
      text-align: center;
      padding: 15px;
    }
    .nav a {
      display: inline-block;
      text-decoration: none;
      color: #fff;
      background: #28a745;
      padding: 12px 20px;
      margin: 0 10px;
      border-radius: 5px;
      font-size: 18px;
      transition: background 0.3s ease;
    }
    .nav a:hover {
      background: #218838;
    }
    .container {
      width: 90%;
      max-width: 600px;
      margin: 30px auto;
      background: #fff;
      padding: 20px;
      border-radius: 5px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .container h2 {
      text-align: center;
      color: #007bff;
    }
    .container p {
      font-size: 18px;
      line-height: 1.5;
      text-align: center;
      margin-bottom: 20px;
    }
    input[type="text"], input[type="email"], textarea {
      width: 100%;
      padding: 12px;
      margin: 8px 0;
      border: 1px solid #ddd;
      border-radius: 3px;
      font-size: 16px;
    }
    button.btn {
      background-color: #28a745;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      font-size: 18px;
      width: 100%;
      margin-top: 10px;
    }
    button.btn:hover {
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
    footer {
      background: #007bff;
      color: white;
      text-align: center;
      padding: 15px 0;
      margin-top: 30px;
    }
  </style>
</head>
<body>
  <div class="header">
    <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
    <h1>Nombre de la Empresa</h1>
  </div>
  <div class="nav">
    <a href="index.html">Inicio</a>
    <a href="registro.php">Registro</a>
    <a href="acceso.php">Acceso</a>
    <a href="login.php">Iniciar Sesión</a>
    <a href="contacto.php">Contacto</a>
  </div>
  <div class="container">
    <h2>Contáctanos</h2>
    <p>
      Tu mensaje es muy importante para nosotros. Compártenos tus inquietudes, comentarios o palabras de aliento y déjanos ayudarte a alcanzar nuevas metas. ¡Cada palabra nos inspira a seguir adelante y a mejorar!
    </p>
    <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
    <form method="POST" action="contacto.php">
      <label>Nombre:</label>
      <input type="text" name="nombre" placeholder="Ingresa tu nombre" required>
      
      <label>Correo Electrónico:</label>
      <input type="email" name="correo" placeholder="Ingresa tu correo" required>
      
      <label>Asunto:</label>
      <input type="text" name="asunto" placeholder="Escribe el asunto" required>
      
      <label>Mensaje:</label>
      <textarea name="mensaje" placeholder="Escribe tu mensaje aquí..." rows="5" required></textarea>
      
      <button type="submit" class="btn">Enviar Mensaje</button>
    </form>
  </div>
  <footer>
    &copy; <?php echo date("Y"); ?> Nombre de la Empresa. Todos los derechos reservados.
  </footer>
</body>
</html>
