<?php
declare(strict_types=1);

/** Any AI provider can be plugged in by implementing this. */
interface LlmClient
{
    /** Returns the model's reply decoded from JSON. */
    public function generateJson(string $prompt, array $schema): array;
}
