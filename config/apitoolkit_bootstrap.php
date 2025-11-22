<?php

use APIToolkit\Slim\APIToolkit;
use Psr\Http\Message\ServerRequestFactory;

// Cargar el autoloader de Composer
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Inicializa y configura APItoolkit para monitorear la solicitud actual.
 *
 * @return APIToolkit|null La instancia del cliente de APItoolkit o null si la clave no está configurada.
 */
function init_apitoolkit() {
    // Reemplaza 'TU_API_KEY_DE_APITOOLKIT' con la clave que obtuviste del dashboard de apitoolkit.io
    $apiKey = getenv('APITOOLKIT_API_KEY') ?: 'TU_API_KEY_DE_APITOOLKIT';

    if (!$apiKey || $apiKey === 'TU_API_KEY_DE_APITOOLKIT') {
        // No hacer nada si la clave de API no está configurada.
        return null;
    }

    // Creamos un objeto de solicitud PSR-7 a partir de las variables globales de PHP.
    $request = ServerRequestFactory::createFromGlobals();

    // Inicializamos el cliente de APItoolkit.
    $client = new APIToolkit($apiKey);

    // Registramos una función que se ejecutará al final del script para enviar los datos de la solicitud.
    register_shutdown_function([$client, 'send'], $request);

    return $client;
}

// Inicializamos el monitoreo para la solicitud actual.
$apitoolkitClient = init_apitoolkit();