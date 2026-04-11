<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

// Verificar autenticación y rol de administrador
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

// Verificar que sea administrador
$stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario['rol'] !== 'admin') {
    echo json_encode(['success' => false, 'mensaje' => 'Solo administradores pueden modificar precios']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$moto = $data['moto'] ?? null;
$auto = $data['auto'] ?? null;
$camioneta = $data['camioneta'] ?? null;

if (!$moto || !$auto || !$camioneta) {
    echo json_encode(['success' => false, 'mensaje' => 'Datos incompletos']);
    exit;
}

// Validar que sean números positivos
if ($moto <= 0 || $auto <= 0 || $camioneta <= 0) {
    echo json_encode(['success' => false, 'mensaje' => 'Los precios deben ser mayores a cero']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Actualizar precio de motos
    $stmt = $pdo->prepare("
        UPDATE precios 
        SET precio_por_hora = ?, 
            precio_fraccion = ? 
        WHERE tipo_vehiculo = 'moto'
    ");
    $stmt->execute([$moto, $moto / 2]);
    
    // Actualizar precio de autos
    $stmt = $pdo->prepare("
        UPDATE precios 
        SET precio_por_hora = ?, 
            precio_fraccion = ? 
        WHERE tipo_vehiculo = 'auto'
    ");
    $stmt->execute([$auto, $auto / 2]);
    
    // Actualizar precio de camionetas
    $stmt = $pdo->prepare("
        UPDATE precios 
        SET precio_por_hora = ?, 
            precio_fraccion = ? 
        WHERE tipo_vehiculo = 'camioneta'
    ");
    $stmt->execute([$camioneta, $camioneta / 2]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'mensaje' => 'Precios actualizados correctamente'
    ]);
    
} catch(PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>