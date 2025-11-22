<?php
/**
 * @OA\PathItem(
 *     path="/api/login.php",
 *     @OA\Post(
 *         summary="Iniciar sesión para una empresa",
 *         tags={"Autenticación"},
 *         @OA\RequestBody(
 *             required=true,
 *             description="Credenciales para iniciar sesión",
 *             @OA\JsonContent(
 *                 required={"nombre_empresa"},
 *                 @OA\Property(property="nombre_empresa", type="string", example="Mi Gran Empresa S.A.C.")
 *             )
 *         ),
 *         @OA\Response(
 *             response=200,
 *             description="Login exitoso, devuelve un token JWT.",
 *             @OA\JsonContent(
 *                 @OA\Property(property="message", type="string", example="Login exitoso."),
 *                 @OA\Property(property="jwt", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...")
 *             )
 *         ),
 *         @OA\Response(
 *             response=401,
 *             description="Login fallido. Credenciales incorrectas."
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
require "../vendor/autoload.php";
use \Firebase\JWT\JWT;

try {
    $database = new Database();
    $db = $database->getConnection();

    $data = json_decode(file_get_contents("php://input"));

    // Valida que el JSON es válido y los datos necesarios fueron enviados
    if (json_last_error() !== JSON_ERROR_NONE || !$data) {
        http_response_code(400);
        echo json_encode(array("message" => "Error en el formato de los datos enviados (JSON inválido)."));
        exit();
    }

    if (empty($data->nombre_empresa)) {
        http_response_code(400);
        echo json_encode(array("message" => "Datos incompletos. Se requiere nombre_empresa."));
        exit();
    }

    // Cambiado: Ahora se busca por nombre_empresa en lugar de ruc_empresa.
    $query = "SELECT ruc_empresa, nombre_empresa FROM empresa WHERE nombre_empresa = :nombre_empresa LIMIT 0,1";

    $stmt = $db->prepare($query);
    // Cambiado: Se enlaza el parámetro :nombre_empresa.
    $stmt->bindParam(':nombre_empresa', $data->nombre_empresa);
    $stmt->execute();

    $num = $stmt->rowCount();

    if ($num > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Si la empresa existe, el login es exitoso.
        if ($row) {
            $secret_key = "_MiClaveSuperSecretaParaJWT_2025_";
            $issuer_claim = "localhost"; // El emisor del token
            $audience_claim = "THE_AUDIENCE";
            $issuedat_claim = time(); // Hora de emisión
            $notbefore_claim = $issuedat_claim; // Token válido desde ahora
            $expire_claim = $issuedat_claim + 3600; // Expira en 1 hora

            $token = array(
                "iss" => $issuer_claim, "aud" => $audience_claim, "iat" => $issuedat_claim, "nbf" => $notbefore_claim, "exp" => $expire_claim,
                "data" => array("ruc_empresa" => $row['ruc_empresa'], "nombre_empresa" => $row['nombre_empresa'])
            );

            $jwt = JWT::encode($token, $secret_key, 'HS256');
            http_response_code(200);
            echo json_encode(array("message" => "Login exitoso.", "jwt" => $jwt));
        } else {
            http_response_code(401);
            echo json_encode(array("message" => "Login fallido. La empresa no existe."));
        }
    } else {
        http_response_code(401);
        echo json_encode(array("message" => "Login fallido. La empresa no existe."));
    }
} catch (Exception $e) {
    // Captura cualquier error (incluyendo el de la conexión a la BD) y devuelve una respuesta JSON
    http_response_code(500);
    echo json_encode(array("message" => "Error interno del servidor.", "error" => $e->getMessage()));
}
?>