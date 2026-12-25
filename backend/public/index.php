<?php
declare(strict_types=1);

require __DIR__ . '/../src/env.php';
require __DIR__ . '/../src/GeminiClient.php';
require __DIR__ . '/../src/QuizService.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function body(): array
{
    // Requiring JSON stops other websites posting to the API with a plain form
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        throw new InvalidArgumentException('Send JSON');
    }
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : throw new InvalidArgumentException('Invalid JSON');
}

try {
    $env = loadEnv(__DIR__ . '/../.env');
    $db = new PDO($env['DB_DSN'], $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $models = array_values(array_unique(array_filter([
        $env['GEMINI_MODEL'] ?? '',
        $env['GEMINI_FALLBACK_MODEL'] ?? '',
    ])));
    $service = new QuizService(
        new WikipediaRetriever(),
        new QuizGenerator(new GeminiClient($env['GEMINI_API_KEY'], $models), new QuizValidator()),
        new QuizRepository($db),
    );

    $route = $_SERVER['REQUEST_METHOD'] . ' ' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    if ($route === 'POST /api/quizzes') {
        $topic = body()['topic'] ?? null;
        respond(201, $service->create(is_string($topic) ? $topic : ''));
    }
    if (preg_match('#^POST /api/quizzes/(\d+)/attempts$#', $route, $m)) {
        $answers = body()['answers'] ?? null;
        respond(201, $service->submit((int) $m[1], is_array($answers) ? $answers : []));
    }
    if ($route === 'GET /api/attempts') {
        respond(200, ['attempts' => $service->history()]);
    }
    if (preg_match('#^GET /api/attempts/(\d+)$#', $route, $m)) {
        respond(200, $service->review((int) $m[1]));
    }
    respond(404, ['error' => 'Not found']);
} catch (InvalidArgumentException $e) {
    respond(400, ['error' => $e->getMessage()]);
} catch (OutOfBoundsException $e) {
    respond(404, ['error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log((string) $e);
    respond(500, ['error' => 'Database error']);
} catch (RuntimeException $e) {
    error_log((string) $e); // details go to the log, not the user
    respond(503, ['error' => 'Could not generate a quiz. Please try again.']);
} catch (Throwable $e) {
    error_log((string) $e);
    respond(500, ['error' => 'Server error']);
}
