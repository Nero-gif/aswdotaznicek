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

$appTitle = (string) ($config['app']['title'] ?? 'Dotazník');
$appSubtitle = (string) ($config['app']['subtitle'] ?? '');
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
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container">
    <header class="card header-card">
        <div class="header-top">
            <span class="badge">Dotazník</span>
            <a href="results.php" class="muted-link">Přehled výsledků</a>
        </div>
        <h1><?= Helpers::e($appTitle) ?></h1>
        <?php if ($appSubtitle !== ''): ?>
            <p class="subtitle"><?= Helpers::e($appSubtitle) ?></p>
        <?php endif; ?>
    </header>

    <?php if ($setupError !== null): ?>
        <section class="card alert alert-error" role="alert">
            <h2>Aplikace vyžaduje nastavení</h2>
            <p><?= Helpers::e($setupError) ?></p>
        </section>
    <?php elseif ($submitted): ?>
        <section class="card success-card" role="status">
            <div class="success-icon" aria-hidden="true">&#10003;</div>
            <h2>Děkujeme za vyplnění!</h2>
            <p>Vaše odpovědi byly úspěšně uloženy do databáze.</p>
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
                ?>
                <section class="card question-card<?= $error !== null ? ' has-error' : '' ?>" id="q-<?= Helpers::e($key) ?>">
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
                        </div>

                    <?php elseif ($type === 'checkbox'): ?>
                        <?php $selectedValues = is_array($value) ? $value : []; ?>
                        <div class="option-list" role="group" aria-label="<?= Helpers::e($label) ?>">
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
                        </div>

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
                        $minLabel = (string) ($question['min_label'] ?? '');
                        $maxLabel = (string) ($question['max_label'] ?? '');
                        ?>
                        <div class="scale-wrapper">
                            <div class="scale-options" role="radiogroup" aria-label="<?= Helpers::e($label) ?>">
                                <?php for ($i = $min; $i <= $max; $i++): ?>
                                    <?php $checked = is_string($value) && $value === (string) $i; ?>
                                    <label class="scale-item">
                                        <input
                                            type="radio"
                                            name="<?= Helpers::e($key) ?>"
                                            value="<?= $i ?>"
                                            <?= $checked ? 'checked' : '' ?>
                                            <?= $required ? 'required' : '' ?>
                                        >
                                        <span><?= $i ?></span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <?php if ($minLabel !== '' || $maxLabel !== ''): ?>
                                <div class="scale-labels">
                                    <span><?= Helpers::e($minLabel) ?></span>
                                    <span><?= Helpers::e($maxLabel) ?></span>
                                </div>
                            <?php endif; ?>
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

<script src="assets/app.js" defer></script>
</body>
</html>
