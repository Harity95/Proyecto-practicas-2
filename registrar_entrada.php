<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

session_start();
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/functions.php';

$data = json_decode(file_get_contents('php://input'), true);

$cochera_id = $data['cochera_id'] ?? null;
$patente = strtoupper(trim($data['patente'] ?? ''));
$tipo_vehiculo = $data['tipo_vehiculo'] ?? null;

if (!$cochera_id || !$patente || !$tipo_vehiculo) {
    echo json_encode(['success' => false, 'mensaje' => 'Datos incompletos']);
    exit;
}

// Validar patente
if (!validarPatente($patente, $tipo_vehiculo)) {
    echo json_encode(['success' => false, 'mensaje' => 'Formato de patente inválido']);
    exit;
}

// Validar horario
$horaActual = date('Y-m-d H:i:s');
$validacion = validarHorario($horaActual);

if (!$validacion['valido']) {
    echo json_encode(['success' => false, 'mensaje' => $validacion['mensaje']]);
    exit;
}

try {
    // Verificar si la cochera está libre
    $stmt = $pdo->prepare("SELECT estado FROM cocheras WHERE id = ?");
    $stmt->execute([$cochera_id]);
    $cochera = $stmt->fetch();
    
    if ($cochera['estado'] == 'ocupada') {
        echo json_encode(['success' => false, 'mensaje' => 'La cochera ya está ocupada']);
        exit;
    }
    
    // Registrar entrada
   $stmt = $pdo->prepare("INSERT INTO registros (cochera_id, patente, tipo_vehiculo, hora_entrada, usuario_entrada_id) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$cochera_id, $patente, $tipo_vehiculo, $horaActual, $_SESSION['usuario_id']]);
    
    // Actualizar estado de cochera
    $stmt = $pdo->prepare("UPDATE cocheras SET estado = 'ocupada' WHERE id = ?");
    $stmt->execute([$cochera_id]);
    
    echo json_encode(['success' => true, 'mensaje' => 'Vehículo registrado correctamente']);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>  