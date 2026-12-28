<?php
declare(strict_types=1);

require_once __DIR__ . '/reserve.php';

function connectSample(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli('127.0.0.1', 'sample', getenv('DB_PASSWORD'), 'sample', (int) getenv('DB_PORT'));
    $db->set_charset('utf8mb4');
    return $db;
}

function createSchema(mysqli $db, bool $temporary): void
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    if ($temporary) {
        $sql = str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $sql);
    }
    foreach (explode(';', trim($sql, " \n;")) as $statement) {
        $db->query($statement);
    }
}
