<?php
/**
 * Скрипт cron для LiveOpencart AutoModel.
 *
 * Заполняет пустые значения model по шаблону MMM-NNNNNN, где:
 * MMM     - manufacturer_id, дополненный слева нулями до 3 знаков
 * NNNNNN  - product_id, дополненный слева нулями до 6 знаков
 */

error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

// Необязательно: укажите ключ прямо в этом файле, если переменные окружения недоступны.
$embeddedCronKey = '';

if (!defined('DB_DRIVER') || DB_DRIVER !== 'mysqli') {
    http_response_code(500);
    echo "Unsupported DB driver. Only mysqli is supported.\n";
    exit(1);
}

$isCli = (PHP_SAPI === 'cli');
$providedKey = '';

if ($isCli) {
    $options = getopt('', ['key::', 'dry-run']);
    if (is_array($options) && isset($options['key'])) {
        $providedKey = (string)$options['key'];
    }
    $isDryRun = is_array($options) && array_key_exists('dry-run', $options);
} else {
    $providedKey = isset($_GET['key']) ? (string)$_GET['key'] : '';
    $isDryRun = isset($_GET['dry_run']) && (string)$_GET['dry_run'] === '1';
}

$requiredKey = $embeddedCronKey;

if (!$isCli) {
    if (!is_string($requiredKey) || $requiredKey === '') {
        http_response_code(403);
        echo "Cron key is not configured in this file.\n";
        exit(1);
    }

    if (!hash_equals($requiredKey, $providedKey)) {
        http_response_code(403);
        echo "Invalid key.\n";
        exit(1);
    }
}

if ($isCli && is_string($requiredKey) && $requiredKey !== '' && !hash_equals($requiredKey, $providedKey)) {
    fwrite(STDERR, "Invalid key.\n");
    exit(1);
}

$port = defined('DB_PORT') && DB_PORT ? (int)DB_PORT : 3306;

$mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, $port);

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo "DB connection failed: " . $mysqli->connect_error . "\n";
    exit(1);
}

$mysqli->set_charset('utf8');

$dbPrefix = DB_PREFIX;
$productTable = $dbPrefix . 'product';

$updateSql = "
    UPDATE `{$productTable}`
    SET `model` = CONCAT(
        LPAD(IFNULL(`manufacturer_id`, 0), 3, '0'),
        '-',
        LPAD(`product_id`, 6, '0')
    )
    WHERE `model` IS NULL OR TRIM(`model`) = ''
";

$countSql = "SELECT COUNT(*) AS cnt FROM `{$productTable}` WHERE `model` IS NULL OR TRIM(`model`) = ''";
$countResult = $mysqli->query($countSql);
$pending = 0;

if ($countResult instanceof mysqli_result) {
    $row = $countResult->fetch_assoc();
    $pending = isset($row['cnt']) ? (int)$row['cnt'] : 0;
    $countResult->free();
}

if ($isDryRun) {
    $mysqli->close();
    echo "dry_run=1\n";
    echo "pending={$pending}\n";
    echo "updated=0\n";
    exit(0);
}

if (!$mysqli->query($updateSql)) {
    http_response_code(500);
    echo "Update failed: " . $mysqli->error . "\n";
    $mysqli->close();
    exit(1);
}

$updated = $mysqli->affected_rows;
$mysqli->close();

echo "pending={$pending}\n";
echo "updated={$updated}\n";
echo "status=ok\n";
