<?php

declare(strict_types=1);

use App\Controllers\JobController;
use App\Infrastructure\Adapters\ExtraSourceJobAdapter;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Providers\InternalJobProvider;
use App\Infrastructure\Repositories\SqliteJobRepository;
use App\Router;
use App\Services\SearchJobService;

// Enable CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Serve static files directly when using built-in PHP web server
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve Swagger UI at /docs or /docs/
if ($uri === '/docs' || $uri === '/docs/') {
    require __DIR__ . '/docs/index.html';
    exit;
}

if ($uri === '/openapi.yaml') {
    $openapiFile = __DIR__ . '/openapi.yaml';
    if (!file_exists($openapiFile)) {
        $openapiFile = __DIR__ . '/../docs/openapi.yaml';
    }
    if (file_exists($openapiFile)) {
        header('Content-Type: text/yaml; charset=utf-8');
        readfile($openapiFile);
        exit;
    }
}

if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Require Composer Autoloader
$autoloader = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloader)) {
    require_once $autoloader;
} else {
    spl_autoload_register(function ($class) {
        $prefix = 'App\\';
        $base_dir = __DIR__ . '/../src/';
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    });
}

// Initialize persistence, providers & controllers
$dbConnection = new DatabaseConnection();
$jobRepository = new SqliteJobRepository($dbConnection->getPdo());

$internalProvider = new InternalJobProvider($jobRepository);
$httpClient = new CurlHttpClient();
$extraSourceAdapter = new ExtraSourceJobAdapter($httpClient);

$searchJobService = new SearchJobService([
    $internalProvider,
    $extraSourceAdapter,
]);

$jobController = new JobController($jobRepository, $searchJobService);

$router = new Router();

// Base routes
$router->get('/', function () {
    Router::sendJson([
        'name' => 'Jobberwocky API',
        'version' => '1.0.0',
        'documentation' => '/docs',
        'status' => 'online'
    ]);
});

$router->get('/health', function () {
    Router::sendJson([
        'status' => 'healthy',
        'timestamp' => date('Y-m-d\TH:i:sP')
    ]);
});

// Job routes
$router->post('/jobs', [$jobController, 'create']);
$router->get('/jobs', [$jobController, 'search']);

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($requestMethod, $requestUri);
