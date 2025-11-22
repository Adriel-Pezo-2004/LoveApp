<?php
/**
 * @OA\PathItem(
 *     path="/api/empresa.php",
 *     @OA\Get(
 *         summary="Listar empresas o buscar una por RUC",
 *         tags={"Empresa"},
 *         @OA\Parameter(
 *             name="ruc_empresa",
 *             in="query",
 *             required=false,
 *             description="RUC de la empresa a buscar. Si se omite, se listan todas las empresas.",
 *             @OA\Schema(type="string", example="20100070001")
 *         ),
 *         @OA\Response(
 *             response=200,
 *             description="Operación exitosa. Devuelve una lista de empresas o una sola empresa.",
 *             @OA\JsonContent(
 *                 oneOf={
 *                     @OA\Schema(type="array", @OA\Items(ref="#/components/schemas/Empresa")),
 *                     @OA\Schema(ref="#/components/schemas/Empresa")
 *                 }
 *             )
 *         ),
 *         @OA\Response(
 *             response=404,
 *             description="Empresa no encontrada."
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Empresa",
 *     title="Empresa",
 *     description="Modelo de datos de la Empresa",
 *     @OA\Property(property="ruc_empresa", type="string", description="RUC de la empresa", example="20100070001"),
 *     @OA\Property(property="nombre_empresa", type="string", description="Nombre o razón social de la empresa", example="Mi Gran Empresa S.A.C.")
 * )
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../config/apitoolkit_bootstrap.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Si viene un parámetro RUC, buscar una empresa específica
    if (isset($_GET['ruc_empresa'])) {
        $stmt = $db->prepare("SELECT * FROM empresa WHERE ruc_empresa = :ruc_empresa");
        $stmt->bindParam(':ruc_empresa', $_GET['ruc_empresa']);
        $stmt->execute();
        $empresa = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($empresa) {
            echo json_encode($empresa);
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "Empresa no encontrada."));
        }
    } else {
        // Si no hay parámetro, listar todas las empresas
        $stmt = $db->prepare("SELECT * FROM empresa ORDER BY nombre_empresa");
        $stmt->execute();
        $empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($empresas);
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(array("message" => "Método no permitido."));
}
?>
