 <?php
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $stmt = $pdo->query("
        SELECT c.id, c.numero, c.tipo_vehiculo, c.estado,
               r.patente, r.hora_entrada
        FROM cocheras c
        LEFT JOIN registros r ON c.id = r.cochera_id AND r.hora_salida IS NULL
        ORDER BY c.tipo_vehiculo, c.numero
    ");
    
    $cocheras = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'cocheras' => $cocheras]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>   