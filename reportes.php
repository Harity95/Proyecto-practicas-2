<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['usuario_id'])) {
    die('No autorizado');
}

$tipo = $_GET['tipo'] ?? 'diario';
$desde = null;
$hasta = null;

switch ($tipo) {
    case 'diario':
        $desde = date('Y-m-d');
        $hasta = date('Y-m-d');
        break;
    case 'mensual':
        $desde = date('Y-m-01');
        $hasta = date('Y-m-t');
        break;
    case 'personalizado':
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        break;
}

try {
    // Obtener registros del período
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            c.numero as cochera_numero,
            u1.nombre as usuario_entrada,
            u2.nombre as usuario_salida
        FROM registros r
        LEFT JOIN cocheras c ON r.cochera_id = c.id
        LEFT JOIN usuarios u1 ON r.usuario_entrada_id = u1.id
        LEFT JOIN usuarios u2 ON r.usuario_salida_id = u2.id
        WHERE DATE(r.hora_entrada) BETWEEN ? AND ?
        ORDER BY r.hora_entrada DESC
    ");
    $stmt->execute([$desde, $hasta]);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $totalRecaudado = 0;
    $totalPendiente = 0;
    $cantidadVehiculos = count($registros);
    $porTipo = ['moto' => 0, 'auto' => 0, 'camioneta' => 0];
    
    foreach ($registros as $r) {
        $porTipo[$r['tipo_vehiculo']]++;
        if ($r['pagado']) {
            $totalRecaudado += floatval($r['tarifa_cobrada'] ?? 0);
        } else if ($r['hora_salida']) {
            $totalPendiente += floatval($r['tarifa_cobrada'] ?? 0);
        }
    }
    
    // Generar HTML del reporte
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Reporte - Estacionamiento Don Pepe SA</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            h1 { color: #667eea; }
            .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0; }
            .totales { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin: 20px 0; }
            .total-item { background: white; padding: 15px; border-radius: 8px; border: 2px solid #ddd; text-align: center; }
            .total-item strong { font-size: 1.5em; color: #667eea; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
            th { background: #667eea; color: white; }
            tr:hover { background: #f8f9fa; }
            .pagado { color: #28a745; font-weight: bold; }
            .pendiente { color: #ffc107; font-weight: bold; }
            @media print {
                button { display: none; }
            }
        </style>
    </head>
    <body>
        <h1>🅿️ Estacionamiento Don Pepe SA</h1>
        <h2>Reporte <?php echo ucfirst($tipo); ?></h2>
        
        <div class="info-box">
            <p><strong>Período:</strong> <?php echo date('d/m/Y', strtotime($desde)); ?> 
               al <?php echo date('d/m/Y', strtotime($hasta)); ?></p>
            <p><strong>Generado:</strong> <?php echo date('d/m/Y H:i'); ?></p>
            <p><strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></p>
        </div>
        
        <div class="totales">
            <div class="total-item">
                <p>Total Recaudado</p>
                <strong>$<?php echo number_format($totalRecaudado, 2); ?></strong>
            </div>
            <div class="total-item">
                <p>Pendiente de Cobro</p>
                <strong>$<?php echo number_format($totalPendiente, 2); ?></strong>
            </div>
            <div class="total-item">
                <p>Total Vehículos</p>
                <strong><?php echo $cantidadVehiculos; ?></strong>
            </div>
        </div>
        
        <div class="info-box">
            <h3>Por tipo de vehículo:</h3>
            <p>🏍️ Motos: <?php echo $porTipo['moto']; ?></p>
            <p>🚗 Autos: <?php echo $porTipo['auto']; ?></p>
            <p>🚙 Camionetas: <?php echo $porTipo['camioneta']; ?></p>
        </div>
        
        <h3>Detalle de Registros:</h3>
        <table>
            <thead>
                <tr>
                    <th>Cochera</th>
                    <th>Patente</th>
                    <th>Tipo</th>
                    <th>Entrada</th>
                    <th>Salida</th>
                    <th>Tiempo</th>
                    <th>Tarifa</th>
                    <th>Estado</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?php echo $r['cochera_numero']; ?></td>
                    <td><?php echo htmlspecialchars($r['patente']); ?></td>
                    <td><?php echo ucfirst($r['tipo_vehiculo']); ?></td>
                    <td><?php echo date('d/m H:i', strtotime($r['hora_entrada'])); ?></td>
                    <td><?php echo $r['hora_salida'] ? date('d/m H:i', strtotime($r['hora_salida'])) : '-'; ?></td>
                    <td>
                        <?php 
                        if ($r['tiempo_minutos']) {
                            echo floor($r['tiempo_minutos']/60) . 'h ' . ($r['tiempo_minutos']%60) . 'm';
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>
                    <td><?php echo $r['tarifa_cobrada'] ? '$'.number_format($r['tarifa_cobrada'], 2) : '-'; ?></td>
                    <td class="<?php echo $r['pagado'] ? 'pagado' : 'pendiente'; ?>">
                        <?php echo $r['pagado'] ? '✓ Pagado' : ($r['hora_salida'] ? '⚠ Pendiente' : 'En cochera'); ?>
                    </td>
                    <td><?php echo htmlspecialchars($r['usuario_entrada']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div style="margin-top: 30px;">
            <button onclick="window.print()" style="background: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                🖨️ Imprimir Reporte
            </button>
        </div>
    </body>
    </html>
    <?php
    
} catch(PDOException $e) {
    die('Error al generar reporte: ' . $e->getMessage());
}
?>