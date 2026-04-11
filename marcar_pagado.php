<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$registro_id = $data['registro_id'] ?? null;

if (!$registro_id) {
    echo json_encode(['success' => false, 'mensaje' => 'ID de registro no proporcionado']);
    exit;
}

try {
    // Verificar que el registro existe y no está pagado
    $stmt = $pdo->prepare("
        SELECT id, pagado, hora_salida, tarifa_cobrada 
        FROM registros 
        WHERE id = ?
    ");
    $stmt->execute([$registro_id]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registro) {
        echo json_encode(['success' => false, 'mensaje' => 'Registro no encontrado']);
        exit;
    }
    
    if ($registro['pagado']) {
        echo json_encode(['success' => false, 'mensaje' => 'Este registro ya fue marcado como pagado']);
        exit;
    }
    
    if (!$registro['hora_salida']) {
        echo json_encode(['success' => false, 'mensaje' => 'El vehículo aún no ha salido']);
        exit;
    }
    
    // Marcar como pagado
    $stmt = $pdo->prepare("
        UPDATE registros 
        SET pagado = TRUE 
        WHERE id = ?
    ");
    $stmt->execute([$registro_id]);
    
    echo json_encode([
        'success' => true, 
        'mensaje' => 'Pago registrado correctamente',
        'tarifa' => $registro['tarifa_cobrada']
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>