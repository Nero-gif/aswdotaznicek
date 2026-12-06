<?php

declare(strict_types=1);

use App\Database;
use App\Helpers;
use App\SurveyRepository;

$app = require dirname(__DIR__) . '/src/bootstrap.php';
/** @var array<string, mixed>|null $config */
$config = $app['config'];
/** @var array<int, array<string, mixed>> $questions */
$questions = $app['questions'];
$setupError = $app['setupError'];

$passwordHash = (string) ($config['admin']['password_hash'] ?? '');
$authError = null;
$dbError = null;
$isAuthenticated = !empty($_SESSION['admin_authenticated']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $setupError === null) {
    $action = (string) ($_POST['action'] ?? '');

    if (!Helpers::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $authError = 'Neplatný bezpečnostní token. Zkuste to prosím znovu.';
    } elseif ($action === 'logout') {
        unset($_SESSION['admin_authenticated']);
        header('Location: results.php', true, 303);
        exit;
    } elseif ($action === 'login') {
        $password = (string) ($_POST['password'] ?? '');
        if ($passwordHash !== '' && password_verify($password, $passwordHash)) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            header('Location: results.php', true, 303);
            exit;
        }
        $authError = 'Nesprávné heslo.';
    } elseif ($action === 'delete_response' && $isAuthenticated && $passwordHash !== '' && $config !== null) {
        $responseId = filter_var($_POST['response_id'] ?? null, FILTER_VALIDATE_INT);
        if ($responseId === false || $responseId <= 0) {
            $dbError = 'Neplatné ID odpovědi ke smazání.';
        } else {
            try {
                $pdo = Database::connect($config['db']);
                $repo = new SurveyRepository($pdo);
                $deleted = $repo->deleteResponse((int) $responseId);
                header('Location: results.php?deleted=' . ($deleted ? '1' : '0'), true, 303);
                exit;
            } catch (Throwable $e) {
                $dbError = !empty($config['app']['debug'])
                    ? 'Chyba databáze: ' . $e->getMessage()
                    : 'Odpověď se nepodařilo smazat.';
            }
        }
    }
}

$summary = null;
$allResponses = [];
$exportColumns = [];

if ($setupError === null && $config !== null && $passwordHash !== '' && $isAuthenticated) {
    try {
        $pdo = Database::connect($config['db']);
        $repo = new SurveyRepository($pdo);
        $exportColumns = $repo->getExportColumns($questions);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $rows = $repo->getAllResponsesForExport($questions);

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="dotaznik-odpovedi-' . date('Y-m-d') . '.csv"');

            $out = fopen('php://output', 'wb');
            if ($out !== false) {
                // UTF-8 BOM pro správné otevření diakritiky v Excelu
                fwrite($out, "\xEF\xBB\xBF");

                $headers = ['ID', 'Datum odeslání'];
                foreach ($exportColumns as $col) {
                    $headers[] = $col['label'];
                }
                fputcsv($out, $headers, ';');

                $sanitizeCsvCell = static function (string $val): string {
                    if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'" . $val;
                    }
                    return $val;
                };

                foreach ($rows as $row) {
                    $line = [(string) $row['id'], $row['created_at']];
                    foreach ($exportColumns as $col) {
                        $line[] = $sanitizeCsvCell((string) ($row['answers'][$col['key']] ?? ''));
                    }
                    fputcsv($out, $line, ';');
                }
                fclose($out);
            }
            exit;
        }

        $summary = $repo->getSummary($questions);
        $allResponses = $repo->getAllResponsesForExport($questions);
    } catch (Throwable $e) {
        $dbError = !empty($config['app']['debug'])
            ? 'Chyba databáze: ' . $e->getMessage()
            : 'Nepodařilo se načíst výsledky z databáze.';
    }
}

$csrfToken = Helpers::csrfToken();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Výsledky dotazníku</title>
    <?= Helpers::themeInitScript() ?>
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::asset('assets/style.css')) ?>">
</head>
<body>
<main class="container container-wide">
    <header class="card header-card">
        <div class="header-top">
            <span class="badge">Administrace</span>
            <div class="header-links">
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Změnit motiv">
                    Změnit motiv
                </button>
                <a href="index.php" class="muted-link">&larr; Zpět na dotazník</a>
                <?php if ($isAuthenticated && $passwordHash !== ''): ?>
                    <form method="post" action="results.php" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="link-button">Odhlásit se</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <h1>Přehled odpovědí</h1>
    </header>

    <?php if ($setupError !== null): ?>
        <section class="card alert alert-error">
            <p><?= Helpers::e($setupError) ?></p>
        </section>
    <?php elseif ($passwordHash === ''): ?>
        <section class="card alert alert-error">
            <h2>Přehled výsledků je uzamčen</h2>
            <p>Pro zpřístupnění výsledků nastavte v <code>config/config.php</code> hodnotu <code>admin.password_hash</code>.</p>
        </section>
    <?php elseif (!$isAuthenticated): ?>
        <section class="card login-card">
            <h2>Přihlášení</h2>
            <?php if ($authError !== null): ?>
                <div class="alert alert-error"><?= Helpers::e($authError) ?></div>
            <?php endif; ?>
            <form method="post" action="results.php" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                <input type="hidden" name="action" value="login">
                <label for="admin-password" class="question-title">Heslo administrátora</label>
                <input type="password" id="admin-password" name="password" class="form-control" required autofocus>
                <button type="submit" class="btn btn-primary">Přihlásit se</button>
            </form>
        </section>
    <?php elseif ($dbError !== null): ?>
        <section class="card alert alert-error">
            <p><?= Helpers::e($dbError) ?></p>
        </section>
    <?php elseif ($summary !== null): ?>
        <?php if (isset($_GET['deleted'])): ?>
            <?php if ($_GET['deleted'] === '1'): ?>
                <div class="alert alert-success" role="status">Odpověď byla úspěšně smazána.</div>
            <?php else: ?>
                <div class="alert alert-error" role="alert">Odpověď se nepodařilo najít nebo už byla smazána.</div>
            <?php endif; ?>
        <?php endif; ?>

        <section class="card stats-overview">
            <div class="stat-box">
                <span class="stat-label">Celkem odpovědí</span>
                <strong class="stat-value"><?= (int) $summary['total_responses'] ?></strong>
            </div>
            <div class="stat-box">
                <span class="stat-label">Poslední odpověď</span>
                <strong class="stat-value stat-value-sm">
                    <?= $summary['last_response_at'] !== null ? Helpers::e($summary['last_response_at']) : 'Zatím žádná' ?>
                </strong>
            </div>
            <div class="stat-actions">
                <a href="results.php?export=csv" class="btn btn-secondary">Stáhnout CSV</a>
            </div>
        </section>

        <?php foreach ($questions as $question): ?>
            <?php
            $key = (string) $question['key'];
            $type = (string) $question['type'];
            $qStat = $summary['questions'][$key] ?? [];
            ?>
            <section class="card">
                <h2 class="result-question-title"><?= Helpers::e((string) $question['label']) ?></h2>
                <p class="question-help">Počet odpovědí: <?= (int) ($qStat['count'] ?? 0) ?></p>

                <?php if (in_array($type, ['radio', 'select', 'checkbox'], true)): ?>
                    <?php $totalBase = max(1, (int) ($qStat['count'] ?? 0)); ?>
                    <div class="bars">
                        <?php foreach (($qStat['options'] ?? []) as $opt): ?>
                            <?php $pct = (int) round(($opt['count'] / $totalBase) * 100); ?>
                            <div class="bar-row">
                                <div class="bar-meta">
                                    <span><?= Helpers::e((string) $opt['label']) ?></span>
                                    <span><?= (int) $opt['count'] ?> (<?= $pct ?> %)</span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($qStat['other_texts'])): ?>
                        <div class="other-summary">
                            <strong>Uvedené odpovědi „Jiné“:</strong>
                            <ul>
                                <?php foreach ($qStat['other_texts'] as $otherTxt): ?>
                                    <li><?= Helpers::e((string) $otherTxt) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                <?php elseif ($type === 'scale'): ?>
                    <p class="average-badge">
                        Průměr:
                        <strong><?= $qStat['average'] !== null ? Helpers::e((string) $qStat['average']) : '–' ?></strong>
                    </p>
                    <?php $totalScale = max(1, (int) ($qStat['count'] ?? 0)); ?>
                    <div class="bars">
                        <?php foreach (($qStat['distribution'] ?? []) as $num => $count): ?>
                            <?php
                            $pct = (int) round(($count / $totalScale) * 100);
                            $scaleLabel = (string) ($question['scale_labels'][$num] ?? '');
                            ?>
                            <div class="bar-row">
                                <div class="bar-meta">
                                    <span><?= (int) $num ?><?= $scaleLabel !== '' ? ' – ' . Helpers::e($scaleLabel) : '' ?></span>
                                    <span><?= (int) $count ?> (<?= $pct ?> %)</span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($type === 'matrix_scale'): ?>
                    <div class="matrix-summary-list">
                        <?php foreach (($qStat['rows'] ?? []) as $rowStat): ?>
                            <?php $totalRow = max(1, (int) ($rowStat['count'] ?? 0)); ?>
                            <div class="matrix-summary-item">
                                <div class="matrix-summary-head">
                                    <strong><?= Helpers::e((string) $rowStat['label']) ?></strong>
                                    <span>Průměr: <strong><?= $rowStat['average'] !== null ? Helpers::e((string) $rowStat['average']) : '–' ?></strong></span>
                                </div>
                                <div class="bars">
                                    <?php foreach (($rowStat['distribution'] ?? []) as $num => $count): ?>
                                        <?php $pct = (int) round(($count / $totalRow) * 100); ?>
                                        <div class="bar-row">
                                            <div class="bar-meta">
                                                <span>Hodnota <?= (int) $num ?></span>
                                                <span><?= (int) $count ?> (<?= $pct ?> %)</span>
                                            </div>
                                            <div class="bar-track">
                                                <div class="bar-fill" style="width: <?= $pct ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php elseif (in_array($type, ['text', 'textarea'], true)): ?>
                    <?php $recent = $qStat['recent'] ?? []; ?>
                    <?php if ($recent === []): ?>
                        <p class="muted-text">Zatím žádné textové odpovědi.</p>
                    <?php else: ?>
                        <ul class="text-answers">
                            <?php foreach ($recent as $item): ?>
                                <li>
                                    <p><?= nl2br(Helpers::e((string) $item['text'])) ?></p>
                                    <small><?= Helpers::e((string) $item['created_at']) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <?php if ($allResponses !== []): ?>
            <section class="card" id="responses-table">
                <h2 class="result-question-title">Jednotlivé odpovědi (tabulka)</h2>
                <div class="table-wrap">
                    <table class="results-table">
                        <thead>
                        <tr>
                            <th>Akce</th>
                            <th>ID</th>
                            <th>Datum</th>
                            <?php foreach ($exportColumns as $col): ?>
                                <th><?= Helpers::e($col['key']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($allResponses as $resp): ?>
                            <tr>
                                <td class="table-action-cell">
                                    <form
                                        method="post"
                                        action="results.php"
                                        class="inline-form"
                                        data-confirm="Opravdu chcete smazat odpověď #<?= (int) $resp['id'] ?>?"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete_response">
                                        <input type="hidden" name="response_id" value="<?= (int) $resp['id'] ?>">
                                        <button type="submit" class="btn-delete">Smazat</button>
                                    </form>
                                </td>
                                <td>#<?= (int) $resp['id'] ?></td>
                                <td><?= Helpers::e($resp['created_at']) ?></td>
                                <?php foreach ($exportColumns as $col): ?>
                                    <td><?= Helpers::e((string) ($resp['answers'][$col['key']] ?? '–')) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
<script src="<?= Helpers::e(Helpers::asset('assets/app.js')) ?>" defer></script>
</body>
</html>
