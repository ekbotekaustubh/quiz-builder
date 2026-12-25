<?php
declare(strict_types=1);

require __DIR__ . '/../src/env.php';
require __DIR__ . '/../src/GeminiClient.php';
require __DIR__ . '/../src/QuizGenerator.php';

$env = loadEnv(__DIR__ . '/../.env');
$models = array_values(array_unique(array_filter([
    $env['GEMINI_MODEL'] ?? '',
    $env['GEMINI_FALLBACK_MODEL'] ?? '',
])));

$generator = new QuizGenerator(new GeminiClient($env['GEMINI_API_KEY'], $models), new QuizValidator());

echo json_encode(
    $generator->generate($argv[1] ?? 'Photosynthesis'),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
), PHP_EOL;
