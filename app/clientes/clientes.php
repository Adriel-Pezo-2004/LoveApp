<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Clientes</title>

    <style>
        :root {
            --primary: #e40047;
            --primary-dark: #b80039;
            --gray-light: #f5f5f5;
            --gray-border: #e0e0e0;
            --text-dark: #222;
        }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff;
            color: var(--text-dark);
        }
        .container {
            padding: 30px;
            max-width: 1200px;
            margin: auto;
        }
        h1, h2 {
            font-size: 38px;
            margin-bottom: 20px;A
        }
        h2 {
            font-size: 24px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            border: 1px solid var(--gray-border);
            box-shadow: 0px 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .btn {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            width: auto;
            display: inline-block;
        }
        .btn:hover {
            opacity: .85;
        }
        input {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid var(--gray-border);
            margin-bottom: 12px;
            box-sizing: border-box;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid var(--gray-border);
        }
        th {
            background: var(--gray-light);
            font-weight: bold;
        }
        pre {
            background: #fafafa;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            overflow: auto;
        }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; }
            .sidebar { display: none; }
        }
    </style>
</head>
<body>

<?php include '../sidebar.php'; ?>

<main class="main-content">
<div class="container">
    
    <h1>Clientes</h1>

    <!-- CREAR CLIENTE -->
    <div class="card">
        <h2>Crear Nuevo Cliente</h2>
        <input type="text" id="crearRuc" placeholder="RUC del Cliente">
        <input type="text" id="crearRazonSocial" placeholder="Razón Social">
        <button class="btn" onclick="crearCliente()">Crear Cliente</button>
        <pre id="resultadoCrear"></pre>
    </div>

    <!-- LISTAR CLIENTES -->
    <div class="card">
        <h2>Listar Clientes</h2>
        <button class="btn" onclick="listarClientes()">Cargar Todos los Clientes</button>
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
        <button class="btn" onclick="buscarCliente()">Buscar</button>
        <pre id="resultadoBusqueda"></pre>
    </div>

    <!-- ACTUALIZAR CLIENTE -->
    <div class="card">
        <h2>Actualizar Razón Social</h2>
        <input type="text" id="actualizarRuc" placeholder="RUC del cliente a actualizar">
        <input type="text" id="nuevaRazonSocial" placeholder="Nueva Razón Social">
        <button class="btn" onclick="actualizarCliente()">Actualizar</button>
        <pre id="resultadoActualizar"></pre>
    </div>

    <!-- ELIMINAR CLIENTE -->
    <div class="card">
        <h2>Eliminar Cliente</h2>
        <input type="text" id="eliminarRuc" placeholder="RUC del cliente a eliminar">
        <button class="btn" onclick="eliminarCliente()">Eliminar</button>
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
    const ruc = document.getElementById("eliminarRuc").value;
    if (!ruc) {
        alert("Por favor, ingrese el RUC del cliente a eliminar.");
        return;
    }

    if (confirm(`¿Estás seguro de que deseas eliminar al cliente con RUC ${ruc}?`)) {
        const resultadoEl = document.getElementById("resultadoEliminar");
        const body = { ruc_cliente: ruc };
        fetchAPI(API_URL, { method: 'DELETE', body: JSON.stringify(body) })
            .then(data => {
                resultadoEl.textContent = JSON.stringify(data, null, 2);
                listarClientes();
            })
            .catch(error => resultadoEl.textContent = `Error: ${error.message}`);
    }
}
</script>

</body>
</html>