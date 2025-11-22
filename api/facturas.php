<?php
/**
 * @OA\Schema(
 *     schema="Factura",
 *     title="Factura",
 *     description="Modelo de datos de la cabecera de una factura.",
 *     @OA\Property(property="codigo_factura", type="integer", description="ID único de la factura.", example=101),
 *     @OA\Property(property="fecha", type="string", format="date", description="Fecha de emisión de la factura.", example="2025-10-26"),
 *     @OA\Property(property="ruc_cliente", type="string", description="RUC del cliente asociado.", example="20554433221"),
 *     @OA\Property(property="ruc_empresa", type="string", description="RUC de la empresa que emite.", example="20100070001")
 * )
 *
 * @OA\Schema(
 *     schema="DetalleFactura",
 *     title="Detalle de Factura",
 *     description="Modelo de datos para un ítem dentro de una factura.",
 *     @OA\Property(property="id_factura", type="string", description="ID único del detalle (línea de factura).", example="DET001"),
 *     @OA\Property(property="codigo_factura", type="integer", description="ID de la factura a la que pertenece.", example=101),
 *     @OA\Property(property="codigo_servicio", type="string", description="Código del servicio facturado.", example="SER001"),
 *     @OA\Property(property="cantidad", type="integer", description="Cantidad del servicio.", example=2),
 *     @OA\Property(property="costo_total", type="number", format="float", description="Costo total para esta línea (calculado).", example=300.00)
 * )
 *
 * @OA\Schema(
 *     schema="FacturaCompleta",
 *     description="Representación completa de una factura con nombres.",
 *     allOf={@OA\Schema(ref="#/components/schemas/Factura")},
 *     @OA\Property(property="razon_social", type="string", description="Razón social del cliente."),
 *     @OA\Property(property="nombre_empresa", type="string", description="Nombre de la empresa emisora.")
 * )
 *
 * @OA\Schema(
 *     schema="DetalleFacturaCompleto",
 *     description="Representación completa de un detalle de factura con nombres.",
 *     allOf={@OA\Schema(ref="#/components/schemas/DetalleFactura")},
 *     @OA\Property(property="nombre_servicio", type="string", description="Nombre del servicio."),
 *     @OA\Property(property="precio_unitario", type="number", format="float", description="Precio por unidad del servicio.")
 * )
 */

/**
 * @OA\PathItem(
 *     path="/api/facturas.php",
 *     @OA\Get(
 *         summary="Listar facturas o buscar una por código o cliente",
 *         tags={"Facturas"},
 *         @OA\Parameter(
 *             name="codigo_factura",
 *             in="query",
 *             required=false,
 *             description="Código de la factura a buscar.",
 *             @OA\Schema(type="integer")
 *         ),
 *         @OA\Parameter(
 *             name="ruc_cliente",
 *             in="query",
 *             required=false,
 *             description="RUC del cliente para listar todas sus facturas.",
 *             @OA\Schema(type="string")
 *         ),
 *         @OA\Response(
 *             response=200,
 *             description="Operación exitosa. Devuelve una o varias facturas.",
 *             @OA\JsonContent(
 *                 oneOf={
 *                     @OA\Schema(ref="#/components/schemas/FacturaCompleta"),
 *                     @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/Factura"))
 *                 }
 *             )
 *         ),
 *         @OA\Response(response=404, description="Factura no encontrada.")
 *     ),
 *     @OA\Post(
 *         summary="Crear una nueva factura (cabecera)",
 *         tags={"Facturas"},
 *         @OA\RequestBody(
 *             required=true,
 *             description="Datos para crear la cabecera de la factura.",
 *             @OA\JsonContent(
 *                 required={"fecha", "ruc_cliente", "ruc_empresa"},
 *                 @OA\Property(property="fecha", type="string", format="date", example="2025-10-26"),
 *                 @OA\Property(property="ruc_cliente", type="string", example="20554433221"),
 *                 @OA\Property(property="ruc_empresa", type="string", example="20100070001")
 *             )
 *         ),
 *         @OA\Response(
 *             response=201,
 *             description="Factura creada. Devuelve el código de la nueva factura.",
 *             @OA\JsonContent(
 *                 @OA\Property(property="message", type="string"),
 *                 @OA\Property(property="codigo_factura", type="integer")
 *             )
 *         ),
 *         @OA\Response(response=500, description="Error al crear la factura.")
 *     ),
 *     @OA\Delete(
 *         summary="Eliminar una factura y todos sus detalles",
 *         tags={"Facturas"},
 *         @OA\RequestBody(
 *             required=true,
 *             @OA\JsonContent(
 *                 required={"codigo_factura"},
 *                 @OA\Property(property="codigo_factura", type="integer", example=102)
 *             )
 *         ),
 *         @OA\Response(response=200, description="Factura eliminada."),
 *         @OA\Response(response=500, description="Error al eliminar la factura.")
 *     )
 * )
 */

/**
 * @OA\PathItem(
 *     path="/api/facturas.php?detalle=true",
 *     @OA\Post(
 *         summary="Agregar un detalle a una factura existente",
 *         tags={"Detalles de Factura"},
 *         @OA\RequestBody(
 *             required=true,
 *             description="Datos del detalle a agregar.",
 *             @OA\JsonContent(ref="#/components/schemas/DetalleFactura")
 *         ),
 *         @OA\Response(response=201, description="Detalle agregado."),
 *         @OA\Response(response=500, description="Error al agregar el detalle.")
 *     ),
 *     @OA\Put(
 *         summary="Actualizar la cantidad de un detalle de factura",
 *         tags={"Detalles de Factura"},
 *         @OA\RequestBody(
 *             required=true,
 *             @OA\JsonContent(
 *                 required={"id_factura", "nueva_cantidad"},
 *                 @OA\Property(property="id_factura", type="string", example="DET001"),
 *                 @OA\Property(property="nueva_cantidad", type="integer", example=5)
 *             )
 *         ),
 *         @OA\Response(response=200, description="Detalle actualizado."),
 *         @OA\Response(response=500, description="Error al actualizar el detalle.")
 *     ),
 *     @OA\Delete(
 *         summary="Eliminar un detalle de una factura",
 *         tags={"Detalles de Factura"},
 *         @OA\RequestBody(
 *             required=true,
 *             @OA\JsonContent(
 *                 required={"id_factura"},
 *                 @OA\Property(property="id_factura", type="string", example="DET001")
 *             )
 *         ),
 *         @OA\Response(response=200, description="Detalle eliminado."),
 *         @OA\Response(response=500, description="Error al eliminar el detalle.")
 *     )
 * )
 *
 * @OA\PathItem(
 *     path="/api/facturas.php?detalles_factura={codigo_factura}",
 *     @OA\Get(
 *         summary="Obtener todos los detalles de una factura específica",
 *         tags={"Detalles de Factura"},
 *         @OA\Parameter(
 *             name="detalles_factura",
 *             in="path",
 *             required=true,
 *             description="El código de la factura para la cual se quieren obtener los detalles.",
 *             @OA\Schema(type="integer")
 *         ),
 *         @OA\Response(
 *             response=200,
 *             description="Lista de detalles de la factura.",
 *             @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/DetalleFacturaCompleto"))
 *         )
 *     )
 * )
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../config/apitoolkit_bootstrap.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if (isset($_GET['detalles_factura'])) {
    $stmt = $db->prepare("CALL sp_LeerDetallesPorFactura(:codigo_factura)");
    http_response_code(200);
    $stmt->bindParam(':codigo_factura', $_GET['detalles_factura']);
    $stmt->execute();
    $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($detalles);
    return;
}

if (isset($_GET['detalle'])) {
    $data = json_decode(file_get_contents("php://input"));
    switch ($method) {
        case 'POST':
            $stmt = $db->prepare("CALL sp_AgregarDetalleFactura(:id_factura, :codigo_factura, :codigo_servicio, :cantidad)");
            $stmt->bindParam(':id_factura', $data->id_factura);
            $stmt->bindParam(':codigo_factura', $data->codigo_factura);
            $stmt->bindParam(':codigo_servicio', $data->codigo_servicio);
            $stmt->bindParam(':cantidad', $data->cantidad);
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Detalle de factura agregado."));
            } else {
                http_response_code(500);
                echo json_encode(array("message" => "No se pudo agregar el detalle de la factura."));
            }
            break;
        case 'PUT':
            $stmt = $db->prepare("CALL sp_ActualizarDetalleCantidad(:id_factura, :nueva_cantidad)");
            $stmt->bindParam(':id_factura', $data->id_factura);
            $stmt->bindParam(':nueva_cantidad', $data->cantidad); // Corregido: el SP espera nueva_cantidad, pero el JSON probablemente envíe 'cantidad'
            if ($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "Detalle de factura actualizado."));
            } else {
                http_response_code(500);
                echo json_encode(array("message" => "No se pudo actualizar el detalle de la factura."));
            }
            break;
        case 'DELETE':
            $stmt = $db->prepare("CALL sp_EliminarDetalleFactura(:id_factura)");
            $stmt->bindParam(':id_factura', $data->id_factura);
            if ($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "Detalle de factura eliminado."));
            } else {
                http_response_code(500);
                echo json_encode(array("message" => "No se pudo eliminar el detalle de la factura."));
            }
            break;
    }
    return;
}


switch ($method) {
    case 'GET':
        if (isset($_GET['codigo_factura'])) {
            $stmt = $db->prepare("CALL sp_LeerFacturaPorCodigo(:codigo_factura)");
            $stmt->bindParam(':codigo_factura', $_GET['codigo_factura']);
            $stmt->execute();
            $factura = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($factura) {
                http_response_code(200);
                echo json_encode($factura);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Factura no encontrada."]);
            }
        } else if (isset($_GET['ruc_cliente'])) {
            $stmt = $db->prepare("CALL sp_ListarFacturasPorCliente(:ruc_cliente)");
            $stmt->bindParam(':ruc_cliente', $_GET['ruc_cliente']);
            $stmt->execute();
            $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode($facturas);
        } else {
            $stmt = $db->prepare("CALL sp_ListarFacturasPorRangoFechas(:fecha_inicio, :fecha_fin)");
            $today = date('Y-m-d');
            http_response_code(200);
            $stmt->bindParam(':fecha_inicio', $today);
            $stmt->bindParam(':fecha_fin', $today);
            $stmt->execute();
            $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($facturas);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_CrearFactura(:fecha, :ruc_cliente, :ruc_empresa, @codigo_factura)");
        $stmt->bindParam(':fecha', $data->fecha);
        $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
        $stmt->bindParam(':ruc_empresa', $data->ruc_empresa);
        if ($stmt->execute()) {
            $stmt->closeCursor();
            $row = $db->query("SELECT @codigo_factura as codigo_factura")->fetch(PDO::FETCH_ASSOC);
            http_response_code(201);
            if ($row) {
                echo json_encode(array("message" => "Factura creada.", "codigo_factura" => $row['codigo_factura']));
            } else {
                // Aún así fue exitoso, pero no se pudo recuperar el ID.
                echo json_encode(array("message" => "Factura creada, pero no se pudo obtener el código."));
            }
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo crear la factura."));
        }
        break;
    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_EliminarFacturaCascada(:codigo_factura)");
        $stmt->bindParam(':codigo_factura', $data->codigo_factura);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Factura eliminada."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo eliminar la factura."));
        }
        break;
}
?>