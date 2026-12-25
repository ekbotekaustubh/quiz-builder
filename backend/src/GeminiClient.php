<?php
declare(strict_types=1);

require_once __DIR__ . '/LlmClient.php';

final class GeminiClient implements LlmClient
{
    /** @param string[] $models tried in order */
    public function __construct(
        private readonly string $apiKey,
        private readonly array $models,
    ) {}

    public function generateJson(string $prompt, array $schema): array
    {
        $lastError = 'no model configured';

        foreach ($this->models as $model) {
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                [$status, $body] = $this->post($model, $prompt, $schema);

                if ($status === 200) {
                    return $this->decode($body);
                }
                $lastError = "$model returned HTTP $status";

                // 0 = network error, 429 = rate limit, 5xx = server trouble
                $temporary = $status === 0 || $status === 429 || $status >= 500;
                if (!$temporary) {
                    throw new RuntimeException("$lastError: $body"); // retrying won't help
                }
                if ($attempt === 1) {
                    sleep(2);
                }
            }
        }
        throw new RuntimeException("AI service unavailable ($lastError)");
    }

    /** @return array{0:int,1:string} HTTP status and raw body */
    private function post(string $model, string $prompt, array $schema): array
    {
        $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "x-goog-api-key: {$this->apiKey}",
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $schema,
                ],
            ], JSON_THROW_ON_ERROR),
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return [$status, $body === false ? curl_error($ch) : $body];
    }

    private function decode(string $body): array
    {
        $response = json_decode($body, true);
        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;
        $data = is_string($text) ? json_decode($text, true) : null;

        if (!is_array($data)) {
            throw new UnexpectedValueException('Model did not return valid JSON');
        }
        return $data;
    }
}
