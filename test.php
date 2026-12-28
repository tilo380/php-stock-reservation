<?php
declare(strict_types=1);
require __DIR__ . '/fixtures.php';

$db = connectSample();
createSchema($db, true);
$db->query("INSERT INTO inventory VALUES ('SW-24', 3)");

$cases = [
    ['web:1', 'SW-24', 2, 'reserved', 1, 1],
    ['web:1', 'SW-24', 2, 'replayed', 1, 1],
    ['web:1', 'SW-24', 1, DomainException::class, 1, 1],
    ['web:1', 'SW-48', 2, DomainException::class, 1, 1],
    ['web:2', 'SW-24', 2, UnderflowException::class, 1, 1],
    ['web:3', 'SW-48', 1, UnderflowException::class, 1, 1],
    ['web:4', 'SW-24', 0, InvalidArgumentException::class, 1, 1],
    ['web:6', 'sw-24', 1, UnderflowException::class, 1, 1],
    ['web:7', 'SW-24', -1, InvalidArgumentException::class, 1, 1],
    ['', 'SW-24', 1, InvalidArgumentException::class, 1, 1],
    ['web:5', 'SW-24', 1, 'reserved', 0, 2],
    ['web:5', 'SW-24', 1, 'replayed', 0, 2],
];
foreach ($cases as $i => [$event, $sku, $qty, $expected, $stock, $rows]) {
    try {
        $actual = reserve($db, $event, $sku, $qty);
    } catch (DomainException | UnderflowException | InvalidArgumentException $e) {
        $actual = $e::class;
    }
    $left = (int) $db->query('SELECT available FROM inventory')->fetch_row()[0];
    $count = (int) $db->query('SELECT COUNT(*) FROM reservations')->fetch_row()[0];
    if ([$actual, $left, $count] !== [$expected, $stock, $rows]) {
        throw new RuntimeException("Case $i failed: $actual, $left left, $count reservations");
    }
}
echo count($cases) . " checks passed on PHP " . PHP_VERSION . " / " . $db->server_info . PHP_EOL;
