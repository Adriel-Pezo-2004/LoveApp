document.addEventListener('DOMContentLoaded', function() {
    const token = localStorage.getItem('jwt_token');

    // 1. Proteger la ruta: si no hay token, redirigir al login.
    if (!token) {
        window.location.href = '../login.html';
        return;
    }

    // 2. Lógica para el botón de cerrar sesión
    const logoutButton = document.getElementById('logoutButton');
    logoutButton.addEventListener('click', () => {
        localStorage.removeItem('jwt_token');
        window.location.href = '../login.html';
    });

    // 3. Cargar datos del dashboard desde la API
    fetch('../api/dashboard.php', {
        headers: {
            'Authorization': `Bearer ${token}`
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('No se pudo cargar la información del dashboard.');
        }
        return response.json();
    })
    .then(data => {
        // Rellenar las tarjetas de estadísticas
        document.getElementById('totalClientes').textContent = data.total_clientes;
        document.getElementById('totalServicios').textContent = data.total_servicios;
        document.getElementById('facturasHoy').textContent = data.facturas_hoy;
        document.getElementById('ingresosHoy').textContent = `S/ ${data.ingresos_hoy.toFixed(2)}`;

        // Renderizar el gráfico
        renderizarGrafico(data.ingresos_semana);
        // Renderizar nuevos gráficos
        renderizarGraficoTopClientes(data.top_clientes);
        renderizarGraficoTopServicios(data.top_servicios);
    })
    .catch(error => {
        console.error('Error en el dashboard:', error);
        alert(error.message);
    });
});

function renderizarGrafico(datosSemana) {
    const ctx = document.getElementById('graficoIngresos').getContext('2d');

    // Preparar los datos para Chart.js
    const labels = [];
    const dataPoints = [];
    
    // Crear un mapa de los datos recibidos
    const datosPorFecha = new Map(datosSemana.map(item => [item.fecha, parseFloat(item.total)]));

    // Generar etiquetas para los últimos 7 días
    for (let i = 6; i >= 0; i--) {
        const fecha = new Date();
        fecha.setDate(fecha.getDate() - i);
        const fechaISO = fecha.toISOString().split('T')[0];
        labels.push(fechaISO);
        dataPoints.push(datosPorFecha.get(fechaISO) || 0); // Usar 0 si no hay datos para esa fecha
    }

    new Chart(ctx, {
        type: 'line', // Tipo de gráfico
        data: {
            labels: labels,
            datasets: [{
                label: 'Ingresos (S/)',
                data: dataPoints,
                backgroundColor: 'rgba(228, 0, 71, 0.2)',
                borderColor: 'rgba(228, 0, 71, 1)',
                borderWidth: 2,
                tension: 0.3, // Curva las líneas
                fill: true
            }]
        },
        options: {
            scales: { y: { beginAtZero: true } },
            responsive: true
        }
    });
}

function renderizarGraficoTopClientes(datosClientes) {
    const ctx = document.getElementById('graficoTopClientes').getContext('2d');
    const labels = datosClientes.map(c => c.razon_social);
    const dataPoints = datosClientes.map(c => c.total_facturas);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Nº de Facturas',
                data: dataPoints,
                backgroundColor: 'rgba(228, 0, 71, 0.7)',
                borderColor: 'rgba(228, 0, 71, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y', // Hace el gráfico de barras horizontal
            scales: { x: { beginAtZero: true } },
            responsive: true,
            plugins: {
                legend: { display: false }
            }
        }
    });
}

function renderizarGraficoTopServicios(datosServicios) {
    const ctx = document.getElementById('graficoTopServicios').getContext('2d');
    const labels = datosServicios.map(s => s.nombre_servicio);
    const dataPoints = datosServicios.map(s => s.total_vendido);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Cantidad Contratada',
                data: dataPoints,
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y', // Hace el gráfico de barras horizontal
            scales: { x: { beginAtZero: true } },
            responsive: true,
            plugins: {
                legend: { display: false }
            }
        }
    });
}
});