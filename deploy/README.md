# Deploy behind a host Nginx server

This is a disposable portfolio demo. Run it in a new Compose project with a fresh database. For a pre-existing development volume, add inventory.created_at before using cleanup.sql. Do not use production credentials, feeds or data.

1. On a host with Docker Compose v2, check that loopback port 8174 is free. From the repository root, run the following commands.

```sh
printf 'HTTPS_ONLY=1\n' > .env.stockflow
docker compose --env-file .env.stockflow -p stockflow-demo up -d --build --wait web
curl -fsS http://127.0.0.1:8174/ | grep StockFlow
curl -fsS -H 'Content-Type: application/json' -H 'X-StockFlow: 1' -d '{"action":"state"}' http://127.0.0.1:8174/api.php
```

2. Add the rate limit zone in the Nginx http block and the locations from nginx.conf inside the existing HTTPS server. Back up that configuration first. Test with `nginx -t` before reloading. Keep this path out of any reverse proxy cache. Adapt the upstream if Nginx runs in a container.
3. Open /stockflow/ in two private browser sessions. Apply the batch twice and run the last-unit scenario. Check that the other session still has five switches and two access points.
4. Run the following daily from the project directory to purge old demo rows. Browser sessions are limited to 24 hours. Data in this database is synthetic.

```sh
docker compose -p stockflow-demo exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < deploy/cleanup.sql
```

To roll back, remove only the added locations and zone, validate and reload Nginx, then run `docker compose -p stockflow-demo down`. The volume is retained.
