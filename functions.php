 <?php
function validarPatente($patente, $tipoVehiculo) {
    // Formato argentino
    // Motos: AAA999 o 999AAA
    // Autos/Camionetas: AAA999 o AA999AA (Mercosur)
    
    $patente = strtoupper(trim($patente));
    
    if ($tipoVehiculo == 'moto') {
        return preg_match('/^[A-Z]{3}[0-9]{3}$/', $patente) || 
               preg_match('/^[0-9]{3}[A-Z]{3}$/', $patente);
    } else {
        return preg_match('/^[A-Z]{3}[0-9]{3}$/', $patente) || 
               preg_match('/^[A-Z]{2}[0-9]{3}[A-Z]{2}$/', $patente);
    }
}

function validarHorario($horaEntrada, $horaSalida = null) {
    $entrada = new DateTime($horaEntrada);
    $diaSemana = $entrada->format('N'); // 1=lunes, 7=domingo
    $hora = (int)$entrada->format('H');
    
    // Lunes a viernes: 8:00 - 20:00
    // Sábados: 8:00 - 14:00
    // Domingos y feriados: cerrado
    
    if ($diaSemana == 7) {
        return ['valido' => false, 'mensaje' => 'Cerrado los domingos'];
    }
    
    if ($diaSemana >= 1 && $diaSemana <= 5) {
        if ($hora < 8 || $hora >= 20) {
            return ['valido' => false, 'mensaje' => 'Horario: Lunes a Viernes 8:00-20:00'];
        }
    } elseif ($diaSemana == 6) {
        if ($hora < 8 || $hora >= 14) {
            return ['valido' => false, 'mensaje' => 'Horario: Sábados 8:00-14:00'];
        }
    }
    
    if ($horaSalida) {
        $salida = new DateTime($horaSalida);
        if ($salida <= $entrada) {
            return ['valido' => false, 'mensaje' => 'La hora de salida debe ser mayor a la entrada'];
        }
    }
    
    return ['valido' => true];
}

function esFeriado($fecha) {
    // Aquí puedes agregar los feriados argentinos
    $feriados = [
        '2025-01-01', '2025-03-24', '2025-04-02', 
        '2025-04-18', '2025-05-01', '2025-05-25',
        '2025-06-20', '2025-07-09', '2025-08-17',
        '2025-10-12', '2025-11-24', '2025-12-08', '2025-12-25'
    ];
    
    return in_array($fecha, $feriados);
}
?>   