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
            $required = (bool) ($question['required'] ?? false);
            $raw = $input[$key] ?? null;

            $result = match ($type) {
                'radio', 'select' => self::validateSingleChoice($question, $raw, $required),
                'checkbox' => self::validateMultiChoice($question, $raw, $required),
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

    /**
     * @return array{error: ?string, answer: ?array{answer_text: ?string, answer_number: ?int, answer_json: ?string}}
     */
    private static function validateSingleChoice(array $question, mixed $raw, bool $required): array
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            return $required
                ? ['error' => 'Vyberte prosím jednu z nabízených možností.', 'answer' => null]
                : ['error' => null, 'answer' => null];
        }

        $options = $question['options'] ?? [];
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
    private static function validateMultiChoice(array $question, mixed $raw, bool $required): array
    {
        if (!is_array($raw)) {
            $raw = [];
        }

        $options = $question['options'] ?? [];
        $selected = [];

        foreach ($raw as $item) {
            if (!is_string($item)) {
                continue;
            }
            if (!array_key_exists($item, $options)) {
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

        return [
            'error' => null,
            'answer' => [
                'answer_text' => implode(', ', $selected),
                'answer_number' => null,
                'answer_json' => json_encode($selected, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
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
