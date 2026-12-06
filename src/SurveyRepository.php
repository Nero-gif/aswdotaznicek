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
     * Smaže konkrétní vyplnění dotazníku (odpovědi se smažou automaticky přes ON DELETE CASCADE).
     */
    public function deleteResponse(int $responseId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM responses WHERE id = :id');
        $stmt->execute(['id' => $responseId]);

        return $stmt->rowCount() > 0;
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
                'matrix_scale' => $this->summarizeMatrixScale($question, $grouped),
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
     * Vrátí seznam sloupců pro export (rozbaluje maticovou otázku na jednotlivé podpoložky).
     *
     * @param array<int, array<string, mixed>> $questions
     * @return array<int, array{key: string, label: string}>
     */
    public function getExportColumns(array $questions): array
    {
        $columns = [];
        foreach ($questions as $question) {
            $key = (string) $question['key'];
            $label = (string) $question['label'];

            if (($question['type'] ?? '') === 'matrix_scale') {
                foreach (($question['rows'] ?? []) as $rowKey => $rowLabel) {
                    $columns[] = [
                        'key' => $key . '__' . $rowKey,
                        'label' => $label . ' – ' . (string) $rowLabel,
                    ];
                }
                continue;
            }

            $columns[] = [
                'key' => $key,
                'label' => $label,
            ];
        }

        return $columns;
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
            $key = (string) $question['key'];
            if (($question['type'] ?? '') === 'matrix_scale') {
                foreach (($question['rows'] ?? []) as $rowKey => $rowLabel) {
                    $questionMap[$key . '__' . $rowKey] = $question;
                }
                continue;
            }
            $questionMap[$key] = $question;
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
        $otherOption = $question['other_option'] ?? null;
        $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;

        if ($type === 'checkbox' && is_string($row['answer_json'])) {
            $decoded = json_decode($row['answer_json'], true);
            $selected = is_array($decoded) && isset($decoded['selected']) && is_array($decoded['selected'])
                ? $decoded['selected']
                : (is_array($decoded) ? $decoded : []);
            $otherText = is_array($decoded) && isset($decoded['other_text']) && is_string($decoded['other_text'])
                ? $decoded['other_text']
                : '';

            $labels = array_map(
                static function (string $val) use ($options, $otherKey, $otherText): string {
                    if ($otherKey !== null && $val === $otherKey) {
                        return $otherText !== '' ? 'Jiné: ' . $otherText : 'Jiné';
                    }
                    return (string) ($options[$val] ?? $val);
                },
                $selected
            );

            return implode('; ', $labels);
        }

        if (($type === 'radio' || $type === 'select') && is_string($row['answer_text'])) {
            $val = $row['answer_text'];
            if ($otherKey !== null && $val === $otherKey) {
                $decoded = is_string($row['answer_json']) ? json_decode($row['answer_json'], true) : null;
                $otherText = is_array($decoded) && is_string($decoded['other_text'] ?? null)
                    ? $decoded['other_text']
                    : '';
                return $otherText !== '' ? 'Jiné: ' . $otherText : 'Jiné';
            }
            return (string) ($options[$val] ?? $val);
        }

        if (($type === 'scale' || $type === 'matrix_scale') && $row['answer_number'] !== null) {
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

        $otherOption = $question['other_option'] ?? null;
        $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;
        if ($otherKey !== null) {
            $counts[$otherKey] = ['label' => (string) ($otherOption['label'] ?? 'Jiné'), 'count' => 0];
        }

        $otherTexts = [];
        foreach ($rows as $row) {
            $val = (string) ($row['answer_text'] ?? '');
            if (isset($counts[$val])) {
                $counts[$val]['count']++;
            }
            if ($otherKey !== null && $val === $otherKey && is_string($row['answer_json'])) {
                $decoded = json_decode($row['answer_json'], true);
                if (is_array($decoded) && !empty($decoded['other_text'])) {
                    $otherTexts[] = (string) $decoded['other_text'];
                }
            }
        }

        return [
            'count' => count($rows),
            'options' => $counts,
            'other_texts' => array_slice($otherTexts, 0, 20),
        ];
    }

    private function summarizeMultiChoice(array $question, array $rows): array
    {
        $counts = [];
        foreach ($question['options'] as $optKey => $optLabel) {
            $counts[(string) $optKey] = ['label' => (string) $optLabel, 'count' => 0];
        }

        $otherOption = $question['other_option'] ?? null;
        $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;
        if ($otherKey !== null) {
            $counts[$otherKey] = ['label' => (string) ($otherOption['label'] ?? 'Jiné'), 'count' => 0];
        }

        $otherTexts = [];
        foreach ($rows as $row) {
            if (!is_string($row['answer_json'])) {
                continue;
            }
            $decoded = json_decode($row['answer_json'], true);
            if (!is_array($decoded)) {
                continue;
            }

            $selected = isset($decoded['selected']) && is_array($decoded['selected'])
                ? $decoded['selected']
                : $decoded;

            foreach ($selected as $val) {
                if (is_string($val) && isset($counts[$val])) {
                    $counts[$val]['count']++;
                }
            }

            if (!empty($decoded['other_text']) && is_string($decoded['other_text'])) {
                $otherTexts[] = $decoded['other_text'];
            }
        }

        return [
            'count' => count($rows),
            'options' => $counts,
            'other_texts' => array_slice($otherTexts, 0, 20),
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

    private function summarizeMatrixScale(array $question, array $grouped): array
    {
        $key = (string) $question['key'];
        $rowsStats = [];
        $maxCount = 0;

        foreach (($question['rows'] ?? []) as $rowKey => $rowLabel) {
            $subRows = $grouped[$key . '__' . $rowKey] ?? [];
            $scaleStat = $this->summarizeScale($question, $subRows);
            $maxCount = max($maxCount, $scaleStat['count']);
            $rowsStats[$rowKey] = [
                'label' => (string) $rowLabel,
                'count' => $scaleStat['count'],
                'average' => $scaleStat['average'],
                'distribution' => $scaleStat['distribution'],
            ];
        }

        return [
            'count' => $maxCount,
            'rows' => $rowsStats,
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
