<?php

declare(strict_types=1);

namespace App;

/**
 * Validátor a normalizátor odpovědí podle definice otázek v config/questions.php.
 */
final class Validator
{
    /**
     * @param array<int, array<string, mixed>> $questions
     * @param array<string, mixed> $input
     * @return array{
     *     errors: array<string, string>,
     *     answers: array<int, array{
     *         question_key: string,
     *         question_type: string,
     *         answer_text: ?string,
     *         answer_number: ?int,
     *         answer_json: ?string
     *     }>
     * }
     */
    public static function validate(array $questions, array $input): array
    {
        $errors = [];
        $answers = [];

        foreach ($questions as $question) {
            $key = (string) $question['key'];
            $type = (string) $question['type'];

            if (self::isSkipped($question, $input)) {
                continue;
            }

            $required = self::isRequired($question, $input);
            $raw = $input[$key] ?? null;

            if ($type === 'matrix_scale') {
                $matrixResult = self::validateMatrixScale($question, $raw, $required);
                if ($matrixResult['error'] !== null) {
                    $errors[$key] = $matrixResult['error'];
                    continue;
                }
                foreach ($matrixResult['answers'] as $rowAnswer) {
                    $answers[] = $rowAnswer;
                }
                continue;
            }

            $result = match ($type) {
                'radio', 'select' => self::validateSingleChoice($question, $raw, $input, $required),
                'checkbox' => self::validateMultiChoice($question, $raw, $input, $required),
                'scale' => self::validateScale($question, $raw, $required),
                'text', 'textarea' => self::validateText($question, $raw, $required),
                default => ['error' => 'Nepodporovaný typ otázky.', 'answer' => null],
            };

            if ($result['error'] !== null) {
                $errors[$key] = $result['error'];
                continue;
            }

            if ($result['answer'] !== null) {
                $answers[] = [
                    'question_key' => $key,
                    'question_type' => $type,
                    'answer_text' => $result['answer']['answer_text'],
                    'answer_number' => $result['answer']['answer_number'],
                    'answer_json' => $result['answer']['answer_json'],
                ];
            }
        }

        return [
            'errors' => $errors,
            'answers' => $answers,
        ];
    }

    private static function isSkipped(array $question, array $input): bool
    {
        if (empty($question['skip_when']) || !is_array($question['skip_when'])) {
            return false;
        }

        $target = (string) ($question['skip_when']['question'] ?? '');
        $equals = (string) ($question['skip_when']['equals'] ?? '');

        return isset($input[$target]) && is_string($input[$target]) && $input[$target] === $equals;
    }

    private static function isRequired(array $question, array $input): bool
    {
        $required = (bool) ($question['required'] ?? false);
        if (!$required || empty($question['optional_when']) || !is_array($question['optional_when'])) {
            return $required;
        }

        $target = (string) ($question['optional_when']['question'] ?? '');
        $values = $question['optional_when']['in'] ?? [];
        $current = $input[$target] ?? null;

        if (is_string($current) && is_array($values) && in_array($current, $values, true)) {
            return false;
        }

        return true;
    }

    /**
     * @return array{error: ?string, answer: ?array{answer_text: ?string, answer_number: ?int, answer_json: ?string}}
     */
    private static function validateSingleChoice(array $question, mixed $raw, array $input, bool $required): array
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            return $required
                ? ['error' => 'Vyberte prosím jednu z nabízených možností.', 'answer' => null]
                : ['error' => null, 'answer' => null];
        }

        $options = $question['options'] ?? [];
        $otherOption = $question['other_option'] ?? null;
        $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;

        if ($otherKey !== null && $value === $otherKey) {
            $otherField = (string) $question['key'] . '_other';
            $otherText = is_string($input[$otherField] ?? null) ? trim($input[$otherField]) : '';
            if ($otherText === '') {
                return ['error' => 'Pokud zvolíte „Jiné“, doplňte prosím krátké upřesnění.', 'answer' => null];
            }
            if (mb_strlen($otherText) > 200) {
                return ['error' => 'Text u možnosti „Jiné“ může mít nejvýše 200 znaků.', 'answer' => null];
            }

            return [
                'error' => null,
                'answer' => [
                    'answer_text' => $otherKey,
                    'answer_number' => null,
                    'answer_json' => json_encode(['other_text' => $otherText], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ],
            ];
        }

        if (!array_key_exists($value, $options)) {
            return ['error' => 'Vybraná možnost není platná.', 'answer' => null];
        }

        return [
            'error' => null,
            'answer' => [
                'answer_text' => $value,
                'answer_number' => null,
                'answer_json' => null,
            ],
        ];
    }

    /**
     * @return array{error: ?string, answer: ?array{answer_text: ?string, answer_number: ?int, answer_json: ?string}}
     */
    private static function validateMultiChoice(array $question, mixed $raw, array $input, bool $required): array
    {
        if (!is_array($raw)) {
            $raw = [];
        }

        $options = $question['options'] ?? [];
        $otherOption = $question['other_option'] ?? null;
        $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;
        $selected = [];

        foreach ($raw as $item) {
            if (!is_string($item)) {
                continue;
            }
            $isOther = $otherKey !== null && $item === $otherKey;
            if (!$isOther && !array_key_exists($item, $options)) {
                return ['error' => 'Některá z vybraných možností není platná.', 'answer' => null];
            }
            if (!in_array($item, $selected, true)) {
                $selected[] = $item;
            }
        }

        if ($selected === []) {
            return $required
                ? ['error' => 'Označte prosím alespoň jednu možnost.', 'answer' => null]
                : ['error' => null, 'answer' => null];
        }

        $maxSelections = isset($question['max_selections']) ? (int) $question['max_selections'] : null;
        if ($maxSelections !== null && count($selected) > $maxSelections) {
            return [
                'error' => sprintf('Můžete vybrat nejvýše %d %s.', $maxSelections, $maxSelections <= 4 ? 'možnosti' : 'možností'),
                'answer' => null,
            ];
        }

        $otherText = null;
        if ($otherKey !== null && in_array($otherKey, $selected, true)) {
            $otherField = (string) $question['key'] . '_other';
            $otherText = is_string($input[$otherField] ?? null) ? trim($input[$otherField]) : '';
            if ($otherText === '') {
                return ['error' => 'Pokud označíte „Jiné“, doplňte prosím krátké upřesnění.', 'answer' => null];
            }
            if (mb_strlen($otherText) > 200) {
                return ['error' => 'Text u možnosti „Jiné“ může mít nejvýše 200 znaků.', 'answer' => null];
            }
        }

        $payload = ['selected' => $selected];
        if ($otherText !== null) {
            $payload['other_text'] = $otherText;
        }

        $summaryText = implode(', ', $selected);
        if ($otherText !== null) {
            $summaryText .= ' (' . $otherText . ')';
        }

        return [
            'error' => null,
            'answer' => [
                'answer_text' => $summaryText,
                'answer_number' => null,
                'answer_json' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ],
        ];
    }

    /**
     * @return array{error: ?string, answer: ?array{answer_text: ?string, answer_number: ?int, answer_json: ?string}}
     */
    private static function validateScale(array $question, mixed $raw, bool $required): array
    {
        $min = (int) ($question['min'] ?? 1);
        $max = (int) ($question['max'] ?? 5);

        $value = is_string($raw) ? trim($raw) : (is_int($raw) ? (string) $raw : '');
        if ($value === '') {
            return $required
                ? ['error' => 'Zvolte prosím hodnotu na škále.', 'answer' => null]
                : ['error' => null, 'answer' => null];
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return ['error' => 'Hodnota musí být celé číslo.', 'answer' => null];
        }

        $intValue = (int) $value;
        if ($intValue < $min || $intValue > $max) {
            return ['error' => sprintf('Zvolte číslo v rozsahu %d až %d.', $min, $max), 'answer' => null];
        }

        return [
            'error' => null,
            'answer' => [
                'answer_text' => (string) $intValue,
                'answer_number' => $intValue,
                'answer_json' => null,
            ],
        ];
    }

    /**
     * @return array{
     *     error: ?string,
     *     answers: array<int, array{
     *         question_key: string,
     *         question_type: string,
     *         answer_text: ?string,
     *         answer_number: ?int,
     *         answer_json: ?string
     *     }>
     * }
     */
    private static function validateMatrixScale(array $question, mixed $raw, bool $required): array
    {
        $key = (string) $question['key'];
        $rows = $question['rows'] ?? [];
        $min = (int) ($question['min'] ?? 1);
        $max = (int) ($question['max'] ?? 5);
        $values = is_array($raw) ? $raw : [];

        $answers = [];
        foreach ($rows as $rowKey => $rowLabel) {
            $cellRaw = $values[$rowKey] ?? null;
            $cellValue = is_string($cellRaw) ? trim($cellRaw) : (is_int($cellRaw) ? (string) $cellRaw : '');

            if ($cellValue === '') {
                if ($required) {
                    return ['error' => 'Ohodnoťte prosím všechny položky v tabulce (a–d).', 'answers' => []];
                }
                continue;
            }

            if (filter_var($cellValue, FILTER_VALIDATE_INT) === false) {
                return ['error' => 'Hodnota v tabulce musí být celé číslo.', 'answers' => []];
            }

            $intValue = (int) $cellValue;
            if ($intValue < $min || $intValue > $max) {
                return ['error' => sprintf('Zvolte hodnotu v rozsahu %d až %d.', $min, $max), 'answers' => []];
            }

            $answers[] = [
                'question_key' => $key . '__' . $rowKey,
                'question_type' => 'matrix_scale',
                'answer_text' => (string) $intValue,
                'answer_number' => $intValue,
                'answer_json' => null,
            ];
        }

        return ['error' => null, 'answers' => $answers];
    }

    /**
     * @return array{error: ?string, answer: ?array{answer_text: ?string, answer_number: ?int, answer_json: ?string}}
     */
    private static function validateText(array $question, mixed $raw, bool $required): array
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            return $required
                ? ['error' => 'Toto pole je povinné.', 'answer' => null]
                : ['error' => null, 'answer' => null];
        }

        $maxLength = (int) ($question['max_length'] ?? ($question['type'] === 'text' ? 255 : 2000));
        if (mb_strlen($value) > $maxLength) {
            return [
                'error' => sprintf('Odpověď je příliš dlouhá (maximum je %d znaků).', $maxLength),
                'answer' => null,
            ];
        }

        return [
            'error' => null,
            'answer' => [
                'answer_text' => $value,
                'answer_number' => null,
                'answer_json' => null,
            ],
        ];
    }
}
