<?php
declare(strict_types=1);

use App\Api;
use App\Cors;
use App\CovertypeModel;
use App\Database;
use App\HttpMlClient;
use App\RecordRepository;
use App\Request;

require __DIR__ . '/../vendor/autoload.php';

ini_set('memory_limit', '512M');   // forest.json (~7 MB) decodes to ~100 MB of PHP arrays

$cors = Cors::fromEnv((string) (getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:3000'));
$origin = $_SERVER['HTTP_ORIGIN'] ?? null;
foreach ($cors->headersFor($origin) as $name => $value) {
    header("$name: $value");
}
header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$db = Database::connect((string) (getenv('DB_PATH') ?: __DIR__ . '/../storage/app.sqlite'));
$mlUrl = getenv('ML_SERVICE_URL');
$api = new Api(
    $db,
    new CovertypeModel((string) (getenv('MODEL_DIR') ?: __DIR__ . '/../models')),   // primary: native PHP inference
    new RecordRepository((string) (getenv('DATASET_PATH') ?: __DIR__ . '/../../dataset/covertype_sample.csv')),
    $mlUrl ? new HttpMlClient($mlUrl) : null                                         // optional Flask reference
);

[$status, $body] = $api->router()->dispatch(Request::fromGlobals());
http_response_code($status);
echo json_encode($body, JSON_UNESCAPED_SLASHES);
