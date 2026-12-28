<?php
declare(strict_types=1);

/**
 * Reserve one order line. The caller supplies a connection with no open
 * transaction. A stable event key is shared by all retries of that line.
 * Requires mysqli strict exception mode and InnoDB. SKU matching is binary.
 */
function reserve(mysqli $db, string $event, string $sku, int $qty): string
{
    if ($qty < 1 || $qty > 2147483647 || trim($event) === '' || strlen($event) > 128
        || trim($sku) === '' || strlen($sku) > 64) {
        throw new InvalidArgumentException('Invalid reservation');
    }

    $db->begin_transaction();
    try {
        try {
            $db->execute_query(
                'INSERT INTO reservations (event_id, sku, quantity) VALUES (?, ?, ?)',
                [$event, $sku, $qty]
            );
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) {
                throw $e;
            }
            // The primary key is the only unique constraint on this table.
            $prior = $db->execute_query(
                'SELECT sku, quantity FROM reservations WHERE event_id = ?',
                [$event]
            )->fetch_assoc();
            if (!$prior || $prior['sku'] !== $sku || (int) $prior['quantity'] !== $qty) {
                throw new DomainException('Event ID reused for different order data');
            }
            $db->rollback();
            return 'replayed';
        }

        // Competing orders cannot both claim the last available unit.
        $db->execute_query(
            'UPDATE inventory SET available = available - ? WHERE sku = ? AND available >= ?',
            [$qty, $sku, $qty]
        );
        if ($db->affected_rows !== 1) {
            throw new UnderflowException('Unknown SKU or insufficient stock');
        }
        $db->commit();
        return 'reserved';
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
