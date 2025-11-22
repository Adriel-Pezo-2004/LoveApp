<?php
/**
 * @OA\PathItem(
 *     path="/api/register.php",
 *     @OA\Post(
 *         summary="Registrar una nueva empresa",
 *         tags={"Autenticación"},
 *         @OA\RequestBody(
 *             required=true,
 *             description="Datos para registrar una nueva empresa",
 *             @OA\JsonContent(
 *                 required={"ruc_empresa", "nombre_empresa", "password"},
 *                 @OA\Property(property="ruc_empresa", type="string", example="20100070002"),
 *                 @OA\Property(property="nombre_empresa", type="string", example="Mi Nueva Empresa S.A.C."),
 *                 @OA\Property(property="password", type="string", format="password", example="micontraseña123")
 *             )
 *         ),
 *         @OA\Response(
 *             response=201,
 *             description="Empresa registrada exitosamente."
 *         ),
 *         @OA\Response(
 *             response=400,
 *             description="Datos de entrada inválidos."
 *         ),
 *         @OA\Response(
 *             response=500,
 *             description="Error al registrar la empresa."
 *         )
 *     )
 * )
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (
    !empty($data->ruc_empresa) &&
    !empty($data->nombre_empresa) &&
    !empty($data->password)
) {
    $query = "INSERT INTO empresa (ruc_empresa, nombre_empresa, password) VALUES (:ruc_empresa, :nombre_empresa, :password)";

    $stmt = $db->prepare($query);

    // Hashear la contraseña para almacenamiento seguro
    $password_hash = password_hash($data->password, PASSWORD_BCRYPT);

    $stmt->bindParam(':ruc_empresa', $data->ruc_empresa);
    $stmt->bindParam(':nombre_empresa', $data->nombre_empresa);
    $stmt->bindParam(':password', $password_hash);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array("message" => "Empresa registrada exitosamente."));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "No se pudo registrar la empresa."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "No se pudo registrar la empresa. Datos incompletos."));
}
?>