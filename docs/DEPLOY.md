# Deploying Atelier Dorée

Two ways, same Docker image:

- **A. Free, no card: Render + Aiven MySQL.** The whole app runs in one container (`CONTAINER_ROLE=all`).
- **B. Any Linux server (VPS): Docker Compose.** One container per role, automatic HTTPS with Caddy.

The app is more than a website: besides PHP it needs a **queue worker** (e-mails, back-office notifications), **Reverb** (WebSocket for the live oven and live orders), the **scheduler** (stock reset at 00:01) and **MySQL**. The image starts each of them according to its role:

| Role        | What runs                                                         |
|-------------|-------------------------------------------------------------------|
| `web`       | FrankenPHP (Caddy + PHP): site, back-office, `/app` → Reverb proxy |
| `queue`     | `queue:work`                                                       |
| `reverb`    | `reverb:start`                                                     |
| `scheduler` | `schedule:work`                                                    |
| `migrate`   | migrations (+ demo seed on an empty database), then exits          |
| `all`       | migrate, then web + queue + reverb + scheduler in one container    |

---

## A. Render (free) + Aiven MySQL (free)

### 1. Database: Aiven

1. Sign up at <https://console.aiven.io> (no card needed for the free plan).
2. **Create service → MySQL → Free plan**, region close to Frankfurt (e.g. `google-europe-west3` or any EU one).
3. When it is running, open the service's **Overview**. You need:
   host, port, user (`avnadmin`), password, database (`defaultdb`), and the **CA certificate** (*Show* → copy the whole text, from `-----BEGIN CERTIFICATE-----` to `-----END CERTIFICATE-----`).

### 2. App: Render

1. Sign up at <https://render.com> with GitHub, and allow access to the `bakery` repository.
2. **New → Blueprint** → choose the repository. Render reads `render.yaml` and asks for the values marked `sync: false`:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | output of `php artisan key:generate --show` (run it in the project folder) |
   | `APP_URL` | `https://atelier-doree.onrender.com` (Render shows the final address; if the name is taken it adds a suffix) |
   | `VITE_REVERB_HOST` | the same host without `https://`, e.g. `atelier-doree.onrender.com` |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from Aiven |
   | `DB_SSL_CA_PEM` | the CA certificate text from Aiven |
   | `SEED_USER_PASSWORD` | password of the 3 demo back-office accounts |

3. **Apply**. The first build takes a few minutes. The first start creates the tables and the demo content.
4. Open the site. Back-office: `/admin`, accounts `admin@atelier-doree.test`, `boulanger@atelier-doree.test`, `vendeur@atelier-doree.test`, password = `SEED_USER_PASSWORD`.

If the final address differs from what you typed in `APP_URL` / `VITE_REVERB_HOST`, fix both, then **Manual Deploy → Clear build cache & deploy** (the WebSocket address is built into the JavaScript).

### Updating

Every push to `main` redeploys automatically.

### Free plan limits

- The service sleeps after 15 minutes without visits; the next visit wakes it up in about a minute. To keep it awake, create a free job on <https://cron-job.org> that calls `https://<your-app>.onrender.com/up` every 10 minutes.
- The disk is not persistent: uploaded cake photos disappear on each redeploy (orders and requests stay in MySQL).
- 512 MB RAM: the image runs 4 PHP threads (`FRANKENPHP_CONFIG=num_threads 4`) and uses about 300 MB.

Using TiDB Cloud instead of Aiven: same `DB_*` values (port `4000`), leave `DB_SSL_CA_PEM` empty and add `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`.

---

## B. Linux server (VPS) with Docker Compose

```bash
curl -fsSL https://get.docker.com | sudo sh        # once
git clone https://github.com/ghofrane-soulmi/bakery.git atelier-doree
cd atelier-doree
cp .env.production.example .env && nano .env      # replace every change-me, put your domain
docker compose up -d --build
```

Ports 80 and 443 must be open; Caddy gets the HTTPS certificate for `SERVER_NAME` by itself.
Storage, database and certificates live in named volumes and survive rebuilds.
Update with `git pull && docker compose up -d --build`.

```bash
docker compose ps                              # status
docker compose logs -f queue                   # logs of one role
docker compose exec web php artisan tinker     # artisan in the running app
docker compose exec mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" atelier_doree' > backup.sql
```

## Real e-mails

By default e-mails go to the logs (`MAIL_MAILER=log`). To send them, use a free SMTP account (e.g. Brevo, 300 e-mails/day): `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`.

## Running the production stack locally

```bash
docker compose --env-file .env.docker.local -p atelier up -d --build
```

with a `.env.docker.local` based on `.env.production.example` plus `SERVER_NAME=:80`, `HTTP_PORT=8095`, `ENV_FILE=.env.docker.local`, `VITE_REVERB_HOST=localhost`, `VITE_REVERB_PORT=8095`, `VITE_REVERB_SCHEME=http`, `SESSION_SECURE_COOKIE=false`. The site is then on <http://localhost:8095>.
