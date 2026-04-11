<?php
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $stmt = $pdo->query("
        SELECT tipo_vehiculo, precio_por_hora, precio_fraccion 
        FROM precios 
        ORDER BY tipo_vehiculo
    ");
    
    $preciosArray = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir a formato más fácil de usar
    $precios = [];
    foreach ($preciosArray as $precio) {
        $precios[$precio['tipo_vehiculo']] = floatval($precio['precio_por_hora']);
    }
    
    echo json_encode([
        'success' => true, 
        'precios' => $precios
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>