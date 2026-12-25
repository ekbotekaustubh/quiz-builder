<?php
declare(strict_types=1);

/** The only class that knows SQL. */
final class QuizRepository
{
    public function __construct(private readonly PDO $db) {}

    public function saveQuiz(string $topic, ?array $source, array $questions): int
    {
        return $this->transaction(function () use ($topic, $source, $questions): int {
            $this->run(
                'INSERT INTO quizzes (topic, source_title, source_url) VALUES (?, ?, ?)',
                [$topic, $source['title'] ?? null, $source['url'] ?? null]
            );
            $quizId = (int) $this->db->lastInsertId();

            foreach ($questions as $i => $q) {
                $this->run(
                    'INSERT INTO questions (quiz_id, position, question, options, correct_option, explanation)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$quizId, $i + 1, $q['question'],
                     json_encode($q['options'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                     $q['correct_option'], $q['explanation']]
                );
            }
            return $quizId;
        });
    }

    public function findQuiz(int $id): ?array
    {
        $quiz = $this->run('SELECT * FROM quizzes WHERE id = ?', [$id])->fetch();
        if (!$quiz) {
            return null;
        }
        $rows = $this->run('SELECT * FROM questions WHERE quiz_id = ? ORDER BY position', [$id])->fetchAll();
        foreach ($rows as &$row) {
            $row['options'] = json_decode($row['options'], true);
        }
        $quiz['questions'] = $rows;
        return $quiz;
    }

    /** @param array<int,string> $answers question id => letter */
    public function saveAttempt(int $quizId, int $score, array $answers): int
    {
        return $this->transaction(function () use ($quizId, $score, $answers): int {
            $this->run('INSERT INTO attempts (quiz_id, score) VALUES (?, ?)', [$quizId, $score]);
            $attemptId = (int) $this->db->lastInsertId();

            foreach ($answers as $questionId => $letter) {
                $this->run(
                    'INSERT INTO attempt_answers (attempt_id, question_id, selected_option) VALUES (?, ?, ?)',
                    [$attemptId, $questionId, $letter]
                );
            }
            return $attemptId;
        });
    }

    public function listAttempts(): array
    {
        return $this->run(
            'SELECT a.id, q.topic, a.score, a.created_at
             FROM attempts a JOIN quizzes q ON q.id = a.quiz_id
             ORDER BY a.id DESC LIMIT 50'
        )->fetchAll();
    }

    public function findAttempt(int $id): ?array
    {
        $attempt = $this->run('SELECT * FROM attempts WHERE id = ?', [$id])->fetch();
        if (!$attempt) {
            return null;
        }
        $attempt['answers'] = $this->run(
            'SELECT question_id, selected_option FROM attempt_answers WHERE attempt_id = ?',
            [$id]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        return $attempt;
    }

    private function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql); // prepared statements stop SQL injection
        $stmt->execute($params);
        return $stmt;
    }

    private function transaction(Closure $work): int
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
