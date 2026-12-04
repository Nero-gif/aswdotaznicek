<?php

declare(strict_types=1);

namespace App;

use PDO;
use Throwable;

/**
 * Repozitář pro ukládání odpovědí dotazníku a čtení souhrnů z databáze.
 */
final readonly class SurveyRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Uloží jedno vyplnění dotazníku i všechny jeho odpovědi v jedné transakci.
     *
     * @param array<int, array{
     *     question_key: string,
     *     question_type: string,
     *     answer_text: ?string,
     *     answer_number: ?int,
     *     answer_json: ?string
     * }> $answers
     */
    public function saveResponse(array $answers, ?string $ipHash, ?string $userAgent): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmtResponse = $this->pdo->prepare(
                'INSERT INTO responses (ip_hash, user_agent) VALUES (:ip_hash, :user_agent)'
            );
            $stmtResponse->execute([
                'ip_hash' => $ipHash,
                'user_agent' => $userAgent,
            ]);

            $responseId = (int) $this->pdo->lastInsertId();

            $stmtAnswer = $this->pdo->prepare(
                'INSERT INTO response_answers (response_id, question_key, question_type, answer_text, answer_number, answer_json)
                 VALUES (:response_id, :question_key, :question_type, :answer_text, :answer_number, :answer_json)'
            );

            foreach ($answers as $answer) {
                $stmtAnswer->execute([
                    'response_id' => $responseId,
                    'question_key' => $answer['question_key'],
                    'question_type' => $answer['question_type'],
                    'answer_text' => $answer['answer_text'],
                    'answer_number' => $answer['answer_number'],
                    'answer_json' => $answer['answer_json'],
                ]);
            }

            $this->pdo->commit();

            return $responseId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Vrátí souhrnné statistiky pro stránku results.php.
     *
     * @param array<int, array<string, mixed>> $questions
     * @return array{
     *     total_responses: int,
     *     last_response_at: ?string,
     *     questions: array<string, array<string, mixed>>
     * }
     */
    public function getSummary(array $questions): array
    {
        $meta = $this->pdo->query(
            'SELECT COUNT(*) AS total_responses, MAX(created_at) AS last_response_at FROM responses'
        )->fetch();

        $totalResponses = (int) ($meta['total_responses'] ?? 0);
        $lastResponseAt = $meta['last_response_at'] ?? null;

        $rows = $this->pdo->query(
            'SELECT ra.question_key, ra.answer_text, ra.answer_number, ra.answer_json, r.created_at
             FROM response_answers ra
             INNER JOIN responses r ON r.id = ra.response_id
             ORDER BY r.id DESC, ra.id ASC'
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['question_key']][] = $row;
        }

        $stats = [];
        foreach ($questions as $question) {
            $key = (string) $question['key'];
            $type = (string) $question['type'];
            $qRows = $grouped[$key] ?? [];

            $stats[$key] = match ($type) {
                'radio', 'select' => $this->summarizeSingleChoice($question, $qRows),
                'checkbox' => $this->summarizeMultiChoice($question, $qRows),
                'scale' => $this->summarizeScale($question, $qRows),
                'text', 'textarea' => $this->summarizeText($qRows),
                default => ['count' => count($qRows)],
            };
        }

        return [
            'total_responses' => $totalResponses,
            'last_response_at' => is_string($lastResponseAt) ? $lastResponseAt : null,
            'questions' => $stats,
        ];
    }

    /**
     * Vrátí všechna vyplnění včetně namapovaných odpovědí (pro CSV export a tabulku).
     *
     * @param array<int, array<string, mixed>> $questions
     * @return array<int, array{id: int, created_at: string, answers: array<string, string>}>
     */
    public function getAllResponsesForExport(array $questions): array
    {
        $questionMap = [];
        foreach ($questions as $question) {
            $questionMap[(string) $question['key']] = $question;
        }

        $responses = $this->pdo->query(
            'SELECT id, created_at FROM responses ORDER BY id DESC'
        )->fetchAll();

        $answerRows = $this->pdo->query(
            'SELECT response_id, question_key, answer_text, answer_number, answer_json FROM response_answers'
        )->fetchAll();

        $answersByResponse = [];
        foreach ($answerRows as $row) {
            $respId = (int) $row['response_id'];
            $key = (string) $row['question_key'];
            $question = $questionMap[$key] ?? null;

            $answersByResponse[$respId][$key] = $this->formatAnswerForDisplay($question, $row);
        }

        $result = [];
        foreach ($responses as $resp) {
            $id = (int) $resp['id'];
            $result[] = [
                'id' => $id,
                'created_at' => (string) $resp['created_at'],
                'answers' => $answersByResponse[$id] ?? [],
            ];
        }

        return $result;
    }

    private function formatAnswerForDisplay(?array $question, array $row): string
    {
        if ($question === null) {
            return (string) ($row['answer_text'] ?? '');
        }

        $type = (string) $question['type'];
        $options = $question['options'] ?? [];

        if ($type === 'checkbox' && is_string($row['answer_json'])) {
            $decoded = json_decode($row['answer_json'], true);
            if (is_array($decoded)) {
                $labels = array_map(
                    static fn (string $val): string => (string) ($options[$val] ?? $val),
                    $decoded
                );
                return implode('; ', $labels);
            }
        }

        if (($type === 'radio' || $type === 'select') && is_string($row['answer_text'])) {
            $val = $row['answer_text'];
            return (string) ($options[$val] ?? $val);
        }

        if ($type === 'scale' && $row['answer_number'] !== null) {
            return (string) $row['answer_number'];
        }

        return (string) ($row['answer_text'] ?? '');
    }

    private function summarizeSingleChoice(array $question, array $rows): array
    {
        $counts = [];
        foreach ($question['options'] as $optKey => $optLabel) {
            $counts[(string) $optKey] = ['label' => (string) $optLabel, 'count' => 0];
        }

        foreach ($rows as $row) {
            $val = (string) ($row['answer_text'] ?? '');
            if (isset($counts[$val])) {
                $counts[$val]['count']++;
            }
        }

        return [
            'count' => count($rows),
            'options' => $counts,
        ];
    }

    private function summarizeMultiChoice(array $question, array $rows): array
    {
        $counts = [];
        foreach ($question['options'] as $optKey => $optLabel) {
            $counts[(string) $optKey] = ['label' => (string) $optLabel, 'count' => 0];
        }

        foreach ($rows as $row) {
            if (!is_string($row['answer_json'])) {
                continue;
            }
            $decoded = json_decode($row['answer_json'], true);
            if (!is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $val) {
                if (is_string($val) && isset($counts[$val])) {
                    $counts[$val]['count']++;
                }
            }
        }

        return [
            'count' => count($rows),
            'options' => $counts,
        ];
    }

    private function summarizeScale(array $question, array $rows): array
    {
        $min = (int) ($question['min'] ?? 1);
        $max = (int) ($question['max'] ?? 5);

        $distribution = [];
        for ($i = $min; $i <= $max; $i++) {
            $distribution[$i] = 0;
        }

        $sum = 0;
        $count = 0;
        foreach ($rows as $row) {
            if ($row['answer_number'] === null) {
                continue;
            }
            $num = (int) $row['answer_number'];
            $sum += $num;
            $count++;
            if (isset($distribution[$num])) {
                $distribution[$num]++;
            }
        }

        return [
            'count' => $count,
            'average' => $count > 0 ? round($sum / $count, 2) : null,
            'distribution' => $distribution,
        ];
    }

    private function summarizeText(array $rows): array
    {
        $items = [];
        foreach (array_slice($rows, 0, 20) as $row) {
            $text = trim((string) ($row['answer_text'] ?? ''));
            if ($text !== '') {
                $items[] = [
                    'text' => $text,
                    'created_at' => (string) $row['created_at'],
                ];
            }
        }

        return [
            'count' => count($rows),
            'recent' => $items,
        ];
    }
}
