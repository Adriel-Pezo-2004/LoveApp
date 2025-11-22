<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Facturas</title>

    <style>
        :root {
            --primary: #e40047;
            --primary-dark: #b80039;
            --light: #ffffff;
            --bg: #f5f5f7;
            --text: #333;
            --shadow: rgba(0,0,0,0.1);
        }

        body {
            font-family: "Segoe UI", sans-serif;
            background: var(--bg);
            margin: 0;
        }

        .container {
            padding: 20px;
        }
        .main-content {
            margin-left: 250px; /* Ancho del sidebar */
        }

        .card {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px var(--shadow);
        }

        h2 {
            color: var(--primary);
            margin-top: 0;
        }

        input, button {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 5px var(--primary);
        }

        button {
            background: var(--primary);
            border: none;
            color: var(--light);
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        button:hover {
            background: var(--primary-dark);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th {
            background: var(--primary);
            color: var(--light);
            padding: 10px;
        }

        td {
            border-bottom: 1px solid #ddd;
            padding: 10px;
        }

        tr:hover td {
            background: #ffe6ef;
        }

        pre {
            background: #fafafa;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            overflow: auto;
        }
    </style>
</head>
<body>

<?php include '../sidebar.php'; ?>

<main class="main-content">
<div class="container">
    
    <h1>Gestión de Facturas</h1>

    <!-- CREAR FACTURA -->
    <div class="card">
        <h2>Crear Nueva Factura</h2>
        <input type="date" id="crearFecha">
        <input type="text" id="crearRucCliente" placeholder="RUC del Cliente">
        <input type="text" id="crearRucEmpresa" placeholder="RUC de tu Empresa">
        <button onclick="crearFactura()">Crear Factura</button>
        <pre id="resultadoCrear"></pre>
    </div>

    <!-- LISTAR FACTURAS -->
    <div class="card">
        <h2>Listar Facturas</h2>
        <p>Se listarán las facturas de hoy. Usa la búsqueda para encontrar otras.</p>
        <button onclick="listarFacturas()">Cargar Facturas de Hoy</button>

        <table id="tablaFacturas">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>RUC Cliente</th>
                    <th>Cliente</th>
                    <th>RUC Empresa</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- BUSCAR FACTURA -->
    <div class="card">
        <h2>Buscar Factura por Código</h2>
        <input type="text" id="buscarCodigo" placeholder="Código de la factura">
        <button onclick="buscarFactura()">Buscar</button>
        <pre id="resultadoBusqueda"></pre>
    </div>

    <!-- DETALLES DE FACTURA -->
    <div class="card" id="detallesCard" style="display: none;">
        <h2 id="detallesTitulo">Detalles de la Factura</h2>
        <table id="tablaDetalles">
            <thead>
                <tr>
                    <th>Servicio</th>
                    <th>Cantidad</th>
                    <th>Precio Unit.</th>
                    <th>Costo Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <hr>
        <h3>Agregar Servicio</h3>
        <input type="hidden" id="detalleCodigoFactura">
        <input type="text" id="detalleId" placeholder="ID del Detalle (ej. DET001)">
        <input type="text" id="detalleCodigoServicio" placeholder="Código del Servicio">
        <input type="number" id="detalleCantidad" placeholder="Cantidad">
        <button onclick="agregarDetalle()">Agregar Servicio</button>
        <pre id="resultadoDetalle"></pre>
    </div>

    <!-- ELIMINAR FACTURA -->
    <div class="card">
        <h2>Eliminar Factura</h2>
        <input type="text" id="eliminarCodigo" placeholder="Código de la factura a eliminar">
        <button onclick="eliminarFactura()">Eliminar</button>
        <pre id="resultadoEliminar"></pre>
    </div>

</main>

<script>
const API_URL = "http://localhost/loveapp/api/facturas.php";
const token = localStorage.getItem('jwt_token');

document.addEventListener('DOMContentLoaded', listarFacturas);

function listarFacturas() {
    fetch(API_URL, {
        headers: { 'Authorization': `Bearer ${token}` }
    })
        .then(response => {
            if (!response.ok) throw new Error('No se pudo obtener la lista de facturas.');
            return response.json();
        })
        .then(data => {
            let tbody = document.querySelector("#tablaFacturas tbody");
            tbody.innerHTML = "";

            data.forEach(f => {
                tbody.innerHTML += `
                    <tr>
                        <td>${f.codigo_factura}</td>
                        <td>${f.fecha}</td>
                        <td>${f.ruc_cliente}</td>
                        <td>${f.razon_social || 'N/A'}</td>
                        <td>${f.ruc_empresa}</td>
                        <td>
                            <button onclick="verDetalles(${f.codigo_factura})">Ver Detalles</button>
                        </td>
                    </tr>`;
            });
        })
        .catch(error => {
            let tbody = document.querySelector("#tablaFacturas tbody");
            tbody.innerHTML = `<tr><td colspan="6">${error.message}</td></tr>`;
        });
}

function buscarFactura() {
    const codigo = document.getElementById("buscarCodigo").value;
    const resultadoEl = document.getElementById("resultadoBusqueda");

    fetch(`${API_URL}?codigo_factura=${codigo}`, {
        headers: { 'Authorization': `Bearer ${token}` }
    })
        .then(response => response.json())
        .then(data => {
            resultadoEl.textContent = JSON.stringify(data, null, 2);
            if (data.codigo_factura) {
                verDetalles(data.codigo_factura);
            }
        })
        .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function crearFactura() {
    const resultadoEl = document.getElementById("resultadoCrear");
    const body = {
        fecha: document.getElementById("crearFecha").value,
        ruc_cliente: document.getElementById("crearRucCliente").value,
        ruc_empresa: document.getElementById("crearRucEmpresa").value
    };

    fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json", 'Authorization': `Bearer ${token}` },
        body: JSON.stringify(body)
    })
    .then(response => response.json())
    .then(data => {
        resultadoEl.textContent = JSON.stringify(data, null, 2);
        listarFacturas(); // Recargar la lista
    })
    .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function eliminarFactura() {
    const resultadoEl = document.getElementById("resultadoEliminar");
    const body = {
        codigo_factura: document.getElementById("eliminarCodigo").value
    };

    fetch(API_URL, {
        method: "DELETE",
        headers: { "Content-Type": "application/json", 'Authorization': `Bearer ${token}` },
        body: JSON.stringify(body)
    })
    .then(response => response.json())
    .then(data => {
        resultadoEl.textContent = JSON.stringify(data, null, 2);
        listarFacturas(); // Recargar la lista
    })
    .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

// --- FUNCIONES PARA DETALLES DE FACTURA ---

function verDetalles(codigoFactura) {
    const detallesCard = document.getElementById('detallesCard');
    document.getElementById('detallesTitulo').textContent = `Detalles de la Factura #${codigoFactura}`;
    document.getElementById('detalleCodigoFactura').value = codigoFactura;
    detallesCard.style.display = 'block';

    fetch(`${API_URL}?detalles_factura=${codigoFactura}`, {
        headers: { 'Authorization': `Bearer ${token}` }
    })
    .then(response => response.json())
    .then(data => {
        const tbody = document.querySelector("#tablaDetalles tbody");
        tbody.innerHTML = "";
        if (data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5">Esta factura no tiene detalles.</td></tr>`;
            return;
        }
        data.forEach(d => {
            tbody.innerHTML += `
                <tr>
                    <td>${d.nombre_servicio} (${d.codigo_servicio})</td>
                    <td>${d.cantidad}</td>
                    <td>${d.precio_unitario}</td>
                    <td>${d.costo_total}</td>
                    <td><button onclick="eliminarDetalle('${d.id_factura}', ${codigoFactura})">Eliminar</button></td>
                </tr>`;
        });
    })
    .catch(error => {
        const tbody = document.querySelector("#tablaDetalles tbody");
        tbody.innerHTML = `<tr><td colspan="5">Error al cargar detalles: ${error.message}</td></tr>`;
    });
}

function agregarDetalle() {
    const resultadoEl = document.getElementById("resultadoDetalle");
    const codigoFactura = document.getElementById('detalleCodigoFactura').value;
    const body = {
        id_factura: document.getElementById("detalleId").value,
        codigo_factura: parseInt(codigoFactura),
        codigo_servicio: document.getElementById("detalleCodigoServicio").value,
        cantidad: parseInt(document.getElementById("detalleCantidad").value)
    };

    fetch(`${API_URL}?detalle=true`, {
        method: "POST",
        headers: { "Content-Type": "application/json", 'Authorization': `Bearer ${token}` },
        body: JSON.stringify(body)
    })
    .then(response => response.json())
    .then(data => {
        resultadoEl.textContent = JSON.stringify(data, null, 2);
        verDetalles(codigoFactura); // Recargar detalles
    })
    .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function eliminarDetalle(idDetalle, codigoFactura) {
    const resultadoEl = document.getElementById("resultadoDetalle");
    const body = { id_factura: idDetalle };

    fetch(`${API_URL}?detalle=true`, {
        method: "DELETE",
        headers: { "Content-Type": "application/json", 'Authorization': `Bearer ${token}` },
        body: JSON.stringify(body)
    })
    .then(response => response.json())
    .then(data => {
        resultadoEl.textContent = JSON.stringify(data, null, 2);
        verDetalles(codigoFactura); // Recargar detalles
    })
    .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}
</script>

</body>
</html>
