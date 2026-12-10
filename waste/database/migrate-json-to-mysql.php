<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

define('APP_SKIP_BOOTSTRAP', true);
require_once dirname(__DIR__) . '/config.php';

try {
    if (!is_file($dataFile) || !is_readable($dataFile)) {
        throw new RuntimeException('data.json is missing or unreadable; migration stopped without changing MySQL.');
    }

    $contents = file_get_contents($dataFile);
    if ($contents === false) {
        throw new RuntimeException('Could not read data.json; migration stopped without changing MySQL.');
    }

    $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('data.json must contain a JSON object at its root.');
    }
    normalizeDataArrays($data);

    $pdo = databaseConnection();
    $pdo->beginTransaction();
    try {
        $existing = $pdo->query('SELECT id FROM app_state WHERE id = 1 FOR UPDATE')->fetchColumn();
        if ($existing !== false) {
            throw new RuntimeException('MySQL already contains app data; migration refuses to overwrite it.');
        }

        $statement = $pdo->prepare('INSERT INTO app_state (id, payload) VALUES (1, ?)');
        $statement->execute([encodeStoredData($data)]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    $counts = [];
    foreach (array_keys(emptyDataStructure()) as $collection) {
        $counts[] = $collection . '=' . count($data[$collection]);
    }
    echo 'Migrated data.json into MySQL (' . implode(', ', $counts) . ').' . PHP_EOL;
    echo 'data.json was left unchanged as a backup.' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Migration failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
