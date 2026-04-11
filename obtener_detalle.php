    <?php
header('Content-Type: application/json');
require_once '../config/database.php';

$cochera_id = $_GET['cochera_id'] ?? null;

if (!$cochera_id) {
    echo json_encode(['success' => false, 'mensaje' => 'ID de cochera no proporcionado']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT c.numero, c.tipo_vehiculo, r.patente, r.hora_entrada
        FROM cocheras c
        LEFT JOIN registros r ON c.id = r.cochera_id AND r.hora_salida IS NULL
        WHERE c.id = ?
    ");
    $stmt->execute([$cochera_id]);
    $detalle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'detalle' => $detalle]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>