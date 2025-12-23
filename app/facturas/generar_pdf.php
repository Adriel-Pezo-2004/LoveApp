<?php
require_once('../../vendor/autoload.php');
include_once '../../config/database.php';

// --- OBTENER DATOS ---
if (!isset($_GET['codigo_factura'])) {
    die("Error: No se especificó el código de la factura.");
}
$codigo_factura = $_GET['codigo_factura'];

$database = new Database();
$db = $database->getConnection();

// Obtener cabecera de la factura
$stmt = $db->prepare("CALL sp_LeerFacturaCompleta(:codigo_factura)");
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

// --- CLASE PDF PERSONALIZADA ---
class FacturaPDF extends TCPDF {
    private $datosEmpresa;

    public function setDatosEmpresa($datos) {
        $this->datosEmpresa = $datos;
    }

    public function Header() {
        // Logo (opcional, si tienes la imagen)
        // $this->Image('path/to/logo.png', 10, 10, 30);

        // Título de la empresa
        $this->SetFont('helvetica', 'B', 16);
        $this->SetXY(15, 15);
        $this->Cell(0, 10, $this->datosEmpresa['nombre_empresa'], 0, 1, 'L');

        // Datos de la empresa
        $this->SetFont('helvetica', '', 8);
        $this->Cell(0, 5, 'Dirección: ' . $this->datosEmpresa['direccion_empresa'], 0, 1, 'L');
        $this->Cell(0, 5, 'RUC: ' . $this->datosEmpresa['ruc_empresa'], 0, 1, 'L');

        // Caja de Factura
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

// --- CREACIÓN DEL DOCUMENTO PDF ---
$pdf = new FacturaPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Establecer información del documento
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('LoveApp');
$pdf->SetTitle('Factura ' . $factura['serie_folio']);

// Datos para el header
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

// --- DATOS DEL CLIENTE Y FACTURA ---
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

// --- TABLA DE DETALLES ---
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

// --- TOTALES ---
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

// --- IMPORTE EN LETRAS ---
// Esta es una función básica. Para una solución completa, se necesitaría una librería o una función más compleja.
function convertirNumeroLetra($numero) {
    // Implementación simple, se puede mejorar.
    return "IMPORTE EN LETRAS (PENDIENTE)";
}
$pdf->SetFont('helvetica', '', 8);
$pdf->Cell(0, 8, 'IMPORTE EN LETRAS: ' . convertirNumeroLetra($total), 'T', 1, 'L');


// --- QR y Representación Impresa ---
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


// --- SALIDA DEL PDF ---
$pdf->Output('factura-' . $factura['serie_folio'] . '.pdf', 'I');

?>
```
