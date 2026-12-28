# Stock reservation in plain PHP

Two sales channels try to reserve the last unit of a SKU. Only one order
can succeed. If the winning channel retries after a timeout, it should get
a successful replay without consuming another unit.

This small example uses PHP 8.2+, mysqli and MariaDB/InnoDB. All sample
data is fictional. It has no framework or Composer dependencies.

## Contract

Call `reserve($db, $event, $sku, $qty)` with a dedicated connection in
mysqli strict exception mode, no open transaction and a positive quantity.
Use a stable event ID scoped to the channel, order and line. Identifiers
are case sensitive.

| Request | Outcome | Inventory change |
| --- | --- | --- |
| New event with sufficient stock | `reserved` | Subtract quantity |
| Same event and payload | `replayed` | None |
| Same event with different data | `DomainException` | None |
| Unknown SKU or insufficient stock | `UnderflowException` | None |
| Invalid input | `InvalidArgumentException` | None |

## How it works

The transaction inserts the event first. A primary key arbitrates
simultaneous deliveries of the same event. A duplicate is only a replay
when both the SKU and quantity match the original reservation.

For different orders, a single conditional UPDATE checks availability and
decrements stock. If no row changes, the transaction rolls back the event
as well. The same request can be retried after replenishment.

## Run the tests

From the repository root with Docker, Bash and PHP CLI with mysqli/mysqlnd:

```sh
bash check.sh
```

The runner starts MariaDB 10.11 on a random loopback port with temporary
credentials, then removes the container on exit. It needs OpenSSL and the
PHP proc_open function. A first run may download the MariaDB image.

- [test.php](test.php) checks 12 cases against temporary tables. Each
  assertion covers the outcome, remaining inventory and reservation count.
- [race.php](race.php) starts two PHP processes on separate connections.
  For two orders competing for one unit it expects one reservation and one
  rejection. For concurrent retries it expects one reservation and one replay.
  Both scenarios finish with exactly one stored reservation and zero stock.

Tested with PHP 8.3.30 and MariaDB 10.11.19.

## Scope

One warehouse and one order line per transaction. Keep event records for
the full retry window. A production integration would need cancellation
events, bounded retries for deadlocks and a policy for multi-line orders.
