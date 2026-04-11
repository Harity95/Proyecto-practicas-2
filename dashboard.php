<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

// Obtener información del usuario
$stmt = $pdo->prepare("SELECT nombre, rol FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estacionamiento Don Pepe SA</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="container">
        <!-- Header con hora y precios -->
        <div class="header-info">
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($usuario['nombre']); ?></span>
                <a href="api/logout.php" class="btn-logout">Salir</a>
            </div>
            <div class="clock-prices">
                <div class="reloj" id="reloj"></div>
                <div class="precios-container" id="precios-container">
                    <!-- Se cargan dinámicamente -->
                </div>
                <?php if ($usuario['rol'] == 'admin'): ?>
                <button class="btn-small" onclick="abrirModalPrecios()">⚙️ Configurar Precios</button>
                <?php endif; ?>
            </div>
        </div>

        <h1>Estacionamiento Don Pepe SA</h1>
        <p class="subtitle">Distribución espacial de cochera</p>
        
        <!-- Leyenda -->
        <div class="leyenda">
            <div class="leyenda-item">
                <div class="leyenda-color libre"></div>
                <span>Libre</span>
            </div>
            <div class="leyenda-item">
                <div class="leyenda-color ocupada"></div>
                <span>Ocupada</span>
            </div>
        </div>

        <!-- Botones de acción -->
        <div class="acciones-rapidas">
            <button class="btn-accion" onclick="mostrarHistorial()">📋 Ver Historial</button>
            <?php if ($usuario['rol'] == 'admin'): ?>
            <button class="btn-accion" onclick="generarReporte()">📊 Generar Reporte</button>
            <?php endif; ?>
        </div>

        <div id="mainspace">
            <!-- FILA 1 - Camionetas -->
            <div class="fila1">
                <div class="bano-cabina">Baño/Cabina</div>
                <div class="pasillo-small"></div>
                <div class="camionetas-section" id="camionetas-container">
                    <!-- Se cargan dinámicamente -->
                </div>
            </div>

            <!-- FILA 2 - Pasillo -->
            <div class="fila2">
                <div class="ingreso-egreso">Ingreso/Egreso</div>
                <div class="spacer"></div>
                <div class="pasillo"></div>
            </div>

            <!-- FILA 3 - Motos y Autos -->
            <div class="fila3">
                <div class="motos-section" id="motos-container">
                    <!-- Motos 1-4 -->
                </div>
                <div class="pasillo"></div>
                <div class="motos-section" id="motos-container-2">
                    <!-- Motos 5-8 (se dividirán en el JS) -->
                </div>
                <div class="autos-section" id="autos-container">
                    <!-- Autos 9-14 -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal()">&times;</span>
            <h2 id="modal-title"></h2>
            <div id="modal-body"></div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>