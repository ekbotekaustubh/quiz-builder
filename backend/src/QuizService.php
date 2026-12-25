<?php
declare(strict_types=1);

require_once __DIR__ . '/QuizGenerator.php';
require_once __DIR__ . '/QuizRepository.php';
require_once __DIR__ . '/WikipediaRetriever.php';

/** Business rules: connects retrieval, generation and storage. */
final class QuizService
{
    public function __construct(
        private readonly WikipediaRetriever $retriever,
        private readonly QuizGenerator $generator,
        private readonly QuizRepository $repo,
    ) {}

    public function create(string $topic): array
    {
        $topic = trim($topic);
        if (mb_strlen($topic) < 2 || mb_strlen($topic) > 100) {
            throw new InvalidArgumentException('Topic must be 2 to 100 characters');
        }

        $source = $this->retriever->retrieve($topic);
        $questions = $this->generator->generate($topic, $source['text'] ?? '');
        $quiz = $this->repo->findQuiz($this->repo->saveQuiz($topic, $source, $questions));

        // Correct answers and explanations must not reach the browser yet
        $quiz['questions'] = array_map(fn (array $q) => [
            'id' => $q['id'],
            'question' => $q['question'],
            'options' => $q['options'],
        ], $quiz['questions']);

        return $quiz;
    }

    /** @param array<int|string,mixed> $answers question id => letter */
    public function submit(int $quizId, array $answers): array
    {
        $quiz = $this->repo->findQuiz($quizId) ?? throw new OutOfBoundsException('Quiz not found');

        $clean = [];
        $score = 0;
        foreach ($quiz['questions'] as $q) {
            $letter = $answers[$q['id']] ?? null;
            if (!in_array($letter, QuizValidator::LETTERS, true)) {
                throw new InvalidArgumentException('Answer every question with A, B, C or D');
            }
            $clean[$q['id']] = $letter;
            $score += $letter === $q['correct_option'] ? 1 : 0;
        }

        return $this->review($this->repo->saveAttempt($quizId, $score, $clean));
    }

    public function history(): array
    {
        return $this->repo->listAttempts();
    }

    public function review(int $attemptId): array
    {
        $attempt = $this->repo->findAttempt($attemptId) ?? throw new OutOfBoundsException('Attempt not found');
        $quiz = $this->repo->findQuiz((int) $attempt['quiz_id']);

        foreach ($quiz['questions'] as &$q) {
            $q['selected_option'] = $attempt['answers'][$q['id']] ?? null;
        }

        return [
            'attempt_id' => $attemptId,
            'score' => (int) $attempt['score'],
            'total' => count($quiz['questions']),
            'topic' => $quiz['topic'],
            'source_title' => $quiz['source_title'],
            'source_url' => $quiz['source_url'],
            'questions' => $quiz['questions'],
        ];
    }
}
