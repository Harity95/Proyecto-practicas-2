console.log('Sistema de Estacionamiento cargado');
let cocheraSeleccionada = null;
let tipoVehiculoSeleccionado = null;
let precios = {};

// ========== INICIALIZACIÓN ==========
document.addEventListener('DOMContentLoaded', function() {
    actualizarReloj();
    setInterval(actualizarReloj, 1000);
    cargarPrecios();
    cargarCocheras();
    setInterval(cargarCocheras, 5000);
});

// ========== RELOJ ==========
function actualizarReloj() {
    const ahora = new Date();
    const opciones = { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false 
    };
    const relojElement = document.getElementById('reloj');
    if (relojElement) {
        relojElement.textContent = ahora.toLocaleDateString('es-AR', opciones);
    }
}

// ========== PRECIOS ==========
function cargarPrecios() {
    fetch('api/obtener_precios.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                precios = data.precios;
                mostrarPrecios();
            }
        })
        .catch(error => console.error('Error al cargar precios:', error));
}

function mostrarPrecios() {
    const container = document.getElementById('precios-container');
    if (!container) return;
    
    container.innerHTML = `
        <div class="precios-lista">
            <div class="precio-item">
                <span class="tipo">🏍️ Moto:</span>
                <span class="valor">$${precios.moto || 50}/h</span>
            </div>
            <div class="precio-item">
                <span class="tipo">🚗 Auto:</span>
                <span class="valor">$${precios.auto || 100}/h</span>
            </div>
            <div class="precio-item">
                <span class="tipo">🚙 Camioneta:</span>
                <span class="valor">$${precios.camioneta || 150}/h</span>
            </div>
        </div>
    `;
}

function abrirModalPrecios() {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    modalTitle.textContent = 'Configurar Precios por Hora';
    modalBody.innerHTML = `
        <form id="form-precios" onsubmit="guardarPrecios(event)">
            <div class="form-group">
                <label>🏍️ Moto ($/hora):</label>
                <input type="number" step="0.01" id="precio-moto" value="${precios.moto || 50}" required>
            </div>
            <div class="form-group">
                <label>🚗 Auto ($/hora):</label>
                <input type="number" step="0.01" id="precio-auto" value="${precios.auto || 100}" required>
            </div>
            <div class="form-group">
                <label>🚙 Camioneta ($/hora):</label>
                <input type="number" step="0.01" id="precio-camioneta" value="${precios.camioneta || 150}" required>
            </div>
            <button type="submit" class="btn">Guardar Precios</button>
        </form>
    `;
    
    modal.style.display = 'block';
}

function guardarPrecios(event) {
    event.preventDefault();
    
    const datos = {
        moto: parseFloat(document.getElementById('precio-moto').value),
        auto: parseFloat(document.getElementById('precio-auto').value),
        camioneta: parseFloat(document.getElementById('precio-camioneta').value)
    };
    
    fetch('api/actualizar_precios.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(datos)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Precios actualizados correctamente');
            cerrarModal();
            cargarPrecios();
        } else {
            alert('Error: ' + data.mensaje);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar precios');
    });
}

// ========== COCHERAS ==========
function cargarCocheras() {
    fetch('api/obtener_cocheras.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                mostrarCocheras(data.cocheras);
            }
        })
        .catch(error => console.error('Error:', error));
}

function mostrarCocheras(cocheras) {
    document.getElementById('motos-container').innerHTML = '';
    document.getElementById('motos-container-2').innerHTML = '';
    document.getElementById('autos-container').innerHTML = '';
    document.getElementById('camionetas-container').innerHTML = '';
    
    cocheras.forEach(cochera => {
        const div = document.createElement('div');
        div.className = `cochera ${cochera.estado}`;
        div.onclick = () => clickCochera(cochera);
        
        let contenido = `
            <div class="cochera-numero">Cochera ${cochera.numero}</div>
            <div class="cochera-tipo">${capitalizar(cochera.tipo_vehiculo)}</div>
        `;
        
        if (cochera.estado === 'ocupada' && cochera.patente) {
            contenido += `<div class="cochera-patente">${cochera.patente}</div>`;
        }
        
        div.innerHTML = contenido;
        
        if (cochera.tipo_vehiculo === 'moto') {
            // Motos 1-4 en el primer contenedor, 5-8 en el segundo
            if (cochera.numero <= 4) {
                document.getElementById('motos-container').appendChild(div);
            } else {
                document.getElementById('motos-container-2').appendChild(div);
            }
        } else if (cochera.tipo_vehiculo === 'auto') {
            document.getElementById('autos-container').appendChild(div);
        } else if (cochera.tipo_vehiculo === 'camioneta') {
            document.getElementById('camionetas-container').appendChild(div);
        }
    });
}

function clickCochera(cochera) {
    cocheraSeleccionada = cochera.id;
    tipoVehiculoSeleccionado = cochera.tipo_vehiculo;
    
    if (cochera.estado === 'ocupada') {
        mostrarDetalle(cochera);
    } else {
        mostrarFormularioRegistro(cochera);
    }
}

// ========== REGISTRO ENTRADA ==========
function mostrarFormularioRegistro(cochera) {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    modalTitle.textContent = `Registrar Vehículo - Cochera ${cochera.numero}`;
    modalBody.innerHTML = `
        <form id="form-registro" onsubmit="registrarVehiculo(event)">
            <div class="form-group">
                <label>Tipo de Vehículo:</label>
                <input type="text" value="${capitalizar(cochera.tipo_vehiculo)}" disabled>
            </div>
            <div class="form-group">
                <label>Patente:</label>
                <input type="text" id="patente" placeholder="Ej: ABC123 o AA123BB" required style="text-transform: uppercase;">
            </div>
            <button type="submit" class="btn">Registrar Entrada</button>
        </form>
    `;
    
    modal.style.display = 'block';
}

function registrarVehiculo(event) {
    event.preventDefault();
    
    const patente = document.getElementById('patente').value.trim().toUpperCase();
    
    const datos = {
        cochera_id: cocheraSeleccionada,
        patente: patente,
        tipo_vehiculo: tipoVehiculoSeleccionado
    };
    
    fetch('api/registrar_entrada.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(datos)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Vehículo registrado correctamente');
            cerrarModal();
            cargarCocheras();
        } else {
            alert('Error: ' + data.mensaje);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al registrar el vehículo');
    });
}

// ========== DETALLE Y SALIDA ==========
function mostrarDetalle(cochera) {
    fetch(`api/obtener_detalle.php?cochera_id=${cochera.id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modal = document.getElementById('modal');
                const modalTitle = document.getElementById('modal-title');
                const modalBody = document.getElementById('modal-body');
                
                const detalle = data.detalle;
                const fecha = new Date(detalle.hora_entrada);
                const ahora = new Date();
                const tiempoMs = ahora - fecha;
                const horas = Math.floor(tiempoMs / 3600000);
                const minutos = Math.floor((tiempoMs % 3600000) / 60000);
                
                // Calcular tarifa estimada
                const precioHora = precios[detalle.tipo_vehiculo] || 0;
                const tarifaEstimada = Math.ceil(tiempoMs / 3600000) * precioHora;
                
                modalTitle.textContent = `Cochera ${detalle.numero} - Ocupada`;
                modalBody.innerHTML = `
                    <div class="detalle-info">
                        <p><strong>Tipo:</strong> ${capitalizar(detalle.tipo_vehiculo)}</p>
                        <p><strong>Patente:</strong> ${detalle.patente}</p>
                        <p><strong>Hora de entrada:</strong> ${fecha.toLocaleString('es-AR')}</p>
                        <p><strong>Tiempo transcurrido:</strong> ${horas}h ${minutos}min</p>
                        <p><strong>Tarifa estimada:</strong> $${tarifaEstimada.toFixed(2)}</p>
                    </div>
                    <button class="btn btn-salida" onclick="registrarSalida(${cochera.id})">
                        Registrar Salida
                    </button>
                `;
                
                modal.style.display = 'block';
            }
        })
        .catch(error => console.error('Error:', error));
}

function registrarSalida(cocheraId) {
    if (!confirm('¿Confirmar salida del vehículo?')) return;
    
    fetch('api/registrar_salida.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ cochera_id: cocheraId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModalCobro(data.registro);
        } else {
            alert('Error: ' + data.mensaje);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al registrar salida');
    });
}

function mostrarModalCobro(registro) {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    const entrada = new Date(registro.hora_entrada);
    const salida = new Date(registro.hora_salida);
    
    modalTitle.textContent = 'Cobro - Vehículo Saliendo';
    modalBody.innerHTML = `
        <div class="detalle-info">
            <p><strong>Patente:</strong> ${registro.patente}</p>
            <p><strong>Tipo:</strong> ${capitalizar(registro.tipo_vehiculo)}</p>
            <p><strong>Entrada:</strong> ${entrada.toLocaleString('es-AR')}</p>
            <p><strong>Salida:</strong> ${salida.toLocaleString('es-AR')}</p>
            <p><strong>Tiempo total:</strong> ${Math.floor(registro.tiempo_minutos / 60)}h ${registro.tiempo_minutos % 60}min</p>
            <p class="tarifa-final"><strong>Total a cobrar:</strong> $${registro.tarifa_cobrada}</p>
        </div>
        <div class="botones-cobro">
            <button class="btn btn-primary" onclick="confirmarPago(${registro.id})">
                ✓ Marcar como Pagado
            </button>
            <button class="btn btn-secondary" onclick="cerrarModal(); cargarCocheras();">
                Cerrar sin Marcar Pago
            </button>
        </div>
    `;
    
    modal.style.display = 'block';
}

function confirmarPago(registroId) {
    fetch('api/marcar_pagado.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ registro_id: registroId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Pago registrado correctamente');
            cerrarModal();
            cargarCocheras();
        } else {
            alert('Error: ' + data.mensaje);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al registrar pago');
    });
}

// ========== HISTORIAL ==========
function mostrarHistorial() {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    modalTitle.textContent = 'Historial de Vehículos';
    modalBody.innerHTML = '<p>Cargando historial...</p>';
    modal.style.display = 'block';
    
    fetch('api/obtener_historial.php?fecha=' + new Date().toISOString().split('T')[0])
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = `
                    <div class="filtros-historial">
                        <input type="date" id="fecha-filtro" value="${new Date().toISOString().split('T')[0]}" 
                               onchange="filtrarHistorial()">
                    </div>
                    <div class="tabla-historial">
                        <table>
                            <thead>
                                <tr>
                                    <th>Patente</th>
                                    <th>Tipo</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Tiempo</th>
                                    <th>Tarifa</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                data.registros.forEach(r => {
                    const entrada = new Date(r.hora_entrada).toLocaleString('es-AR', {hour: '2-digit', minute: '2-digit'});
                    const salida = r.hora_salida ? new Date(r.hora_salida).toLocaleString('es-AR', {hour: '2-digit', minute: '2-digit'}) : 'En cochera';
                    const tiempo = r.tiempo_minutos ? `${Math.floor(r.tiempo_minutos/60)}h ${r.tiempo_minutos%60}m` : '-';
                    const tarifa = r.tarifa_cobrada ? `$${r.tarifa_cobrada}` : '-';
                    const estado = r.pagado ? '✓ Pagado' : (r.hora_salida ? '⚠ Pendiente' : '-');
                    
                    html += `
                        <tr>
                            <td>${r.patente}</td>
                            <td>${capitalizar(r.tipo_vehiculo)}</td>
                            <td>${entrada}</td>
                            <td>${salida}</td>
                            <td>${tiempo}</td>
                            <td>${tarifa}</td>
                            <td class="${r.pagado ? 'pagado' : 'pendiente'}">${estado}</td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                        </table>
                    </div>
                `;
                
                modalBody.innerHTML = html;
            }
        })
        .catch(error => console.error('Error:', error));
}

function filtrarHistorial() {
    const fecha = document.getElementById('fecha-filtro').value;
    // Recargar historial con nueva fecha
    mostrarHistorial();
}

// ========== REPORTES ==========
function generarReporte() {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    modalTitle.textContent = 'Generar Reporte';
    modalBody.innerHTML = `
        <form id="form-reporte" onsubmit="descargarReporte(event)">
            <div class="form-group">
                <label>Tipo de reporte:</label>
                <select id="tipo-reporte" required>
                    <option value="diario">Diario</option>
                    <option value="mensual">Mensual</option>
                    <option value="personalizado">Personalizado</option>
                </select>
            </div>
            <div class="form-group" id="grupo-fechas" style="display:none;">
                <label>Fecha desde:</label>
                <input type="date" id="fecha-desde">
                <label>Fecha hasta:</label>
                <input type="date" id="fecha-hasta">
            </div>
            <button type="submit" class="btn">Generar Reporte</button>
        </form>
    `;
    
    modal.style.display = 'block';
    
    document.getElementById('tipo-reporte').onchange = function() {
        document.getElementById('grupo-fechas').style.display = 
            this.value === 'personalizado' ? 'block' : 'none';
    };
}

function descargarReporte(event) {
    event.preventDefault();
    const tipo = document.getElementById('tipo-reporte').value;
    let url = `api/reportes.php?tipo=${tipo}`;
    
    if (tipo === 'personalizado') {
        const desde = document.getElementById('fecha-desde').value;
        const hasta = document.getElementById('fecha-hasta').value;
        url += `&desde=${desde}&hasta=${hasta}`;
    }
    
    window.open(url, '_blank');
    cerrarModal();
}

// ========== UTILIDADES ==========
function cerrarModal() {
    document.getElementById('modal').style.display = 'none';
}

function capitalizar(texto) {
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

// Cerrar modal al hacer click fuera
window.onclick = function(event) {
    const modal = document.getElementById('modal');
    if (event.target == modal) {
        cerrarModal();
    }
}