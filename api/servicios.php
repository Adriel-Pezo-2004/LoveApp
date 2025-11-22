<?php
/**
 * @OA\Schema(
 *     schema="Servicio",
 *     title="Servicio",
 *     description="Modelo de datos de un servicio.",
 *     @OA\Property(property="codigo_servicio", type="string", description="ID único del servicio.", example="SER001"),
 *     @OA\Property(property="nombre_servicio", type="string", description="Nombre del servicio.", example="Desarrollo Web"),
 *     @OA\Property(property="descripcion_servicio", type="string", description="Descripción detallada del servicio.", example="Creación de página web corporativa."),
 *     @OA\Property(property="precio", type="number", format="float", description="Precio unitario del servicio.", example=1500.00),
 *     @OA\Property(property="categoria", type="string", description="Categoría del servicio.", example="Tecnología")
 * )
 */

/**
 * @OA\PathItem(
 *     path="/api/servicios.php",
 *     @OA\Get(
 *         summary="Listar servicios o buscar uno por código",
 *         tags={"Servicios"},
 *         @OA\Parameter(
 *             name="codigo_servicio",
 *             in="query",
 *             required=false,
 *             description="Código del servicio a buscar. Si se omite, se listan todos.",
 *             @OA\Schema(type="string")
 *         ),
 *         @OA\Response(
 *             response=200,
 *             description="Operación exitosa.",
 *             @OA\JsonContent(
 *                 oneOf={
 *                     @OA\Schema(ref="#/components/schemas/Servicio"),
 *                     @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/Servicio"))
 *                 }
 *             )
 *         ),
 *         @OA\Response(response=404, description="Servicio no encontrado.")
 *     ),
 *     @OA\Post(
 *         summary="Crear un nuevo servicio",
 *         tags={"Servicios"},
 *         @OA\RequestBody(
 *             required=true,
 *             description="Datos del servicio a crear.",
 *             @OA\JsonContent(ref="#/components/schemas/Servicio")
 *         ),
 *         @OA\Response(response=201, description="Servicio creado exitosamente."),
 *         @OA\Response(response=500, description="Error al crear el servicio.")
 *     ),
 *     @OA\Put(
 *         summary="Actualizar el precio de un servicio",
 *         tags={"Servicios"},
 *         @OA\RequestBody(
 *             required=true,
 *             @OA\JsonContent(
 *                 required={"codigo_servicio", "precio"},
 *                 @OA\Property(property="codigo_servicio", type="string", example="SER001"),
 *                 @OA\Property(property="precio", type="number", format="float", example=1650.50)
 *             )
 *         ),
 *         @OA\Response(response=200, description="Servicio actualizado."),
 *         @OA\Response(response=500, description="Error al actualizar el servicio.")
 *     ),
 *     @OA\Delete(
 *         summary="Eliminar un servicio",
 *         tags={"Servicios"},
 *         @OA\RequestBody(
 *             required=true,
 *             @OA\JsonContent(
 *                 required={"codigo_servicio"},
 *                 @OA\Property(property="codigo_servicio", type="string", example="SER001")
 *             )
 *         ),
 *         @OA\Response(response=200, description="Servicio eliminado."),
 *         @OA\Response(response=500, description="Error al eliminar el servicio.")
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

switch ($method) {
    case 'GET':
        if (isset($_GET['codigo_servicio'])) {
            $stmt = $db->prepare("CALL sp_LeerServicioPorCodigo(:codigo_servicio)");
            $stmt->bindParam(':codigo_servicio', $_GET['codigo_servicio']);
            $stmt->execute();
            $servicio = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($servicio) {
                http_response_code(200);
                echo json_encode($servicio);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Servicio no encontrado."]);
            }
        } else {
            $stmt = $db->prepare("CALL sp_ListarServicios()");
            $stmt->execute();
            $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode($servicios);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_CrearServicio(:codigo_servicio, :nombre_servicio, :descripcion_servicio, :precio, :categoria)");
        $stmt->bindParam(':codigo_servicio', $data->codigo_servicio);
        $stmt->bindParam(':nombre_servicio', $data->nombre_servicio);
        $stmt->bindParam(':descripcion_servicio', $data->descripcion_servicio);
        $stmt->bindParam(':precio', $data->precio);
        $stmt->bindParam(':categoria', $data->categoria);
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(array("message" => "Servicio creado."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo crear el servicio."));
        }
        break;
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_ActualizarServicioPrecio(:codigo_servicio, :nuevo_precio)");
        $stmt->bindParam(':codigo_servicio', $data->codigo_servicio);
        $stmt->bindParam(':nuevo_precio', $data->precio);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Servicio actualizado."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo actualizar el servicio."));
        }
        break;
    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_EliminarServicioCascada(:codigo_servicio)");
        $stmt->bindParam(':codigo_servicio', $data->codigo_servicio); // Asumiendo que el JSON tiene { "codigo_servicio": "..." }
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Servicio eliminado."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo eliminar el servicio."));
        }
        break;
}
?>