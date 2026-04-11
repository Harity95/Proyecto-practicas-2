<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}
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
 
        <div class="header-info">
         <div class="user-info">
            <span>👁️ Vista Pública</span>
         </div>
         <div class="clock-prices">
            <div class="reloj" id="reloj"></div>
            <div class="precios-container" id="precios-container">
                <!-- Se cargan dinámicamente -->
            </div>
         </div>
        </div>
        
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

        <div id="mainspace">
            <!-- FILA 1 -->
            <div class="fila1">
                <div class="bano-cabina">
                <div class="bano-section">Baño</div>
                <div class="entrada-section">Puesto de Entrada</div>
            </div>
                <div class="pasillo-small"></div>
                <div class="camionetas-section" id="camionetas-container">
                    <!-- Se cargan dinámicamente -->
                </div>
            </div>

            <!-- FILA 2 -->
            <div class="fila2">
                <div class="ingreso-egreso">Entrada y Salida</div>
                <div class="spacer"></div>
                <div class="pasillo"></div>
            </div>

            <!-- FILA 3 -->
            <div class="fila3">
                <div class="motos-section" id="motos-container">
                    <!-- Se cargan dinámicamente -->
                </div>
                <div class="pasillo"></div>
                <div class="motos-section" id="motos-container-2">
                    <!-- Motos 5-8 -->
                </div>
                <div class="autos-section" id="autos-container">
                    <!-- Se cargan dinámicamente -->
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