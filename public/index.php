<?php

declare(strict_types=1);

use App\Controllers\JobController;
use App\Controllers\SubscriptionController;
use App\Infrastructure\Adapters\ExtraSourceJobAdapter;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Mail\LogMailer;
use App\Infrastructure\Mail\MailtrapMailer;
use App\Infrastructure\Providers\InternalJobProvider;
use App\Infrastructure\Repositories\SqliteJobRepository;
use App\Infrastructure\Repositories\SqliteSubscriptionRepository;
use App\Router;
use App\Services\JobAlertService;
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
$subscriptionRepository = new SqliteSubscriptionRepository($dbConnection->getPdo());

$internalProvider = new InternalJobProvider($jobRepository);
$httpClient = new CurlHttpClient();
$extraSourceAdapter = new ExtraSourceJobAdapter($httpClient);

$searchJobService = new SearchJobService([
    $internalProvider,
    $extraSourceAdapter,
]);

// Helper function to resolve environment variables with .env file fallback
$getEnvConfig = function (string $key, string $default = ''): string {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }

    static $envVars = null;
    if ($envVars === null) {
        $envVars = [];
        $envPath = __DIR__ . '/../.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    [$k, $v] = explode('=', $line, 2);
                    $envVars[trim($k)] = trim(trim($v), " \"'");
                }
            }
        }
    }
    return $envVars[$key] ?? $default;
};

// Determine mailer driver (Mailtrap API vs Log Mailer)
$mailerDriver = strtolower($getEnvConfig('MAILER_DRIVER', 'log'));
$mailtrapToken = $getEnvConfig('MAILTRAP_API_TOKEN', '');
$inboxId = $getEnvConfig('MAILTRAP_INBOX_ID', '');
$fromEmail = $getEnvConfig('MAIL_FROM_EMAIL', 'alerts@jobberwocky.com');
$fromName = $getEnvConfig('MAIL_FROM_NAME', 'Jobberwocky Job Alerts');

if ($mailerDriver === 'mailtrap' && $mailtrapToken !== '' && $mailtrapToken !== 'your_mailtrap_api_token_here') {
    $mailer = new MailtrapMailer($httpClient, $mailtrapToken, $inboxId, $fromEmail, $fromName);
} else {
    $mailer = new LogMailer();
}



$jobAlertService = new JobAlertService($subscriptionRepository, $mailer);

$jobController = new JobController($jobRepository, $searchJobService, $jobAlertService);
$subscriptionController = new SubscriptionController($subscriptionRepository);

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

// Subscription routes
$router->post('/subscriptions', [$subscriptionController, 'create']);

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($requestMethod, $requestUri);

