<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cochera_id = $data['cochera_id'] ?? null;

if (!$cochera_id) {
    echo json_encode(['success' => false, 'mensaje' => 'ID de cochera no proporcionado']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Obtener el registro activo
    $stmt = $pdo->prepare("
        SELECT r.id, r.patente, r.tipo_vehiculo, r.hora_entrada, c.tipo_vehiculo as cochera_tipo
        FROM registros r
        JOIN cocheras c ON r.cochera_id = c.id
        WHERE r.cochera_id = ? AND r.hora_salida IS NULL
        ORDER BY r.hora_entrada DESC
        LIMIT 1
    ");
    $stmt->execute([$cochera_id]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registro) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'mensaje' => 'No hay vehículo en esta cochera']);
        exit;
    }
    
    // Calcular tiempo y tarifa
    $horaSalida = date('Y-m-d H:i:s');
    $entrada = new DateTime($registro['hora_entrada']);
    $salida = new DateTime($horaSalida);
    $diferencia = $salida->diff($entrada);
    $tiempoMinutos = ($diferencia->days * 24 * 60) + ($diferencia->h * 60) + $diferencia->i;
    
    // Obtener precio por hora según tipo de vehículo
    $stmt = $pdo->prepare("SELECT precio_por_hora FROM precios WHERE tipo_vehiculo = ?");
    $stmt->execute([$registro['tipo_vehiculo']]);
    $precio = $stmt->fetch(PDO::FETCH_ASSOC);
    $precioHora = $precio['precio_por_hora'] ?? 100;
    
    // Calcular tarifa (redondear hacia arriba las horas)
    $horasCobrar = ceil($tiempoMinutos / 60);
    $tarifaTotal = $horasCobrar * $precioHora;
    
    // Registrar salida
    $stmt = $pdo->prepare("
        UPDATE registros 
        SET hora_salida = ?, 
            tiempo_minutos = ?, 
            tarifa_cobrada = ?,
            usuario_salida_id = ?
        WHERE id = ?
    ");
    $stmt->execute([$horaSalida, $tiempoMinutos, $tarifaTotal, $_SESSION['usuario_id'], $registro['id']]);
    
    // Actualizar estado de cochera
    $stmt = $pdo->prepare("UPDATE cocheras SET estado = 'libre' WHERE id = ?");
    $stmt->execute([$cochera_id]);
    
    $pdo->commit();
    
    // Devolver información del registro para mostrar en el modal de cobro
    echo json_encode([
        'success' => true, 
        'mensaje' => 'Salida registrada correctamente',
        'registro' => [
            'id' => $registro['id'],
            'patente' => $registro['patente'],
            'tipo_vehiculo' => $registro['tipo_vehiculo'],
            'hora_entrada' => $registro['hora_entrada'],
            'hora_salida' => $horaSalida,
            'tiempo_minutos' => $tiempoMinutos,
            'tarifa_cobrada' => $tarifaTotal
        ]
    ]);
    
} catch(PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>