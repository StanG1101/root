# StockFlow

A small PHP 8.4 and MariaDB inventory importer. A marketplace may deliver an order twice, or two buyers may order the final switch at the same time. This sample handles both cases with plain MySQLi and InnoDB.

**Start with [recordSale](Inventory.php)** for the transaction, then [tests.php](tests.php) for the eight-process stock test. [sync.php](sync.php) reads a simulated marketplace over HTTP. All orders and products are fictional.

## Live database demo

Run `docker compose up -d --build --wait web` from a fresh checkout, then open [the local dashboard](http://127.0.0.1:8174/). The dashboard calls PHP over HTTP. Each visitor has an isolated stock allocation in MariaDB. The eight-buyer button resets the allocation and sends eight requests for one unit. Only one transaction should succeed. Reload to read the stored balance. Attempt history and CSV exports are tab-local.

[Deployment notes](deploy/README.md) cover serving the demo under /stockflow/ with Nginx, cleanup and rollback. The dashboard requires a new database or an inventory.created_at timestamp column with a CURRENT_TIMESTAMP default for the cleanup job.

## Offline walkthrough

Download [StockFlow.html](StockFlow.html) with GitHub’s **Download raw file** button and open the saved file in a browser. Click **Import batch** twice. The second delivery leaves both balances unchanged. Change the quantity on the same line ID to see a conflict, or start the last-unit scenario and export the attempt history.

This English/Spanish walkthrough uses local fixtures and sequential JavaScript. It never calls the database. Run the PHP tests below to exercise real concurrent writes.

## Run locally

With Docker Compose v2, run from this directory.

```sh
docker compose build app
docker compose up -d --wait db market
docker compose run --rm app php tests.php
docker compose run --rm app
docker compose run --rm app
```

On a fresh database the first import prints two applied lines. The second prints two duplicates. SW-24 goes from 5 to 3 units and AP-6 from 2 to 1. Check the rows with:

```sh
docker compose exec db mariadb -udemo -plocal-demo-only stockflow -e 'SELECT * FROM inventory; SELECT * FROM sales;'
```

Use `docker compose down` to stop. Add `-v` only to discard the demo database. Only the optional web service binds a host port, on loopback. The credentials are for this local demo only.

## Decision notes

- An order line, not the entire feed, is the transaction boundary. The upstream line ID must be stable and unique across marketplaces. An identical retry is safe. Reusing the ID for a different SKU or quantity raises a conflict.
- A conditional debit holds the product row lock until commit. If stock runs out or a SKU is unknown, rollback also releases the line ID for a later retry. No pre-read of stock is needed.
- The importer stops on the first failure. Committed lines survive. A scheduled retry can replay the feed safely. For a real integration I would add authenticated requests, pagination, bounded retries for transient errors and a queue for rejected lines. This sample does not handle cancellations or refunds.

For a local cron run every five minutes with the services running, replace the directory below with your checkout path.

```cron
*/5 * * * * cd /path/to/stockflow && docker compose run --rm -T --no-deps app
```

## Verification and authorship

Created with OpenAI Codex as an AI-assisted portfolio exercise. No employer code or data is included. The PHP tests and HTTP replay were run directly with PHP 8.4 and MariaDB 11.8. The Compose setup is provided for reproduction.
