<?php
declare(strict_types=1);

/** Model output is untrusted input, so check all of it. */
final class QuizValidator
{
    public const QUESTION_COUNT = 5;
    public const LETTERS = ['A', 'B', 'C', 'D'];

    public function validate(array $data): array
    {
        $questions = $data['questions'] ?? null;
        if (!is_array($questions) || count($questions) !== self::QUESTION_COUNT) {
            throw new UnexpectedValueException('Expected exactly 5 questions');
        }

        foreach ($questions as $q) {
            if (!is_array($q) || !$this->isText($q['question'] ?? null) || !$this->isText($q['explanation'] ?? null)) {
                throw new UnexpectedValueException('Question or explanation is missing');
            }
            $options = $q['options'] ?? null;
            if (!is_array($options) || !array_is_list($options) || count($options) !== 4
                || count(array_filter($options, $this->isText(...))) !== 4
                || count(array_unique(array_map(fn ($o) => mb_strtolower(trim($o)), $options))) !== 4) {
                throw new UnexpectedValueException('Each question needs 4 different options');
            }
            if (!in_array($q['correct_option'] ?? null, self::LETTERS, true)) {
                throw new UnexpectedValueException('Correct option must be A, B, C or D');
            }
        }
        return array_values($questions);
    }

    private function isText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
