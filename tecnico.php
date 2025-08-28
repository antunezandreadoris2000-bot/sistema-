<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CONEXIÓN A LA BASE DE DATOS
$servername = "localhost";
$username     = "root";
$password     = "";
$dbname       = "sistema_tickets";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Variable para mensajes
$msg = "";

// PROCESAMIENTO DE ACTUALIZACIÓN DE TICKET
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_ticket"])) {
    $ticket_id    = intval($_POST["ticket_id"]);
    $diagnostico  = trim($_POST["diagnostico"]);
    $solucion     = trim($_POST["solucion"]);
    $nuevo_estado = $_POST["nuevo_estado"];  // Valores: "abierito", "en proceso", "cerrado"
    
    $sql_update = "UPDATE tickets SET diagnostico = ?, solucion = ?, estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    if ($stmt) {
        $stmt->bind_param("sssi", $diagnostico, $solucion, $nuevo_estado, $ticket_id);
        $stmt->execute();
        $stmt->close();
    }
}

// PROCESAMIENTO DE APROBACIÓN DE SOLICITUDES DE ACCESO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["aprobar_solicitud"])) {
    $solicitud_id = intval($_POST["solicitud_id"]);
    
    // Buscar la solicitud pendiente
    $sql_sol = "SELECT nombre, email, contraseña FROM solicitudes_acceso WHERE id = ? AND estado = 'pendiente'";
    $stmt_sol = $conn->prepare($sql_sol);
    $stmt_sol->bind_param("i", $solicitud_id);
    $stmt_sol->execute();
    $result_sol = $stmt_sol->get_result();
    if($result_sol->num_rows > 0) {
        $solicitud = $result_sol->fetch_assoc();
        $nombre_sol = $solicitud["nombre"];
        $email_sol  = $solicitud["email"];
        $contraseña_sol = $solicitud["contraseña"];
        // Insertar en la tabla de usuarios (clientes)
        $sql_insert = "INSERT INTO usuarios (nombre, email, contraseña) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("sss", $nombre_sol, $email_sol, $contraseña_sol);
        if($stmt_insert->execute()){
            // Actualizar el estado de la solicitud a "aprobado"
            $sql_update_sol = "UPDATE solicitudes_acceso SET estado = 'aprobado' WHERE id = ?";
            $stmt_update_sol = $conn->prepare($sql_update_sol);
            $stmt_update_sol->bind_param("i", $solicitud_id);
            $stmt_update_sol->execute();
            $stmt_update_sol->close();
            $msg .= " Solicitud aprobada y usuario registrado.";
        } else {
            $msg .= " Error al registrar el usuario desde la solicitud.";
        }
        $stmt_insert->close();
    } else {
        $msg .= " No se encontró la solicitud o ya ha sido aprobada.";
    }
    $stmt_sol->close();
}

// FILTROS – para la sección de tickets (prioridad o estado)
$filterPrioridad = isset($_GET["filter_prioridad"]) ? $_GET["filter_prioridad"] : "todos";
$filterEstado    = isset($_GET["filter_estado"]) ? $_GET["filter_estado"] : "todos";
$where_clause = "WHERE 1";
if ($filterPrioridad != "todos") {
    $where_clause .= " AND prioridad = '" . $conn->real_escape_string($filterPrioridad) . "'";
}
if ($filterEstado != "todos") {
    $where_clause .= " AND estado = '" . $conn->real_escape_string($filterEstado) . "'";
}

// CONSULTAS

// Lista de tickets (con filtro)
$sql_tickets = "SELECT * FROM tickets " . $where_clause . " ORDER BY fecha_creacion DESC";
$result_tickets = $conn->query($sql_tickets);

// Tickets abiertos (estado "abierito" o "en proceso")
$sql_open = "SELECT * FROM tickets WHERE estado IN ('abierito','en proceso') ORDER BY fecha_creacion DESC";
$result_open = $conn->query($sql_open);

// Tickets cerrados
$sql_closed = "SELECT * FROM tickets WHERE estado = 'cerrado' ORDER BY fecha_creacion DESC";
$result_closed = $conn->query($sql_closed);

// Lista de técnicos registrados
$sql_tecnicos = "SELECT * FROM tecnicos ORDER BY fecha_registro DESC";
$result_tecnicos = $conn->query($sql_tecnicos);

// Lista de clientes registrados
$sql_clientes = "SELECT * FROM usuarios ORDER BY fecha_registro DESC";
$result_clientes = $conn->query($sql_clientes);

// Encuestas respondidas
$sql_encuestas = "SELECT * FROM encuestas ORDER BY fecha_respuesta DESC";
$result_encuestas = $conn->query($sql_encuestas);

// Comentarios de tickets (donde 'comentarios' no es vacío)
$sql_comentarios = "SELECT id, nombre, comentarios FROM tickets WHERE comentarios <> ''";
$result_comentarios = $conn->query($sql_comentarios);

// Historial de respuestas (diagnóstico/solución)
$sql_respuestas = "SELECT id, nombre, diagnostico, solucion FROM tickets WHERE diagnostico <> '' OR solucion <> ''";
$result_respuestas = $conn->query($sql_respuestas);

// Solicitudes de Acceso (pendientes)
$sql_solicitudes = "SELECT * FROM solicitudes_acceso WHERE estado = 'pendiente' ORDER BY fecha_solicitud DESC";
$result_solicitudes = $conn->query($sql_solicitudes);

// Estadísticas: conteo de técnicos y clientes
$sql_count_tecnicos = "SELECT COUNT(*) AS total FROM tecnicos";
$res_count_tecnicos = $conn->query($sql_count_tecnicos);
$count_tecnicos = $res_count_tecnicos->fetch_assoc()["total"];

$sql_count_clientes = "SELECT COUNT(*) AS total FROM usuarios";
$res_count_clientes = $conn->query($sql_count_clientes);
$count_clientes = $res_count_clientes->fetch_assoc()["total"];

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel del Técnico</title>
  <style>
    body { font-family: Arial, sans-serif; margin:0; padding:0; background-color: #f4f4f4; }
    .header { background-color:rgb(17, 73, 95); color: white; text-align: center; padding: 15px; }
    .header img { width: 150px; vertical-align: middle; }
    .header h1 { display: inline-block; margin: 0 10px; vertical-align: middle; }
    .nav { background-color:rgb(38, 63, 88); overflow: auto; }
    .nav a { float: left; color: white; padding: 12px 16px; text-decoration: none; }
    .nav a:hover { background-color:rgb(148, 0, 81); }
    .container { width: 95%; margin: 20px auto; padding: 20px; }
    .section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .section h2 { margin-top: 0; color:rgb(36, 64, 73); }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table, th, td { border: 1px solid #ddd; }
    th, td { padding: 10px; text-align: center; }
    th { background-color:rgb(18, 114, 143); color: white; }
    .btn { background-color: #28a745; color: white; padding: 10px 15px; text-decoration: none; border: none; border-radius: 3px; cursor: pointer; }
    .btn:hover { background-color: #218838; }
    .small-btn { background-color:rgb(43, 134, 161); margin-right: 5px; }
    .small-btn:hover { background-color:rgb(16, 38, 56); }
    .update-form { margin-top: 10px; }
    .filter-form { margin-bottom: 15px; }
    .stats-box { background-color: #ffc107; padding: 10px; margin: 10px; border-radius: 5px; display: inline-block; }
    .tech-image { width: 200px; border: 2px solid #007bff; border-radius: 5px; }
    .logout { float: right; margin-top: -50px; margin-right: 20px; }
  </style>
  <script>
    // Función para alternar la visualización del formulario de actualización de ticket
    function toggleUpdateForm(id) {
      var form = document.getElementById('updateForm_' + id);
      if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
      } else {
        form.style.display = 'none';
      }
    }
  </script>
</head>
<body>
  <!-- Encabezado -->
  <div class="header">
    <img src="WhatsApp Image 2025-05-20 at 8.29.30 AM.jpeg" alt="Logo de la Empresa">
    <h1>Panel del Técnico</h1>
    <!-- Botón para cerrar sesión (cambiar enlace según implementación de sesión) -->
    <a href="logout.php" class="btn small-btn logout">Cerrar Sesión</a>
  </div>
  <!-- Menú de Navegación -->
  <div class="nav">
    <a href="#tickets">Tickets</a>
    <a href="#solicitudes">Solicitudes de Acceso</a>
    <a href="#tecnicos">Técnicos</a>
    <a href="#clientes">Clientes</a>
    <a href="#encuestas">Encuestas</a>
    <a href="#comentarios">Comentarios</a>
    <a href="#open">Abiertos</a>
    <a href="#closed">Cerrados</a>
    <a href="#respuestas">Respuestas</a>
    <a href="#estadisticas">Estadísticas</a>
    <a href="#tech-img">Imagen Técnico</a>
  </div>
  <div class="container">
    <?php if(!empty($msg)) { echo "<div class='section'><p class='message'>$msg</p></div>"; } ?>
    
    <!-- Sección: Tickets con filtros y actualización -->
    <div class="section" id="tickets">
      <h2>Tickets (Filtra Prioridad y Estado)</h2>
      <form method="GET" action="tecnico.php" class="filter-form">
        <label>Prioridad: </label>
        <select name="filter_prioridad">
          <option value="todos">Todos</option>
          <option value="alta" <?php if($filterPrioridad=="alta") echo "selected"; ?>>Alta</option>
          <option value="media" <?php if($filterPrioridad=="media") echo "selected"; ?>>Media</option>
          <option value="baja" <?php if($filterPrioridad=="baja") echo "selected"; ?>>Baja</option>
        </select>
        <label> Estado: </label>
        <select name="filter_estado">
          <option value="todos">Todos</option>
          <option value="abierto" <?php if($filterEstado=="abierto") echo "selected"; ?>>Abierito</option>
          <option value="en proceso" <?php if($filterEstado=="en proceso") echo "selected"; ?>>En Proceso</option>
          <option value="cerrado" <?php if($filterEstado=="cerrado") echo "selected"; ?>>Cerrado</option>
        </select>
        <button type="submit" class="btn small-btn">Filtrar</button>
      </form>
       <a href="index.html" class="btn btn-regresar">Regresar</a>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Tipo</th>
          <th>Descripción</th>
          <th>Prioridad</th>
          <th>Diagnóstico</th>
          <th>Solución</th>
          <th>Estado</th>
          <th>Adjunto</th>
          <th>Comentarios</th>
          <th>Fecha</th>
          <th>Acción</th>
        </tr>
        <?php if($result_tickets && $result_tickets->num_rows > 0): ?>
          <?php while($ticket = $result_tickets->fetch_assoc()): ?>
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
                <?php else: echo "-"; endif; ?>
              </td>
              <td><?= nl2br(htmlspecialchars($ticket['comentarios'])) ?></td>
              <td><?= $ticket['fecha_creacion'] ?></td>
              <td>
                <button class="btn small-btn" onclick="toggleUpdateForm(<?= $ticket['id'] ?>)">Actualizar</button>
              </td>
            </tr>
            <!-- Formulario de actualización para el ticket -->
            <tr id="updateForm_<?= $ticket['id'] ?>" style="display:none;">
              <td colspan="12">
                <form method="POST" action="tecnico.php">
                  <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                  <label>Diagnóstico:</label><br>
                  <textarea name="diagnostico" rows="3" placeholder="Ingrese diagnóstico"><?= htmlspecialchars($ticket['diagnostico']) ?></textarea><br>
                  <label>Solución:</label><br>
                  <textarea name="solucion" rows="3" placeholder="Ingrese solución"><?= htmlspecialchars($ticket['solucion']) ?></textarea><br>
                  <label>Cambiar Estado:</label>
                  <select name="nuevo_estado">
                    <option value="abierito" <?php if($ticket['estado']=="abierito") echo "selected"; ?>>Abierito</option>
                    <option value="en proceso" <?php if($ticket['estado']=="en proceso") echo "selected"; ?>>En Proceso</option>
                    <option value="cerrado" <?php if($ticket['estado']=="cerrado") echo "selected"; ?>>Cerrado</option>
                  </select><br>
                  <button type="submit" name="update_ticket" class="btn small-btn">Actualizar Ticket</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="12">No se encontraron tickets.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Solicitudes de Acceso (Pendientes) -->
    <div class="section" id="solicitudes">
      <h2>Solicitudes de Acceso (Pendientes)</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Fecha Solicitud</th>
          <th>Acción</th>
        </tr>
        <?php if($result_solicitudes && $result_solicitudes->num_rows > 0): ?>
          <?php while($sol = $result_solicitudes->fetch_assoc()): ?>
            <tr>
              <td><?= $sol['id'] ?></td>
              <td><?= htmlspecialchars($sol['nombre']) ?></td>
              <td><?= htmlspecialchars($sol['email']) ?></td>
              <td><?= $sol['fecha_solicitud'] ?></td>
              <td>
                <form method="POST" action="tecnico.php">
                  <input type="hidden" name="solicitud_id" value="<?= $sol['id'] ?>">
                  <button type="submit" class="btn small-btn" name="aprobar_solicitud">Aprobar Solicitud</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">No existen solicitudes pendientes de acceso.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Técnicos Registrados -->
    <div class="section" id="tecnicos">
      <h2>Técnicos Registrados</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Fecha Registro</th>
        </tr>
        <?php if($result_tecnicos && $result_tecnicos->num_rows > 0): ?>
          <?php while($tech = $result_tecnicos->fetch_assoc()): ?>
            <tr>
              <td><?= $tech['id'] ?></td>
              <td><?= htmlspecialchars($tech['nombre']) ?></td>
              <td><?= htmlspecialchars($tech['email']) ?></td>
              <td><?= $tech['fecha_registro'] ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No se encontraron técnicos registrados.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Clientes Registrados -->
    <div class="section" id="clientes">
      <h2>Clientes Registrados</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Fecha Registro</th>
        </tr>
        <?php if($result_clientes && $result_clientes->num_rows > 0): ?>
          <?php while($client = $result_clientes->fetch_assoc()): ?>
            <tr>
              <td><?= $client['id'] ?></td>
              <td><?= htmlspecialchars($client['nombre']) ?></td>
              <td><?= htmlspecialchars($client['email']) ?></td>
              <td><?= $client['fecha_registro'] ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No se encontraron clientes registrados.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Encuestas Respondidas -->
    <div class="section" id="encuestas">
      <h2>Encuestas Respondidas</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Usuario</th>
          <th>Pregunta</th>
          <th>Respuesta</th>
          <th>Fecha</th>
        </tr>
        <?php if($result_encuestas && $result_encuestas->num_rows > 0): ?>
          <?php while($encuesta = $result_encuestas->fetch_assoc()): ?>
            <tr>
              <td><?= $encuesta['id'] ?></td>
              <td><?= htmlspecialchars($encuesta['usuario_id']) ?></td>
              <td><?= nl2br(htmlspecialchars($encuesta['pregunta'])) ?></td>
              <td><?= nl2br(htmlspecialchars($encuesta['respuesta'])) ?></td>
              <td><?= $encuesta['fecha_respuesta'] ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">No se encontraron encuestas respondidas.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Comentarios de Usuarios -->
    <div class="section" id="comentarios">
      <h2>Comentarios de Usuarios</h2>
      <table>
        <tr>
          <th>ID Ticket</th>
          <th>Nombre</th>
          <th>Comentarios</th>
        </tr>
        <?php if($result_comentarios && $result_comentarios->num_rows > 0): ?>
          <?php while($coment = $result_comentarios->fetch_assoc()): ?>
            <tr>
              <td><?= $coment['id'] ?></td>
              <td><?= htmlspecialchars($coment['nombre']) ?></td>
              <td><?= nl2br(htmlspecialchars($coment['comentarios'])) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="3">No hay comentarios de usuarios.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Historial de Tickets Abiertos -->
    <div class="section" id="open">
      <h2>Historial de Tickets Abiertos</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Estado</th>
          <th>Fecha</th>
        </tr>
        <?php if($result_open && $result_open->num_rows > 0): ?>
          <?php while($openTicket = $result_open->fetch_assoc()): ?>
            <tr>
              <td><?= $openTicket['id'] ?></td>
              <td><?= htmlspecialchars($openTicket['nombre']) ?></td>
              <td><?= htmlspecialchars($openTicket['estado']) ?></td>
              <td><?= $openTicket['fecha_creacion'] ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No se encontraron tickets abiertos.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Historial de Tickets Cerrados -->
    <div class="section" id="closed">
      <h2>Historial de Tickets Cerrados</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Estado</th>
          <th>Fecha</th>
        </tr>
        <?php if($result_closed && $result_closed->num_rows > 0): ?>
          <?php while($closedTicket = $result_closed->fetch_assoc()): ?>
            <tr>
              <td><?= $closedTicket['id'] ?></td>
              <td><?= htmlspecialchars($closedTicket['nombre']) ?></td>
              <td><?= htmlspecialchars($closedTicket['estado']) ?></td>
              <td><?= $closedTicket['fecha_creacion'] ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No se encontraron tickets cerrados.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Historial de Respuestas Técnicas -->
    <div class="section" id="respuestas">
      <h2>Historial de Respuestas Técnicas</h2>
      <table>
        <tr>
          <th>ID Ticket</th>
          <th>Nombre</th>
          <th>Diagnóstico</th>
          <th>Solución</th>
        </tr>
        <?php if($result_respuestas && $result_respuestas->num_rows > 0): ?>
          <?php while($resp = $result_respuestas->fetch_assoc()): ?>
            <tr>
              <td><?= $resp['id'] ?></td>
              <td><?= htmlspecialchars($resp['nombre']) ?></td>
              <td><?= nl2br(htmlspecialchars($resp['diagnostico'])) ?></td>
              <td><?= nl2br(htmlspecialchars($resp['solucion'])) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No se han registrado respuestas técnicas.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Solicitudes de Acceso (Pendientes) -->
    <div class="section" id="solicitudes">
      <h2>Solicitudes de Acceso (Pendientes)</h2>
      <table>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Fecha Solicitud</th>
          <th>Acción</th>
        </tr>
        <?php if($result_solicitudes && $result_solicitudes->num_rows > 0): ?>
          <?php while($sol = $result_solicitudes->fetch_assoc()): ?>
            <tr>
              <td><?= $sol['id'] ?></td>
              <td><?= htmlspecialchars($sol['nombre']) ?></td>
              <td><?= htmlspecialchars($sol['email']) ?></td>
              <td><?= $sol['fecha_solicitud'] ?></td>
              <td>
                <form method="POST" action="tecnico.php">
                  <input type="hidden" name="solicitud_id" value="<?= $sol['id'] ?>">
                  <button type="submit" class="btn small-btn" name="aprobar_solicitud">Aprobar Solicitud</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">No existen solicitudes pendientes de acceso.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    
    <!-- Sección: Estadísticas -->
    <div class="section" id="estadisticas">
      <h2>Estadísticas</h2>
      <div class="stats-box">
        <strong>Técnicos Registrados:</strong> <?= $count_tecnicos ?>
      </div>
      <div class="stats-box">
        <strong>Clientes Registrados:</strong> <?= $count_clientes ?>
      </div>
    </div>
    
    <!-- Sección: Imagen de Técnico -->
    <div class="section" id="tech-img" style="text-align:center;">
      <h2>Imagen de un Técnico</h2>
      <img src="qqq.jpg" alt="Imagen de Técnico" class="tech-image">
    </div>
  </div>
</body>
</html>
<?php
$conn->close();
?>
