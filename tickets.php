<?php

// Activa la visualización de errores (ideal en desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Conexión a la base de datos
$servername = "localhost";
$username     = "root";
$password     = "";
$dbname       = "sistema_tickets"; // Asegúrate de que el nombre sea correcto

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Variable para mostrar mensajes en pantalla
$msg = "";

// 2. Procesar el formulario de creación de ticket
// Se identifica mediante un campo oculto "form_type" con valor "ticket"
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["form_type"]) && $_POST["form_type"] == "ticket") {

    // Recoger y limpiar datos recibidos
    $nombre         = trim($_POST['nombre']);
    $email          = trim($_POST['email']);
    $tipo_problema  = trim($_POST['tipo_problema']);
    $descripcion    = trim($_POST['descripcion']);
    $prioridad      = $_POST['prioridad'];
    
    // Los campos "diagnostico" y "solucion" se dejarán vacíos para que luego los complete el técnico
    $diagnostico    = "";
    $solucion       = "";
    
    // Los comentarios se incluirán si se despliega el área mediante botón
    $comentarios    = isset($_POST['comentarios']) ? trim($_POST['comentarios']) : "";
    
    // El estado se fija por defecto en "abierito" cuando el cliente crea el ticket
    $estado         = "abierto";

    // Procesar la subida de archivo (opcional)
    $adjunto = "";
    if (isset($_FILES['adjunto']) && $_FILES['adjunto']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = "uploads/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename   = basename($_FILES['adjunto']['name']);
        $uniqueName = time() . "_" . $filename;
        $targetFile = $uploadDir . $uniqueName;
        if (move_uploaded_file($_FILES['adjunto']['tmp_name'], $targetFile)) {
            $adjunto = $targetFile;
        } else {
            $msg .= " Error al subir el archivo.";
        }
    }

    // Insertar el nuevo ticket en la tabla
    $sqlTicket = "INSERT INTO tickets (nombre, email, tipo_problema, descripcion, prioridad, diagnostico, solucion, estado, adjunto, comentarios) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sqlTicket);
    if (!$stmt) {
        $msg .= " Error preparando consulta: " . $conn->error;
    } else {
        $stmt->bind_param("ssssssssss", $nombre, $email, $tipo_problema, $descripcion, $prioridad, $diagnostico, $solucion, $estado, $adjunto, $comentarios);
        if ($stmt->execute()) {
            $msg .= " Ticket enviado correctamente.";
        } else {
            $msg .= " Error al enviar el ticket: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Ticket</title>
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
            padding: 15px;
            text-align: center;
        }
        .header img {
            width: 150px;
            vertical-align: middle;
        }
        .header h1 {
            display: inline-block;
            margin: 0 10px;
            font-size: 28px;
            vertical-align: middle;
        }
        .container {
            width: 90%;
            margin: 20px auto;
            overflow: hidden;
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
        textarea,
        select,
        input[type="file"] {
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
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 3px;
            margin-top: 10px;
        }
        .btn:hover {
            background-color: #218838;
        }
        .small-btn {
            background-color: #007bff;
            margin-top: 10px;
        }
        .small-btn:hover {
            background-color: #0056b3;
        }
        .message {
            background-color: #ffc107;
            color: #212529;
            text-align: center;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 3px;
        }
        /* Área de comentarios inicialmente oculta */
        #comentariosContainer {
            display: none;
            margin-top: 10px;
        }
    </style>
    <script>
        // Función para alternar la visualización del área de comentarios.
        function toggleComentarios() {
            var container = document.getElementById('comentariosContainer');
            if (container.style.display === "none" || container.style.display === "") {
                container.style.display = "block";
            } else {
                container.style.display = "none";
            }
        }
    </script>
</head>
<body>
    <!-- Encabezado con logo y título -->
    <div class="header">
        <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
        <h1>Sistema de Tickets</h1>
    </div>
    <div class="container">
        <!-- Botones de navegación -->
        <a href="index.html" class="btn small-btn" style="text-decoration:none; display:inline-block;">Regresar al Index</a>
        <a href="encuesta.php" class="btn small-btn" style="text-decoration:none; display:inline-block; margin-left: 10px;">Enviar Encuesta</a>
        
        <?php if(!empty($msg)) { echo "<div class='message'>$msg</div>"; } ?>
        
        <!-- Formulario para crear ticket -->
        <div class="form-container">
            <h2>Crear Ticket</h2>
            <form method="POST" action="tickets.php" enctype="multipart/form-data">
                <!-- Campo oculto para identificar el formulario -->
                <input type="hidden" name="form_type" value="ticket">
                
                <label>Nombre del Usuario:</label><br>
                <input type="text" name="nombre" placeholder="Ingrese su nombre" required><br>
                
                <label>Email (Gmail):</label><br>
                <input type="email" name="email" placeholder="Ingrese su Gmail" required><br>
                
                <label>Tipo de Problema:</label><br>
                <select name="tipo_problema" required>
                    <option value="Hardware">Hardware</option>
                    <option value="Software">Software</option>
                    <option value="Red">Red</option>
                    <option value="Otro">Otro</option>
                </select><br>
                
                <label>Descripción del Problema:</label><br>
                <textarea name="descripcion" placeholder="Describa el problema" rows="4" required></textarea><br>
                
                <label>Prioridad:</label><br>
                <select name="prioridad" required>
                    <option value="alta">Alta</option>
                    <option value="media">Media</option>
                    <option value="baja">Baja</option>
                </select><br>
                
                <!-- Los campos "Diagnóstico" y "Solución" se omiten en este formulario -->
                
                <label>Adjuntar Imagen/Archivo (opcional):</label><br>
                <input type="file" name="adjunto"><br>
                
                <!-- Botón para desplegar el área de comentarios -->
                <button type="button" class="btn" onclick="toggleComentarios()">Agregar Comentarios</button>
                
                <!-- Área oculta de comentarios -->
                <div id="comentariosContainer">
                    <label>Comentarios Adicionales:</label><br>
                    <textarea name="comentarios" placeholder="Ingrese comentarios adicionales (opcional)" rows="3"></textarea><br>
                </div>
                
                <br>
                <button type="submit" class="btn">Crear Ticket</button>
            </form>
        </div>
        
        <!-- Sección: Historial de Tickets (filtrado por email) -->
        <div class="form-container">
            <h2>Ver Historial de Tickets</h2>
            <div style="text-align:center;">
                <form method="GET" action="tickets.php">
                    <input type="email" name="search_email" placeholder="Ingrese su Gmail" required>
                    <button type="submit" class="btn">Buscar Historial</button>
                </form>
            </div>
            <?php
            // Si se ingresa un email para buscar historial:
            $historial = array();
            if(isset($_GET['search_email'])) {
                $search_email = trim($_GET['search_email']);
                $sqlHist = "SELECT * FROM tickets WHERE email = ?";
                $stmtHist = $conn->prepare($sqlHist);
                if($stmtHist) {
                    $stmtHist->bind_param("s", $search_email);
                    $stmtHist->execute();
                    $resultHist = $stmtHist->get_result();
                    while($row = $resultHist->fetch_assoc()){
                        $historial[] = $row;
                    }
                    $stmtHist->close();
                }
            }
            ?>
            <?php if(isset($_GET['search_email'])): ?>
                <?php if(count($historial) > 0): ?>
                    <table>
                        <tr>
                            <th>ID Ticket</th>
                            <th>Nombre</th>
                            <th>Tipo de Problema</th>
                            <th>Descripción</th>
                            <th>Prioridad</th>
                            <th>Diagnóstico</th>
                            <th>Solución</th>
                            <th>Estado</th>
                            <th>Adjunto</th>
                            <th>Comentarios</th>
                            <th>Fecha y Hora</th>
                        </tr>
                        <?php foreach($historial as $ticket): ?>
                        <tr>
                            <td><?= $ticket['id'] ?></td>
                            <td><?= htmlspecialchars($ticket['nombre']) ?></td>
                            <td><?= htmlspecialchars($ticket['tipo_problema']) ?></td>
                            <td><?= nl2br(htmlspecialchars($ticket['descripcion'])) ?></td>
                            <td><?= htmlspecialchars($ticket['prioridad']) ?></td>
                            <td><?= nl2br(htmlspecialchars($ticket['diagnostico'])) ?></td>
                            <td><?= nl2br(htmlspecialchars($ticket['solucion'])) ?></td>
                            <td><?= htmlspecialchars($ticket['estado']) ?></td>
                            <td>
                                <?php if(!empty($ticket['adjunto'])): ?>
                                    <a href="<?= $ticket['adjunto'] ?>" target="_blank">Ver Archivo</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= nl2br(htmlspecialchars($ticket['comentarios'])) ?></td>
                            <td><?= $ticket['fecha_creacion'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p style="text-align:center;">No se encontraron tickets para el email ingresado.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
    </div>
</body>
</html>
<?php
$conn->close();
?>
