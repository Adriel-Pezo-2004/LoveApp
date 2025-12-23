<?php
$API_URL = "http://localhost/loveapp/api/servicios.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Gestión de Servicios</title>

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
    h1 {
        font-size: 38px;
        margin-bottom: 20px;
    }
    .card {
        background: #fff;
        border-radius: 14px;
        padding: 25px;
        border: 1px solid var(--gray-border);
        box-shadow: 0px 2px 5px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    .btn {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 15px;
    }
    .btn:hover {
        opacity: .85;
    }
    .search-input, input {
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid var(--gray-border);
        margin-bottom: 15px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    th, td {
        padding: 12px;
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
    .main-content {
        margin-left: 250px;
        padding: 20px;
    }
    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
        }
        .sidebar {
            display: none;
        }
    }
</style>
</head>

<body>
<?php include '../sidebar.php'; ?>
<main class="main-content">
<div class="container">

<h1>Servicios</h1>

<div class="card">
    <div class="header">
        <h2>Gestión de Servicios</h2>
        <button class="btn" onclick="listarServicios()">Cargar Servicios</button>
    </div>

    <p>Administre los servicios: agregar, buscar, editar, eliminar y ver detalles.</p>

    <input type="text" class="search-input" placeholder="Buscar por código..." id="buscarCodigo" />
    <button class="btn" onclick="buscarServicio()">Buscar</button>

    <pre id="resultadoBusqueda"></pre>

    <table id="tablaServicios">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Precio</th>
                <th>Categoría</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<!-- CREAR -->
<div class="card">
    <h2>Crear Servicio</h2>

    <input id="crearCodigo" placeholder="Código" />
    <input id="crearNombre" placeholder="Nombre" />
    <input id="crearDescripcion" placeholder="Descripción" />
    <input id="crearPrecio" type="number" placeholder="Precio" />
    <input id="crearCategoria" placeholder="Categoría" />

    <button class="btn" onclick="crearServicio()">Crear</button>

    <pre id="resultadoCrear"></pre>
</div>

<!-- ACTUALIZAR -->
<div class="card">
    <h2>Actualizar Precio</h2>

    <input id="actualizarCodigo" placeholder="Código" />
    <input id="nuevoPrecio" type="number" placeholder="Nuevo precio" />

    <button class="btn" onclick="actualizarPrecio()">Actualizar</button>

    <pre id="resultadoActualizar"></pre>
</div>

<!-- ELIMINAR -->
<div class="card">
    <h2>Eliminar Servicio</h2>

    <input id="eliminarCodigo" placeholder="Código" />

    <button class="btn" onclick="eliminarServicio()">Eliminar</button>

    <pre id="resultadoEliminar"></pre>
</div>

</div>
</main>
<script>
// Pasamos la URL desde PHP a JS
const API_URL = "<?php echo $API_URL; ?>";

function listarServicios() {
    fetch(API_URL)
        .then(r => r.json())
        .then(data => {
            let tbody = document.querySelector("#tablaServicios tbody");
            tbody.innerHTML = "";

            data.forEach(s => {
                tbody.innerHTML += `
                    <tr>
                        <td>${s.codigo_servicio}</td>
                        <td>${s.nombre_servicio}</td>
                        <td>${s.descripcion_servicio}</td>
                        <td>${s.precio}</td>
                        <td>${s.categoria}</td>
                    </tr>`;
            });
        });
}

function buscarServicio() {
    let codigo = document.getElementById("buscarCodigo").value;

    fetch(API_URL + "?codigo_servicio=" + codigo)
        .then(r => r.json())
        .then(data => {
            document.getElementById("resultadoBusqueda")
                    .textContent = JSON.stringify(data, null, 2);
        });
}

function crearServicio() {
    let body = {
        codigo_servicio: crearCodigo.value,
        nombre_servicio: crearNombre.value,
        descripcion_servicio: crearDescripcion.value,
        precio: parseFloat(crearPrecio.value),
        categoria: crearCategoria.value
    };

    fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body)
    })
    .then(r => r.json())
    .then(data => {
        resultadoCrear.textContent = JSON.stringify(data, null, 2);
    });
}

function actualizarPrecio() {
    let body = {
        codigo_servicio: actualizarCodigo.value,
        precio: parseFloat(nuevoPrecio.value)
    };

    fetch(API_URL, {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body)
    })
    .then(r => r.json())
    .then(data => {
        resultadoActualizar.textContent = JSON.stringify(data, null, 2);
    });
}

function eliminarServicio() {
    const codigo = document.getElementById("eliminarCodigo").value;
    if (!codigo) {
        alert("Por favor, ingrese el código del servicio a eliminar.");
        return;
    }

    if (confirm(`¿Estás seguro de que deseas eliminar el servicio con código ${codigo}?`)) {
        let body = { codigo_servicio: codigo };

        fetch(API_URL, {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(body)
        })
        .then(r => r.json())
        .then(data => {
            resultadoEliminar.textContent = JSON.stringify(data, null, 2);
            listarServicios(); // Recargar la lista
        });
    }
}
</script>

</body>
</html>
