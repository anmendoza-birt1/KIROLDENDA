<?php

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/config/config.php';

use Core\Router;
use App\Controllers\PrendaController;

$router = new Router();

$url = $_SERVER['QUERY_STRING'];

$router->add('/public/prenda/get', array(
    'controller'=>PrendaController::class,
    'action'=>'getAllPrendas'
    )
);

$router->add('/public/prenda/get/{id}', array(
    'controller'=>PrendaController::class,
    'action'=>'getPrendaById'
    )
);

$router->add('/public/prenda/create', array(
    'controller'=>PrendaController::class,
    'action'=>'createPrenda'
    )
);

$router->add('/public/prenda/update/{id}', array(
    'controller'=>PrendaController::class,
    'action'=>'updatePrenda'
    )
);

$router->add('/public/prenda/delete/{id}', array(
    'controller'=>PrendaController::class,
    'action'=>'deletePrenda'
    )
);

$urlParams = explode('/', $url);

$urlArray = array(
    'HTTP'=>$_SERVER['REQUEST_METHOD'],
    'path'=>$url,
    'controller'=> '',
    'action'=> '',
    'params'=> ''
);

if(!empty($urlParams[2])){
    $urlArray['controller'] = ucwords($urlParams[2]);
    if(!empty($urlParams[3])){
       $urlArray['action'] = $urlParams[3];
       if(!empty($urlParams[4])){
        $urlArray['params'] = $urlParams[4];
       }
    }
    else {
        $urlArray['action'] = 'index';
    }

}else{
     $urlArray['controller'] = 'Home';
     $urlArray['action'] = 'index';
}

if ($router->matchRoutes($urlArray)) {
    $method = $_SERVER['REQUEST_METHOD'];

    $params = [];

    if ($method === 'GET') {
        $params[]=intval($urlArray['params']) ?? null;

    } elseif ($method === 'POST') {
        $json = file_get_contents('php://input');
        $params[]=json_decode($json, true);
        
    } elseif ($method === 'DELETE') {
        $params[]=intval($urlArray['params']) ?? null;

    } elseif ($method === 'PUT') {
        $id = intval($urlArray['params']) ?? null;
        $json = file_get_contents('php://input');
        $params[] = $id;
        $params[] = json_decode($json, true); 
    }

    $controller = $router->getParams()['controller'];
    $action = $router->getParams()['action'];
    $controller = new $controller();

    if (method_exists($controller, $action)) {
        $response = call_user_func_array([$controller, $action], $params);

        if (is_array($response) && isset($response['status'])) {
            http_response_code($response['status']);
            header('Content-Type: application/json; charset=utf-8');
            if ($response['body'] !== null) {
                echo json_encode($response['body'], JSON_UNESCAPED_UNICODE);
            }
        }
    } else {
        echo "El método no existe";
    }
}
else {
    sendNotFound();
}

function sendNotFound(string $message = 'Ruta no encontrada.'): void
{
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}