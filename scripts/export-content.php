<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php scripts/export-content.php path-to-private-output.sql\n");
    exit(1);
}

require __DIR__ . '/../portfolio/includes/db.php';
$db = getConnection();
$tables = ['profile', 'portfolio_settings', 'education', 'portfolio_content'];
$sql = ["SET NAMES utf8mb4;", "START TRANSACTION;"];
$db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
$db->beginTransaction();
foreach ($tables as $table) {
    $key = $table === 'profile' ? 'id' : 'profile_id';
    $rows = $db->query("SELECT * FROM `$table` WHERE `$key` = 1");
    foreach ($rows as $row) {
        $columns = '`' . implode('`, `', array_keys($row)) . '`';
        $values = array_map(static fn ($value) => $value === null ? 'NULL'
            : "CONVERT(X'" . bin2hex((string) $value) . "' USING utf8mb4)", array_values($row));
        $sql[] = "INSERT INTO `$table` ($columns) VALUES (" . implode(', ', $values) . ');';
    }
}
$db->commit();
$sql[] = 'COMMIT;';
$output = fopen($argv[1], 'xb');
if (!$output) {
    exit(1);
}
fwrite($output, implode("\n", $sql) . "\n");
fclose($output);
