
<?php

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
        if (isset($_GET['ruc_cliente'])) {
            $stmt = $db->prepare("CALL sp_LeerClientePorRUC(:ruc_cliente)");
            $stmt->bindParam(':ruc_cliente', $_GET['ruc_cliente']);
            $stmt->execute();
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($cliente);
        } else {
            $stmt = $db->prepare("CALL sp_ListarClientes()");
            $stmt->execute();
            $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($clientes);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_CrearCliente(:ruc_cliente, :razon_social)");
        $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
        $stmt->bindParam(':razon_social', $data->razon_social);
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(array("message" => "Cliente creado."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo crear el cliente."));
        }
        break;
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_ActualizarCliente(:ruc_cliente, :nueva_razon_social)");
        $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
        $stmt->bindParam(':nueva_razon_social', $data->razon_social);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(array("message" => "Cliente actualizado."));
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "No se pudo actualizar el cliente."));
        }
        break;
    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));
        $stmt = $db->prepare("CALL sp_EliminarClienteCascada(:ruc_cliente)");
        $stmt->bindParam(':ruc_cliente', $data->ruc_cliente); // Asumiendo que el JSON tiene { "ruc_cliente": "..." }
        if ($stmt->execute()) {
            echo json_encode(array("message" => "Cliente eliminado."));
        } else {
            echo json_encode(array("message" => "No se pudo eliminar el cliente."));
        }
        break;
}
?>
