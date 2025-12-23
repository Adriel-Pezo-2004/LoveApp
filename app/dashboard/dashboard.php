<!DOCTYPE html> 
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LoveApp</title>    
    <style>
        body {
            background-color: #f5f5f7;
            font-family: Arial, sans-serif;
            margin: 0;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-left: 5px solid var(--primary, #e40047);
        }
        .stat-card h3 {
            margin: 0 0 10px;
            font-size: 16px;
            color: #666;
        }
        .stat-card p {
            margin: 0;
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        .main-content {
            margin-left: 250px; /* Mismo ancho que el sidebar */
            padding: 20px;
        }
        .card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        #logoutButton {
            background-color: #e40047;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <?php include '../sidebar.php'; ?>

    <main class="main-content">
        <div class="card">
            <h1>Dashboard</h1>
            <p>Resumen de la actividad reciente de tu empresa.</p>
        </div>
 
        <div class="dashboard-grid">
            <div class="stat-card">
                <h3>Total de Clientes</h3>
                <p id="totalClientes">--</p>
            </div>
            <div class="stat-card">
                <h3>Servicios Activos</h3>
                <p id="totalServicios">--</p>
            </div>
            <div class="stat-card">
                <h3>Facturas de Hoy</h3>
                <p id="facturasHoy">--</p>
            </div>
            <div class="stat-card">
                <h3>Ingresos de Hoy</h3>
                <p id="ingresosHoy">S/ --</p>
            </div>
        </div>

        <div class="card" style="margin-top: 25px;">
            <h2>Ingresos de la Última Semana</h2>
            <canvas id="graficoIngresos"></canvas>
        </div>

        <div class="dashboard-grid">
            <div class="card" style="margin-bottom: 0;">
                <h2>Top 5 Clientes (por Nº Facturas)</h2>
                <canvas id="graficoTopClientes"></canvas>
            </div>
            <div class="card" style="margin-bottom: 0;">
                <h2>Top 5 Servicios Contratados</h2>
                <canvas id="graficoTopServicios"></canvas>
            </div>
        </div>

        <div class="card" style="margin-top: 20px;">
            <button id="logoutButton">Cerrar Sesión</button>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="dashboard.js"></script>
</body>
</html>