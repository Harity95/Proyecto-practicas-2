<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$usuario = $data['usuario'] ?? '';
$password = $data['password'] ?? '';

if (empty($usuario) || empty($password)) {
    echo json_encode(['success' => false, 'mensaje' => 'Usuario y contraseña requeridos']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, usuario, password, nombre, rol FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado']);
        exit;
    }
    
    // Verificar contraseña
    if (password_verify($password, $user['password'])) {
        // Iniciar sesión
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_nombre'] = $user['nombre'];
        $_SESSION['usuario_rol'] = $user['rol'];
        
        echo json_encode([
            'success' => true, 
            'mensaje' => 'Inicio de sesión exitoso',
            'usuario' => [
                'id' => $user['id'],
                'nombre' => $user['nombre'],
                'rol' => $user['rol']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'mensaje' => 'Contraseña incorrecta']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>