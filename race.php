<?php
declare(strict_types=1);

require __DIR__ . '/fixtures.php';

// Run only on a fresh disposable database. CREATE TABLE fails if a table exists.
if (($argv[1] ?? '') === 'worker') {
    $db = connectSample();
    echo "ready\n";
    if (fgets(STDIN) !== "go\n") {
        exit(1);
    }
    try {
        echo reserve($db, $argv[2], $argv[3], 1);
    } catch (UnderflowException $e) {
        echo 'unavailable';
    }
    exit;
}
if (($argv[1] ?? '') !== '--disposable') {
    exit("Use an empty disposable sample database and pass --disposable.\n");
}

$db = connectSample();
createSchema($db, false);
foreach (['distinct', 'duplicate'] as $sku) {
    $db->execute_query('INSERT INTO inventory VALUES (?, 1)', [$sku]);
    $workers = [];
    foreach ([1, 2] as $i) {
        $event = $sku === 'duplicate' ? 'shared' : "order-$i";
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', $event, $sku],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR], $pipes);
        if (!is_resource($process) || fgets($pipes[1]) !== "ready\n") {
            throw new RuntimeException('Worker failed to start');
        }
        $workers[] = [$process, $pipes[0], $pipes[1]];
    }
    // Both clients are connected before either is allowed to reserve.
    foreach ($workers as [, $in]) {
        fwrite($in, "go\n");
        fclose($in);
    }
    $results = [];
    foreach ($workers as [$process, , $out]) {
        $results[] = stream_get_contents($out);
        fclose($out);
        if (proc_close($process) !== 0) {
            throw new RuntimeException('Reservation worker failed');
        }
    }
    sort($results);
    $expected = $sku === 'distinct' ? ['reserved', 'unavailable'] : ['replayed', 'reserved'];
    $stock = $db->execute_query('SELECT available FROM inventory WHERE sku = ?', [$sku])->fetch_row();
    $rows = $db->execute_query('SELECT COUNT(*) FROM reservations WHERE sku = ?', [$sku])->fetch_row();
    if ($results !== $expected || (int) $stock[0] !== 0 || (int) $rows[0] !== 1) {
        throw new RuntimeException("Unexpected result for $sku");
    }
    echo "$sku: " . implode(' + ', $results) . ", one reservation, zero left\n";
}
