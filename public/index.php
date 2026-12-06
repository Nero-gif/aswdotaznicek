<?php

declare(strict_types=1);

use App\Database;
use App\Helpers;
use App\SurveyRepository;
use App\Validator;

$app = require dirname(__DIR__) . '/src/bootstrap.php';
/** @var array<string, mixed>|null $config */
$config = $app['config'];
/** @var array<int, array<string, mixed>> $questions */
$questions = $app['questions'];
$setupError = $app['setupError'];

$appTitle = (string) ($config['app']['title'] ?? 'Deepfakes a AI obsah na internetu');
$appSubtitle = (string) ($config['app']['subtitle'] ?? 'Krátký anonymní dotazník pro náš školní projekt (cca 4 minuty).');
$errors = [];
$old = [];
$generalError = null;
$submitted = isset($_GET['submitted']) && $_GET['submitted'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $setupError === null && $config !== null) {
    $old = $_POST;

    if (!Helpers::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $generalError = 'Platnost formuláře vypršela. Obnovte prosím stránku a zkuste to znovu.';
    } else {
        $validation = Validator::validate($questions, $_POST);
        $errors = $validation['errors'];

        if ($errors === []) {
            try {
                $pdo = Database::connect($config['db']);
                $repo = new SurveyRepository($pdo);
                $salt = (string) ($config['app']['ip_salt'] ?? '');

                $repo->saveResponse(
                    $validation['answers'],
                    Helpers::clientIpHash($salt),
                    Helpers::userAgent()
                );

                // Obnova CSRF tokenu a přesměrování (PRG pattern)
                unset($_SESSION['csrf_token']);
                header('Location: index.php?submitted=1', true, 303);
                exit;
            } catch (Throwable $e) {
                $generalError = !empty($config['app']['debug'])
                    ? 'Chyba databáze: ' . $e->getMessage()
                    : 'Odpověď se nepodařilo uložit do databáze. Zkuste to prosím později.';
            }
        } else {
            $generalError = 'Zkontrolujte prosím zvýrazněná pole formuláře.';
        }
    }
}

$csrfToken = Helpers::csrfToken();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($appTitle) ?></title>
    <?= Helpers::themeInitScript() ?>
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::asset('assets/style.css')) ?>">
</head>
<body>
<main class="container">
    <header class="card header-card">
        <div class="header-top">
            <span class="badge">Anonymní dotazník</span>
            <div class="header-links">
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Změnit motiv">
                    Změnit motiv
                </button>
                <a href="results.php" class="muted-link">Přehled výsledků</a>
            </div>
        </div>
        <h1><?= Helpers::e($appTitle) ?></h1>
        <?php if ($appSubtitle !== ''): ?>
            <p class="subtitle"><?= Helpers::e($appSubtitle) ?></p>
        <?php endif; ?>

        <div class="definitions-bar">
            <details class="definition-pill">
                <summary>Co je deepfake?</summary>
                <p>Fotka, video nebo zvuk upravený pomocí AI tak, aby vypadal jako skutečný záznam konkrétní osoby (např. záměna obličeje nebo klonovaný hlas).</p>
            </details>
            <details class="definition-pill">
                <summary>Co jsou syntetická média?</summary>
                <p>Širší pojem pro jakýkoli digitální obsah (obrázky, videa, audio) vytvořený nebo výrazně upravený generativní AI tak, aby působil autenticky.</p>
            </details>
        </div>
    </header>

    <?php if ($setupError !== null): ?>
        <section class="card alert alert-error" role="alert">
            <h2>Aplikace vyžaduje nastavení</h2>
            <p><?= Helpers::e($setupError) ?></p>
        </section>
    <?php elseif ($submitted): ?>
        <section class="card success-card" role="status">
            <div class="success-icon" aria-hidden="true">&#10003;</div>
            <h2>Díky za vyplnění!</h2>
            <p>Vaše odpovědi byly uloženy a poslouží jako podklad pro vyhodnocení mediální gramotnosti v naší třídě.</p>
            <div class="actions">
                <a href="index.php" class="btn btn-secondary">Vyplnit znovu</a>
            </div>
        </section>
    <?php else: ?>
        <?php if ($generalError !== null): ?>
            <div class="alert alert-error" role="alert">
                <?= Helpers::e($generalError) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php" class="survey-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">

            <?php foreach ($questions as $question): ?>
                <?php
                $key = (string) $question['key'];
                $type = (string) $question['type'];
                $label = (string) $question['label'];
                $help = (string) ($question['help'] ?? '');
                $required = (bool) ($question['required'] ?? false);
                $error = $errors[$key] ?? null;
                $value = $old[$key] ?? null;
                $otherOption = $question['other_option'] ?? null;
                $otherKey = is_array($otherOption) ? (string) ($otherOption['key'] ?? 'other') : null;
                $otherValue = is_string($old[$key . '_other'] ?? null) ? $old[$key . '_other'] : '';
                $skipWhen = $question['skip_when'] ?? null;
                ?>

                <?php if (!empty($question['section'])): ?>
                    <h2 class="section-heading"><?= Helpers::e((string) $question['section']) ?></h2>
                <?php endif; ?>

                <section
                    class="card question-card<?= $error !== null ? ' has-error' : '' ?>"
                    id="q-<?= Helpers::e($key) ?>"
                    <?php if (is_array($skipWhen)): ?>
                        data-skip-question="<?= Helpers::e((string) $skipWhen['question']) ?>"
                        data-skip-equals="<?= Helpers::e((string) $skipWhen['equals']) ?>"
                    <?php endif; ?>
                >
                    <div class="question-header">
                        <label class="question-title"<?= in_array($type, ['select', 'text', 'textarea'], true) ? ' for="input-' . Helpers::e($key) . '"' : '' ?>>
                            <?= Helpers::e($label) ?>
                            <?php if ($required): ?>
                                <span class="required-mark" title="Povinná otázka">*</span>
                            <?php endif; ?>
                        </label>
                        <?php if ($help !== ''): ?>
                            <p class="question-help"><?= Helpers::e($help) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (is_array($skipWhen)): ?>
                        <div class="skip-notice" hidden>
                            Přeskočeno na základě odpovědi „Ne“ v otázce č. 4.
                        </div>
                    <?php endif; ?>

                    <fieldset class="question-body">
                        <?php if ($type === 'radio'): ?>
                            <div class="option-list" role="radiogroup" aria-label="<?= Helpers::e($label) ?>">
                                <?php foreach ($question['options'] as $optKey => $optLabel): ?>
                                    <?php $checked = is_string($value) && $value === (string) $optKey; ?>
                                    <label class="option-item">
                                        <input
                                            type="radio"
                                            name="<?= Helpers::e($key) ?>"
                                            value="<?= Helpers::e((string) $optKey) ?>"
                                            <?= $checked ? 'checked' : '' ?>
                                            <?= $required ? 'required' : '' ?>
                                        >
                                        <span><?= Helpers::e((string) $optLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>

                                <?php if (is_array($otherOption) && $otherKey !== null): ?>
                                    <?php $otherChecked = is_string($value) && $value === $otherKey; ?>
                                    <div class="other-option-wrap">
                                        <label class="option-item">
                                            <input
                                                type="radio"
                                                name="<?= Helpers::e($key) ?>"
                                                value="<?= Helpers::e($otherKey) ?>"
                                                data-other-trigger="other-input-<?= Helpers::e($key) ?>"
                                                <?= $otherChecked ? 'checked' : '' ?>
                                                <?= $required ? 'required' : '' ?>
                                            >
                                            <span><?= Helpers::e((string) $otherOption['label']) ?></span>
                                        </label>
                                        <input
                                            type="text"
                                            id="other-input-<?= Helpers::e($key) ?>"
                                            name="<?= Helpers::e($key) ?>_other"
                                            class="form-control other-text-input"
                                            maxlength="200"
                                            placeholder="<?= Helpers::e((string) ($otherOption['placeholder'] ?? 'Uveďte...')) ?>"
                                            value="<?= Helpers::e($otherValue) ?>"
                                            <?= $otherChecked ? '' : 'hidden' ?>
                                        >
                                    </div>
                                <?php endif; ?>
                            </div>

                        <?php elseif ($type === 'checkbox'): ?>
                            <?php
                            $selectedValues = is_array($value) ? $value : [];
                            $maxSelections = isset($question['max_selections']) ? (int) $question['max_selections'] : null;
                            ?>
                            <div
                                class="option-list"
                                role="group"
                                aria-label="<?= Helpers::e($label) ?>"
                                <?= $maxSelections !== null ? 'data-max-selections="' . $maxSelections . '"' : '' ?>
                            >
                                <?php foreach ($question['options'] as $optKey => $optLabel): ?>
                                    <?php $checked = in_array((string) $optKey, $selectedValues, true); ?>
                                    <label class="option-item">
                                        <input
                                            type="checkbox"
                                            name="<?= Helpers::e($key) ?>[]"
                                            value="<?= Helpers::e((string) $optKey) ?>"
                                            <?= $checked ? 'checked' : '' ?>
                                        >
                                        <span><?= Helpers::e((string) $optLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>

                                <?php if (is_array($otherOption) && $otherKey !== null): ?>
                                    <?php $otherChecked = in_array($otherKey, $selectedValues, true); ?>
                                    <div class="other-option-wrap">
                                        <label class="option-item">
                                            <input
                                                type="checkbox"
                                                name="<?= Helpers::e($key) ?>[]"
                                                value="<?= Helpers::e($otherKey) ?>"
                                                data-other-trigger="other-input-<?= Helpers::e($key) ?>"
                                                <?= $otherChecked ? 'checked' : '' ?>
                                            >
                                            <span><?= Helpers::e((string) $otherOption['label']) ?></span>
                                        </label>
                                        <input
                                            type="text"
                                            id="other-input-<?= Helpers::e($key) ?>"
                                            name="<?= Helpers::e($key) ?>_other"
                                            class="form-control other-text-input"
                                            maxlength="200"
                                            placeholder="<?= Helpers::e((string) ($otherOption['placeholder'] ?? 'Uveďte...')) ?>"
                                            value="<?= Helpers::e($otherValue) ?>"
                                            <?= $otherChecked ? '' : 'hidden' ?>
                                        >
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($maxSelections !== null): ?>
                                <p class="selection-hint" data-selection-hint="<?= Helpers::e($key) ?>">
                                    Vybráno: <span class="selection-count">0</span> / <?= $maxSelections ?>
                                </p>
                            <?php endif; ?>

                        <?php elseif ($type === 'select'): ?>
                            <select
                                id="input-<?= Helpers::e($key) ?>"
                                name="<?= Helpers::e($key) ?>"
                                class="form-control"
                                <?= $required ? 'required' : '' ?>
                            >
                                <option value="">-- Vyberte možnost --</option>
                                <?php foreach ($question['options'] as $optKey => $optLabel): ?>
                                    <?php $selected = is_string($value) && $value === (string) $optKey; ?>
                                    <option value="<?= Helpers::e((string) $optKey) ?>"<?= $selected ? ' selected' : '' ?>>
                                        <?= Helpers::e((string) $optLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($type === 'scale'): ?>
                            <?php
                            $min = (int) ($question['min'] ?? 1);
                            $max = (int) ($question['max'] ?? 5);
                            $scaleLabels = $question['scale_labels'] ?? [];
                            ?>
                            <div class="scale-wrapper">
                                <div class="scale-options scale-options-labeled" role="radiogroup" aria-label="<?= Helpers::e($label) ?>">
                                    <?php for ($i = $min; $i <= $max; $i++): ?>
                                        <?php
                                        $checked = is_string($value) && $value === (string) $i;
                                        $itemLabel = (string) ($scaleLabels[$i] ?? '');
                                        ?>
                                        <label class="scale-item">
                                            <input
                                                type="radio"
                                                name="<?= Helpers::e($key) ?>"
                                                value="<?= $i ?>"
                                                <?= $checked ? 'checked' : '' ?>
                                                <?= $required ? 'required' : '' ?>
                                            >
                                            <span class="scale-box">
                                                <strong><?= $i ?></strong>
                                                <?php if ($itemLabel !== ''): ?>
                                                    <small><?= Helpers::e($itemLabel) ?></small>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>

                        <?php elseif ($type === 'matrix_scale'): ?>
                            <?php
                            $min = (int) ($question['min'] ?? 1);
                            $max = (int) ($question['max'] ?? 5);
                            $scaleLabels = $question['scale_labels'] ?? [];
                            $rows = $question['rows'] ?? [];
                            $matrixValues = is_array($value) ? $value : [];
                            ?>
                            <div class="matrix-wrap">
                                <table class="matrix-table">
                                    <thead>
                                    <tr>
                                        <th>Typ obsahu</th>
                                        <?php for ($i = $min; $i <= $max; $i++): ?>
                                            <th>
                                                <span class="matrix-col-num"><?= $i ?></span>
                                                <?php if (!empty($scaleLabels[$i])): ?>
                                                    <span class="matrix-col-label"><?= Helpers::e((string) $scaleLabels[$i]) ?></span>
                                                <?php endif; ?>
                                            </th>
                                        <?php endfor; ?>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $rowKey => $rowLabel): ?>
                                        <?php $rowValue = $matrixValues[$rowKey] ?? null; ?>
                                        <tr>
                                            <td class="matrix-row-label"><?= Helpers::e((string) $rowLabel) ?></td>
                                            <?php for ($i = $min; $i <= $max; $i++): ?>
                                                <?php $checked = is_string($rowValue) && $rowValue === (string) $i; ?>
                                                <td class="matrix-cell">
                                                    <label class="matrix-radio" title="<?= $i ?> – <?= Helpers::e((string) ($scaleLabels[$i] ?? '')) ?>">
                                                        <input
                                                            type="radio"
                                                            name="<?= Helpers::e($key) ?>[<?= Helpers::e((string) $rowKey) ?>]"
                                                            value="<?= $i ?>"
                                                            <?= $checked ? 'checked' : '' ?>
                                                            <?= $required ? 'required' : '' ?>
                                                        >
                                                        <span class="matrix-dot"><?= $i ?></span>
                                                    </label>
                                                </td>
                                            <?php endfor; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php elseif ($type === 'text'): ?>
                            <?php $maxLen = (int) ($question['max_length'] ?? 255); ?>
                            <input
                                type="text"
                                id="input-<?= Helpers::e($key) ?>"
                                name="<?= Helpers::e($key) ?>"
                                class="form-control"
                                maxlength="<?= $maxLen ?>"
                                placeholder="<?= Helpers::e((string) ($question['placeholder'] ?? '')) ?>"
                                value="<?= Helpers::e(is_string($value) ? $value : '') ?>"
                                <?= $required ? 'required' : '' ?>
                                data-char-counter="counter-<?= Helpers::e($key) ?>"
                            >
                            <div class="char-counter" id="counter-<?= Helpers::e($key) ?>">0 / <?= $maxLen ?></div>

                        <?php elseif ($type === 'textarea'): ?>
                            <?php $maxLen = (int) ($question['max_length'] ?? 2000); ?>
                            <textarea
                                id="input-<?= Helpers::e($key) ?>"
                                name="<?= Helpers::e($key) ?>"
                                class="form-control"
                                rows="4"
                                maxlength="<?= $maxLen ?>"
                                placeholder="<?= Helpers::e((string) ($question['placeholder'] ?? '')) ?>"
                                <?= $required ? 'required' : '' ?>
                                data-char-counter="counter-<?= Helpers::e($key) ?>"
                            ><?= Helpers::e(is_string($value) ? $value : '') ?></textarea>
                            <div class="char-counter" id="counter-<?= Helpers::e($key) ?>">0 / <?= $maxLen ?></div>
                        <?php endif; ?>
                    </fieldset>

                    <?php if ($error !== null): ?>
                        <p class="field-error" role="alert"><?= Helpers::e($error) ?></p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <div class="form-footer">
                <button type="submit" class="btn btn-primary">Odeslat odpovědi</button>
                <span class="required-note"><span class="required-mark">*</span> Povinná otázka</span>
            </div>
        </form>
    <?php endif; ?>
</main>

<script src="<?= Helpers::e(Helpers::asset('assets/app.js')) ?>" defer></script>
</body>
</html>
