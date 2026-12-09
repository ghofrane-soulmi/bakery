# Deploying Atelier Dorée (free: Oracle Cloud + DuckDNS + Docker)

The whole stack runs from `docker-compose.yml`:

| Container   | Role                                                        |
|-------------|-------------------------------------------------------------|
| `web`       | FrankenPHP (Caddy + PHP): site, back-office, automatic HTTPS |
| `queue`     | e-mails and back-office notifications                        |
| `reverb`    | WebSocket server (live oven, live orders), proxied on `/app` |
| `scheduler` | nightly stock reset (`oven:reset-stock`, 00:01)              |
| `migrate`   | runs migrations on each deploy, then exits                   |
| `mysql`     | MySQL 8.4, data kept in a Docker volume                      |

Uploaded files (`storage/`), the database and the HTTPS certificates live in named volumes, so they survive rebuilds.

## 1. Server (Oracle Cloud "Always Free")

1. Create an account at <https://www.oracle.com/cloud/free/> (a card is asked for identity checks; Always Free resources are not billed).
2. **Compute → Instances → Create instance**
   - Image: **Ubuntu 24.04**
   - Shape: **Ampere `VM.Standard.A1.Flex`**, e.g. 2 OCPU / 12 GB (Always Free eligible)
   - Download the generated SSH private key.
   - If you get "out of capacity", try another availability domain or retry later.
3. **Open ports 80 and 443**: instance → Subnet → Security List → *Add Ingress Rules*:
   source `0.0.0.0/0`, TCP, destination ports `80,443`.
4. Note the instance's **public IP**.

## 2. Free domain (DuckDNS)

1. Sign in at <https://www.duckdns.org> (GitHub login works).
2. Create a subdomain, e.g. `atelier-doree` → `atelier-doree.duckdns.org`.
3. Put the server's public IP in the *current ip* field and click *update ip*.

## 3. Install Docker on the server

```bash
ssh -i <your-key> ubuntu@<server-ip>

# Oracle's Ubuntu image blocks ports with iptables, on top of the security list:
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p udp --dport 443 -j ACCEPT
sudo netfilter-persistent save

curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker ubuntu
exit   # log in again so the docker group applies
```

## 4. First deploy

```bash
git clone https://github.com/ghofrane-soulmi/bakery.git atelier-doree
cd atelier-doree
cp .env.production.example .env
nano .env
```

In `.env`, replace every `change-me`:

- `APP_KEY`: run `echo "base64:$(openssl rand -base64 32)"` and paste the result
- `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `HASHIDS_SALT`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`: one `openssl rand -hex 24` each
- `SEED_USER_PASSWORD`: the password of the demo back-office accounts
- your domain in `APP_URL`, `SERVER_NAME`, `VITE_REVERB_HOST`, `MAIL_FROM_ADDRESS`

Then:

```bash
docker compose up -d --build
docker compose logs -f web      # Ctrl+C to leave; first build takes a few minutes
```

Open `https://<your-subdomain>.duckdns.org`. The back-office is at `/admin`:
`admin@atelier-doree.test`, `boulanger@atelier-doree.test`, `vendeur@atelier-doree.test`, password = `SEED_USER_PASSWORD`.

## 5. Updating

```bash
cd atelier-doree
git pull
docker compose up -d --build
```

`migrate` runs the new migrations before the other containers restart.

## Useful commands

```bash
docker compose ps                              # status of every container
docker compose logs -f queue                   # logs of one role
docker compose exec web php artisan tinker     # artisan in the running app
docker compose exec mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" atelier_doree' > backup.sql
```

## Real e-mails

By default e-mails go to the logs (`MAIL_MAILER=log`). To send them, create a free SMTP account (e.g. Brevo, 300 e-mails/day), then set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and run `docker compose up -d`.

## Running the production stack locally

```bash
docker compose --env-file .env.docker.local -p atelier up -d --build
```

with a `.env.docker.local` based on `.env.production.example` plus `SERVER_NAME=:80`, `HTTP_PORT=8095`, `ENV_FILE=.env.docker.local`, `VITE_REVERB_HOST=localhost`, `VITE_REVERB_PORT=8095`, `VITE_REVERB_SCHEME=http`, `SESSION_SECURE_COOKIE=false`. The site is then on <http://localhost:8095>.
