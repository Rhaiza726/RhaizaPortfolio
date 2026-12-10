<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$username = $argv[1] ?? '';
$outputPath = $argv[2] ?? '';
if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $username) || $outputPath === '') {
    fwrite(STDERR, "Usage: pipe the admin password to php scripts/create-admin.php username path-to-private-output.sql\n");
    exit(1);
}

$password = rtrim(stream_get_contents(STDIN), "\r\n");
if (strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Use a unique password of 16–72 bytes from a password manager.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$sql = "INSERT INTO admin_users (username, password_hash) VALUES ('$username', '$hash');\n";
$output = fopen($outputPath, 'xb');
if (!$output) {
    exit(1);
}
fwrite($output, $sql);
fclose($output);
