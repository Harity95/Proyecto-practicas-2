<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$fecha = $_GET['fecha'] ?? date('Y-m-d');

// Validar formato de fecha
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    echo json_encode(['success' => false, 'mensaje' => 'Formato de fecha inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            r.id,
            r.patente,
            r.tipo_vehiculo,
            r.hora_entrada,
            r.hora_salida,
            r.tiempo_minutos,
            r.tarifa_cobrada,
            r.pagado,
            c.numero as cochera_numero,
            u1.nombre as usuario_entrada,
            u2.nombre as usuario_salida
        FROM registros r
        LEFT JOIN cocheras c ON r.cochera_id = c.id
        LEFT JOIN usuarios u1 ON r.usuario_entrada_id = u1.id
        LEFT JOIN usuarios u2 ON r.usuario_salida_id = u2.id
        WHERE DATE(r.hora_entrada) = ?
        ORDER BY r.hora_entrada DESC
    ");
    $stmt->execute([$fecha]);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular estadísticas del día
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
    
    echo json_encode([
        'success' => true,
        'registros' => $registros,
        'estadisticas' => [
            'fecha' => $fecha,
            'total_recaudado' => $totalRecaudado,
            'total_pendiente' => $totalPendiente,
            'cantidad_vehiculos' => $cantidadVehiculos,
            'por_tipo' => $porTipo
        ]
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>