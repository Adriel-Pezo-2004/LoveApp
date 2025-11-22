<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Clientes</title>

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
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 5px rgba(228, 0, 71, 0.3);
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
            text-align: left;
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
            white-space: pre-wrap;
        }
    </style>
</head>
<body>

<?php include '../sidebar.php'; ?>

<main class="main-content">
<div class="container">
    
    <h1>Gestión de Clientes</h1>

    <!-- CREAR CLIENTE -->
    <div class="card">
        <h2>Crear Nuevo Cliente</h2>
        <input type="text" id="crearRuc" placeholder="RUC del Cliente">
        <input type="text" id="crearRazonSocial" placeholder="Razón Social">
        <button onclick="crearCliente()">Crear Cliente</button>
        <pre id="resultadoCrear"></pre>
    </div>

    <!-- LISTAR CLIENTES -->
    <div class="card">
        <h2>Listar Clientes</h2>
        <button onclick="listarClientes()">Cargar Todos los Clientes</button>
        <table id="tablaClientes">
            <thead>
                <tr>
                    <th>RUC Cliente</th>
                    <th>Razón Social</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- BUSCAR CLIENTE -->
    <div class="card">
        <h2>Buscar Cliente por RUC</h2>
        <input type="text" id="buscarRuc" placeholder="RUC del cliente">
        <button onclick="buscarCliente()">Buscar</button>
        <pre id="resultadoBusqueda"></pre>
    </div>

    <!-- ACTUALIZAR CLIENTE -->
    <div class="card">
        <h2>Actualizar Razón Social</h2>
        <input type="text" id="actualizarRuc" placeholder="RUC del cliente a actualizar">
        <input type="text" id="nuevaRazonSocial" placeholder="Nueva Razón Social">
        <button onclick="actualizarCliente()">Actualizar</button>
        <pre id="resultadoActualizar"></pre>
    </div>

    <!-- ELIMINAR CLIENTE -->
    <div class="card">
        <h2>Eliminar Cliente</h2>
        <input type="text" id="eliminarRuc" placeholder="RUC del cliente a eliminar">
        <button onclick="eliminarCliente()">Eliminar</button>
        <pre id="resultadoEliminar"></pre>
    </div>

</div>
</main>

<script>
const API_URL = "http://localhost/loveapp/api/clientes.php";
const token = localStorage.getItem('jwt_token');

document.addEventListener('DOMContentLoaded', listarClientes);

function fetchAPI(url, options) {
    const headers = {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
    };
    options.headers = { ...headers, ...options.headers };
    
    return fetch(url, options).then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw new Error(err.message || 'Error en la operación'); });
        }
        return response.json();
    });
}

function listarClientes() {
    fetchAPI(API_URL, { method: 'GET' })
        .then(data => {
            const tbody = document.querySelector("#tablaClientes tbody");
            tbody.innerHTML = "";
            data.forEach(c => {
                tbody.innerHTML += `<tr><td>${c.ruc_cliente}</td><td>${c.razon_social}</td></tr>`;
            });
        })
        .catch(error => {
            const tbody = document.querySelector("#tablaClientes tbody");
            tbody.innerHTML = `<tr><td colspan="2">${error.message}</td></tr>`;
        });
}

function buscarCliente() {
    const ruc = document.getElementById("buscarRuc").value;
    const resultadoEl = document.getElementById("resultadoBusqueda");
    fetchAPI(`${API_URL}?ruc_cliente=${ruc}`, { method: 'GET' })
        .then(data => {
            resultadoEl.textContent = JSON.stringify(data, null, 2);
        })
        .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function crearCliente() {
    const resultadoEl = document.getElementById("resultadoCrear");
    const body = {
        ruc_cliente: document.getElementById("crearRuc").value,
        razon_social: document.getElementById("crearRazonSocial").value
    };
    fetchAPI(API_URL, { method: 'POST', body: JSON.stringify(body) })
        .then(data => {
            resultadoEl.textContent = JSON.stringify(data, null, 2);
            listarClientes();
        })
        .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function actualizarCliente() {
    const resultadoEl = document.getElementById("resultadoActualizar");
    const body = {
        ruc_cliente: document.getElementById("actualizarRuc").value,
        razon_social: document.getElementById("nuevaRazonSocial").value
    };
    fetchAPI(API_URL, { method: 'PUT', body: JSON.stringify(body) })
        .then(data => {
            resultadoEl.textContent = JSON.stringify(data, null, 2);
            listarClientes();
        })
        .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}

function eliminarCliente() {
    const resultadoEl = document.getElementById("resultadoEliminar");
    const body = {
        ruc_cliente: document.getElementById("eliminarRuc").value
    };
    fetchAPI(API_URL, { method: 'DELETE', body: JSON.stringify(body) })
        .then(data => {
            resultadoEl.textContent = JSON.stringify(data, null, 2);
            listarClientes();
        })
        .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
}
</script>

</body>
</html>