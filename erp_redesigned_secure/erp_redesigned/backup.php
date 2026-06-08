<?php
include 'db.php';

if (getenv('ALLOW_BACKUP') !== '1') {
    http_response_code(403);
    exit('Database backup is disabled.');
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Admin access required.');
}

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir) && !mkdir($backupDir, 0750, true)) {
    error_log('Failed to create backup directory: ' . $backupDir);
    die('Unable to prepare backup directory.');
}

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'erpjadi';

$timestamp = date('Ymd_His');
$backupFile = $backupDir . DIRECTORY_SEPARATOR . "erp_backup_{$timestamp}.sql";

$cmdParts = [
    'mysqldump',
    '-h' . escapeshellarg($db_host),
    '-u' . escapeshellarg($db_user),
];

if ($db_pass !== '') {
    $cmdParts[] = '-p' . escapeshellarg($db_pass);
}

$cmdParts[] = escapeshellarg($db_name);
$command = implode(' ', $cmdParts) . ' > ' . escapeshellarg($backupFile);
exec($command, $output, $status);

if ($status !== 0) {
    error_log('Database backup failed: ' . implode('\n', $output));
    die('Backup failed. Check server logs for details.');
}

log_activity($conn, $_SESSION['user_id'], 'backup_created', 'Backup file created: ' . basename($backupFile));

header('Content-Type: text/plain');
echo "Backup created successfully:\n";
echo "File: backups/" . basename($backupFile) . "\n";
