<?php
declare(strict_types=1);

const DATA_FILE = __DIR__ . '/data/todos.json';

function loadTodos(): array
{
    if (!is_file(DATA_FILE)) {
        return [];
    }
    $data = json_decode((string) file_get_contents(DATA_FILE), true);
    return is_array($data) ? $data : [];
}

function saveTodos(array $todos): void
{
    if (!is_dir(dirname(DATA_FILE))) {
        mkdir(dirname(DATA_FILE), 0775, true);
    }
    file_put_contents(DATA_FILE, json_encode(array_values($todos), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$todos = loadTodos();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = $_POST['id'] ?? '';

    switch ($action) {
        case 'add':
            $title = trim((string) ($_POST['title'] ?? ''));
            if ($title !== '') {
                $todos[] = ['id' => bin2hex(random_bytes(6)), 'title' => mb_substr($title, 0, 200), 'done' => false];
            }
            break;
        case 'toggle':
            foreach ($todos as &$t) {
                if ($t['id'] === $id) {
                    $t['done'] = !$t['done'];
                }
            }
            unset($t);
            break;
        case 'delete':
            $todos = array_filter($todos, fn($t) => $t['id'] !== $id);
            break;
        case 'clear':
            $todos = array_filter($todos, fn($t) => !$t['done']);
            break;
    }

    saveTodos($todos);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$remaining = count(array_filter($todos, fn($t) => !$t['done']));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My App – Tâches</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>Mes tâches</h1>

    <form method="post" class="add">
        <input type="hidden" name="action" value="add">
        <input type="text" name="title" placeholder="Nouvelle tâche…" required autofocus maxlength="200">
        <button type="submit">Ajouter</button>
    </form>

    <?php if (!$todos): ?>
        <p class="empty">Aucune tâche pour l'instant.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($todos as $t): ?>
                <li class="<?= $t['done'] ? 'done' : '' ?>">
                    <form method="post">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                        <button class="check" aria-label="Basculer"><?= $t['done'] ? '✓' : '' ?></button>
                    </form>
                    <span><?= e($t['title']) ?></span>
                    <form method="post">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                        <button class="del" aria-label="Supprimer">×</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <footer>
            <span><?= $remaining ?> restante<?= $remaining > 1 ? 's' : '' ?></span>
            <form method="post">
                <input type="hidden" name="action" value="clear">
                <button class="link">Effacer les terminées</button>
            </form>
        </footer>
    <?php endif; ?>

    <p class="meta">PHP <?= PHP_VERSION ?></p>
</main>
</body>
</html>
