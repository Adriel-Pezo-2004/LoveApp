<?php
// Handler para generación de PDF desde la misma página.
if (isset($_GET['codigo_factura'])) {
    require_once('../../vendor/autoload.php');
    include_once '../../config/database.php';

    $codigo_factura = $_GET['codigo_factura'];

    $database = new Database();
    $db = $database->getConnection();

    // Obtener cabecera de la factura (usando SELECT sobre factura_cabecera, cliente y empresa)
    $sql = "SELECT
       f.codigo_factura,
       f.fecha,
       f.ruc_cliente,
       c.razon_social,
       f.ruc_empresa,
       e.nombre_empresa,
       e.direccion AS direccion_empresa,
       SUBSTRING_INDEX(f.codigo_factura, '-', 1) AS serie,
       SUBSTRING_INDEX(f.codigo_factura, '-', -1) AS folio,
       f.codigo_factura as serie_folio
   FROM factura f
   JOIN clientes c ON f.ruc_cliente = c.ruc_cliente
   JOIN empresa e ON f.ruc_empresa = e.ruc_empresa
   WHERE f.codigo_factura = :codigo_factura";

    $stmt = $db->prepare($sql);
    $stmt->bindParam(':codigo_factura', $codigo_factura);
    $stmt->execute();
    $factura = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    if (!$factura) {
        die("Error: Factura no encontrada.");
    }

    // Obtener detalles de la factura
    $stmt = $db->prepare("CALL sp_LeerDetallesPorFactura(:codigo_factura)");
    $stmt->bindParam(':codigo_factura', $codigo_factura);
    $stmt->execute();
    $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Clase PDF personalizada (usamos TCPDF)
    class FacturaPDF extends TCPDF {
        private $datosEmpresa;

        public function setDatosEmpresa($datos) {
            $this->datosEmpresa = $datos;
        }

        public function Header() {
            $this->SetFont('helvetica', 'B', 16);
            $this->SetXY(15, 15);
            $this->Cell(0, 10, $this->datosEmpresa['nombre_empresa'], 0, 1, 'L');

            $this->SetFont('helvetica', '', 8);
            $this->Cell(0, 5, 'Dirección: ' . $this->datosEmpresa['direccion_empresa'], 0, 1, 'L');
            $this->Cell(0, 5, 'RUC: ' . $this->datosEmpresa['ruc_empresa'], 0, 1, 'L');

            $this->SetXY(140, 10);
            $this->SetFont('helvetica', 'B', 10);
            $this->MultiCell(55, 25, "RUC: " . $this->datosEmpresa['ruc_empresa'] . "\nFACTURA ELECTRÓNICA\n" . $this->datosEmpresa['serie_folio'], 1, 'C', false, 1, '', '', true, 0, false, true, 25, 'M');
        }

        public function Footer() {
            $this->SetY(-15);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Ln(4);
            $this->Cell(0, 10, 'Emitido desde LoveApp', 0, false, 'C');
        }
    }

    // Crear PDF
    $pdf = new FacturaPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('LoveApp');
    $pdf->SetTitle('Factura ' . $factura['serie_folio']);

    $datosEmpresa = [
        'nombre_empresa' => $factura['nombre_empresa'],
        'ruc_empresa' => $factura['ruc_empresa'],
        'direccion_empresa' => $factura['direccion_empresa'],
        'serie_folio' => $factura['serie_folio']
    ];
    $pdf->setDatosEmpresa($datosEmpresa);

    $pdf->SetMargins(15, 40, 15);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(20);
    $pdf->SetAutoPageBreak(TRUE, 30);
    $pdf->AddPage();

    // Datos cliente
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 8, 'DATOS DEL CLIENTE', 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 9);

    $htmlCliente = '
<table border="0" cellpadding="4">
    <tr>
        <td width="15%"><b>RUC:</b></td>
        <td width="50%">' . $factura['ruc_cliente'] . '</td>
        <td width="20%"><b>FECHA EMISIÓN:</b></td>
        <td width="15%">' . date("d/m/Y", strtotime($factura['fecha'])) . '</td>
    </tr>
    <tr>
        <td><b>DENOMINACIÓN:</b></td>
        <td>' . $factura['razon_social'] . '</td>
        <td><b>MONEDA:</b></td>
        <td>SOLES</td>
    </tr>
</table>';
    $pdf->writeHTML($htmlCliente, true, false, true, false, '');
    $pdf->Ln(8);

    // Tabla de detalles
    $pdf->SetFont('helvetica', '', 9);
    $htmlTabla = '
<table border="1" cellpadding="5">
    <thead>
        <tr style="background-color:#f5f5f5; text-align:center; font-weight:bold;">
            <th width="10%">CANT.</th>
            <th width="10%">UM</th>
            <th width="15%">CÓDIGO</th>
            <th width="35%">DESCRIPCIÓN</th>
            <th width="15%">V/U</th>
            <th width="15%">IMPORTE</th>
        </tr>
    </thead>
    <tbody>';

    $subtotal = 0;
    foreach ($detalles as $detalle) {
        $valor_unitario = $detalle['costo_total'] / $detalle['cantidad'];
        $htmlTabla .= '
        <tr>
            <td style="text-align:center;">' . $detalle['cantidad'] . '</td>
            <td style="text-align:center;">NIU</td>
            <td style="text-align:center;">' . $detalle['codigo_servicio'] . '</td>
            <td>' . $detalle['nombre_servicio'] . '</td>
            <td style="text-align:right;">' . number_format($valor_unitario, 2) . '</td>
            <td style="text-align:right;">' . number_format($detalle['costo_total'], 2) . '</td>
        </tr>';
        $subtotal += $detalle['costo_total'];
    }
    $htmlTabla .= '</tbody></table>';
    $pdf->writeHTML($htmlTabla, true, false, true, false, '');

    $pdf->Ln(5);

    // Totales
    $igv = $subtotal * 0.18;
    $total = $subtotal + $igv;

    $htmlTotales = '
<table border="0" cellpadding="4" style="text-align:right;">
    <tr>
        <td width="80%"><b>GRAVADA:</b></td>
        <td width="20%">S/ ' . number_format($subtotal, 2) . '</td>
    </tr>
    <tr>
        <td><b>IGV 18.00%:</b></td>
        <td>S/ ' . number_format($igv, 2) . '</td>
    </tr>
    <tr>
        <td><b>TOTAL:</b></td>
        <td><b>S/ ' . number_format($total, 2) . '</b></td>
    </tr>
</table>';
    $pdf->writeHTML($htmlTotales, true, false, true, false, '');

    $pdf->Ln(5);

    function convertirNumeroLetra($numero) {
        return "IMPORTE EN LETRAS (PENDIENTE)";
    }
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(0, 8, 'IMPORTE EN LETRAS: ' . convertirNumeroLetra($total), 'T', 1, 'L');

    // QR
    $pdf->Ln(5);
    $styleQR = array(
        'border' => 2,
        'vpadding' => 'auto',
        'hpadding' => 'auto',
        'fgcolor' => array(0,0,0),
        'bgcolor' => false,
        'module_width' => 1,
        'module_height' => 1
    );
    $qrContent = "RUC: {$factura['ruc_empresa']} | TIPO: 01 | SERIE: {$factura['serie']} | NUMERO: {$factura['folio']} | IGV: {$igv} | TOTAL: {$total} | FECHA: {$factura['fecha']} | CLIENTE: {$factura['ruc_cliente']}";
    $pdf->write2DBarcode($qrContent, 'QRCODE,L', 150, $pdf->GetY(), 40, 40, $styleQR, 'N');

    $pdf->SetY($pdf->GetY() + 5);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->MultiCell(130, 20, "Representación impresa de la FACTURA ELECTRÓNICA, visita www.nubefact.com/{$factura['ruc_empresa']}\nAutorizado mediante Resolución de Intendencia No.034-005-0005315", 0, 'L');

    $pdf->Output('factura-' . $factura['serie_folio'] . '.pdf', 'I');
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Facturas</title>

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
            padding: 20px;
            max-width: 1200px;
            margin: auto;
        }
        h1, h2 {
            font-size: 38px;
            margin-bottom: 20px;
        }
        h2 {
            font-size: 24px;
        }
        .card {
            background: #fff;
            border-radius: 14px;
            padding: 25px;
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
            .main-content { margin-left: 0; }
            .sidebar { display: none; }
        }
    </style>
</head>
<body>

<?php include '../sidebar.php'; ?>

<main class="main-content">
<div class="container">
    
    <h1>Facturas</h1>

    <!-- CREAR FACTURA -->
    <div class="card">
        <h2>Crear Nueva Factura</h2>
        <input type="date" id="crearFecha">
        <input type="text" id="crearRucCliente" placeholder="RUC del Cliente">
        <input type="text" id="crearRucEmpresa" placeholder="RUC de tu Empresa">
        <button class="btn" onclick="crearFactura()">Crear Factura</button>
        <pre id="resultadoCrear"></pre>
    </div>

    <!-- LISTAR FACTURAS -->
    <div class="card">
        <h2>Listar Facturas</h2>
        <p>Se listarán las facturas de hoy. Usa la búsqueda para encontrar otras.</p>
        <button class="btn" onclick="listarFacturas()">Cargar Facturas de Hoy</button>
        <!-- Botón de prueba rápido para abrir un PDF (usar un código existente o 1 para prueba) -->
        <button class="btn" style="margin-left:8px;" onclick="window.open('?codigo_factura=1', '_blank')">Exportar PDF (Prueba)</button>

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
        <button class="btn" onclick="buscarFactura()">Buscar</button>
        <div id="resultadoBusqueda" style="white-space:pre-wrap; margin-top:8px;"></div>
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
        <button class="btn" onclick="agregarDetalle()">Agregar Servicio</button>
        <pre id="resultadoDetalle"></pre>
    </div>

    <!-- ELIMINAR FACTURA -->
    <div class="card">
        <h2>Eliminar Factura</h2>
        <input type="text" id="eliminarCodigo" placeholder="Código de la factura a eliminar">
        <button class="btn" onclick="eliminarFactura()">Eliminar</button>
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
                            <button class="btn" onclick="verDetalles('${f.codigo_factura}')">Ver Detalles</button>
                            <a href="?codigo_factura=${f.codigo_factura}" target="_blank" class="btn">Exportar PDF</a>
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
            // Si devuelve una factura, mostramos datos y botón para exportar PDF
            if (data && data.codigo_factura) {
                // Mostrar la respuesta formateada y el botón Exportar PDF
                resultadoEl.innerHTML = `
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                    <a class="btn" href="?codigo_factura=${data.codigo_factura}" target="_blank" style="display:inline-block;margin-top:8px;">Exportar PDF</a>
                `;
                verDetalles(data.codigo_factura);
            } else {
                // Mostrar cualquier otra respuesta (errores o array vacío)
                resultadoEl.textContent = JSON.stringify(data, null, 2);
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
    const codigo = document.getElementById("eliminarCodigo").value;
    if (!codigo) {
        alert("Por favor, ingrese el código de la factura a eliminar.");
        return;
    }

    if (confirm(`¿Estás seguro de que deseas eliminar la factura con código ${codigo}?`)) {
        const resultadoEl = document.getElementById("resultadoEliminar");
        const body = {
            codigo_factura: codigo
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
                    <td><button class="btn" onclick="eliminarDetalle('${d.id_factura}', '${codigoFactura}')">Eliminar</button></td>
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
    if (confirm(`¿Estás seguro de que deseas eliminar el detalle con ID ${idDetalle}?`)) {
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
}
</script>

</body>
</html>
