# Panduan deployment FilkomHub (runbook)

Disusun 29 November 2026; **deployment pertama berhasil 30 November 2026** (`main` @ `fc551d3`; versi final yang dievaluasi `main` @ `4bbd407`, https://filkomhub.indonesiacentral.cloudapp.azure.com). Ditulis agar bisa dijalankan langkah demi langkah oleh orang maupun agent
(misalnya Claude Code) dari laptop pengembang lewat SSH. Setiap langkah punya **perintah**, **cek**, dan
**hasil yang diharapkan**. Jangan lanjut ke langkah berikutnya bila cek gagal.

## 0. Gambaran

```
Browser ──HTTPS 443──> Caddy (di VM, sertifikat Let's Encrypt otomatis)
                         └─ HTTP ──> 127.0.0.1:8080 nginx (container) ──> app PHP-FPM (container)
                                                                         ├─ postgres, redis
                                                                         ├─ queue, scheduler
                                                                         └─ ai-service (FastAPI)
```

| Komponen | Isi |
|---|---|
| Server | Azure VM `filkomhub`, resource group `filkomhub-rg`, region Indonesia Central, ukuran B2s_v2 (2 vCPU, 8 GiB), Ubuntu 24.04 LTS, langganan Azure for Students |
| Alamat | IP publik `70.153.86.126`, nama DNS `filkomhub.indonesiacentral.cloudapp.azure.com` |
| Akses SSH | Pengguna `filkom`, kunci privat di laptop `~/.ssh/filkomhub_deploy` (tidak pernah dibagikan) |
| Port terbuka (NSG `filkomhub-nsg`) | 22 (SSH), 80 (HTTP, untuk verifikasi sertifikat), 443 (HTTPS) |
| Kode | Repo privat `Flax9/FilkomHub`, branch `main`, di server pada `/srv/filkomhub` |
| Container | Docker Compose yang sama dengan development (`docker-compose.yml`), konfigurasi produksi lewat `.env` |
| TLS | Caddy di host, port 80/443; nginx container hanya mendengarkan `127.0.0.1:8080` |

Variabel yang dipakai di perintah:

```bash
VM=filkom@70.153.86.126
KEY=~/.ssh/filkomhub_deploy
DOMAIN=filkomhub.indonesiacentral.cloudapp.azure.com
SSH="ssh -i $KEY -o BatchMode=yes $VM"
```

## 1. Aturan untuk agent

| Aturan | Alasan |
|---|---|
| Jangan menampilkan isi `.env` server, kata sandi, atau kunci privat ke chat atau log | Rahasia produksi |
| Minta konfirmasi pengguna sebelum: `migrate:fresh`, `docker compose down -v`, menghapus volume, mengubah NSG, menghentikan atau menghapus VM | Tidak bisa dibatalkan |
| Semua perintah non-interaktif (`-y`, `--force`, `BatchMode=yes`) | Agent tidak bisa menjawab prompt |
| Jalankan cek setiap langkah dan laporkan hasilnya | Kegagalan terlihat lebih awal |
| Kode hanya diambil dari `main` yang sudah lulus verifikasi (`docs/fac/panduan-integrasi.md`) | Server selalu berisi versi yang teruji |

## 2. Prasyarat di repo

| ID | Prasyarat | Status | Cara |
|---|---|---|---|
| P1 | Laravel mempercayai header `X-Forwarded-*` dari proxy, agar URL dan aset dibuat dengan `https://` | **Sudah** (tes `tests/Core/TrustProxiesTest.php`) | Di `bootstrap/app.php`, dalam `withMiddleware`: `$middleware->trustProxies(at: '*');` (aman karena nginx dan app hanya bisa dijangkau lewat Caddy di host yang sama). Berkas bersama: masuk lewat PR ke `main` |
| P2 | Kunci SSH deploy di laptop | Sudah | `~/.ssh/filkomhub_deploy` |
| P3 | VM dan nama DNS | Sudah | Bagian 0 |

## 3. Deployment pertama

### Langkah 1: tes koneksi

```bash
$SSH 'hostname; lsb_release -ds; free -h | sed -n 2p; df -h / | tail -1'
```

Diharapkan: `filkomhub`, `Ubuntu 24.04.x LTS`, RAM ±7,7 GiB, disk ±29 GB.

### Langkah 2: pasang Docker, Git, Caddy

Sudah dijalankan 30 Nov 2026: Docker 29.1, Compose 2.40, Git 2.43, Caddy 2.6.2.

```bash
$SSH 'sudo apt-get update -qq && sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq docker.io docker-compose-v2 git caddy && sudo usermod -aG docker filkom'
$SSH 'docker --version; docker compose version; caddy version'
```

Diharapkan: tiga versi tampil. Setelah `usermod`, sesi SSH berikutnya bisa memakai `docker` tanpa `sudo`.

### Langkah 3: deploy key (akses baca ke repo privat)

Sudah dijalankan 30 Nov 2026: kunci `filkomhub-azure-deploy` ditambahkan ketua dev; `git ls-remote` dari server berhasil.

Deploy key adalah kunci SSH khusus **satu repo** dengan akses **hanya baca**. Server memakainya untuk
`git clone` dan `git pull` tanpa akun atau kata sandi siapa pun. Ini bukan CI/CD.

```bash
$SSH 'test -f ~/.ssh/github_deploy || ssh-keygen -t ed25519 -C "filkomhub-azure-deploy" -f ~/.ssh/github_deploy -N "" -q
printf "Host github.com\n  IdentityFile ~/.ssh/github_deploy\n  IdentitiesOnly yes\n" > ~/.ssh/config; chmod 600 ~/.ssh/config
cat ~/.ssh/github_deploy.pub'
```

**Tindakan pengguna (pemilik repo):** GitHub → repo `Flax9/FilkomHub` → **Settings → Deploy keys → Add
deploy key** → Title `azure-filkomhub` → tempel kunci publik di atas → **biarkan "Allow write access"
tidak dicentang** → Add key.

```bash
$SSH 'ssh -o StrictHostKeyChecking=accept-new -T git@github.com 2>&1 | head -1'
```

Diharapkan: `Hi Flax9/FilkomHub! You've successfully authenticated, but GitHub does not provide shell access.`

### Langkah 4: ambil kode

```bash
$SSH 'sudo mkdir -p /srv/filkomhub && sudo chown filkom:filkom /srv/filkomhub && git clone -b main git@github.com:Flax9/FilkomHub.git /srv/filkomhub && git -C /srv/filkomhub log --oneline -1'
```

Diharapkan: commit terakhir `main` sama dengan `git log --oneline -1 origin/main` di laptop.

### Langkah 5: `.env` produksi

Dibuat di server dari `.env.example`. Kata sandi database dibuat acak dan tidak ditampilkan.

```bash
$SSH 'cd /srv/filkomhub && cp .env.example .env && chmod 600 .env && PW=$(openssl rand -hex 24) && sed -i \
 -e "s|^APP_ENV=.*|APP_ENV=production|" \
 -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
 -e "s|^APP_URL=.*|APP_URL=https://'"$DOMAIN"'|" \
 -e "s|^APP_PORT=.*|APP_PORT=127.0.0.1:8080|" \
 -e "s|^LOG_LEVEL=.*|LOG_LEVEL=info|" \
 -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$PW|" \
 -e "s|^SSO_DRIVER=.*|SSO_DRIVER=dummy|" \
 -e "s|^MAIL_MAILER=.*|MAIL_MAILER=log|" .env && \
 printf "\nFORWARD_DB_PORT=127.0.0.1:5432\nFORWARD_REDIS_PORT=127.0.0.1:6379\nSESSION_SECURE_COOKIE=true\n" >> .env && \
 grep -cE "^(APP_ENV=production|APP_DEBUG=false|APP_PORT=127.0.0.1:8080|FORWARD_DB_PORT=127)" .env'
# PHP-FPM di container berjalan sebagai www-data (UID/GID 82): .env harus bisa dibaca grup itu,
# tetapi tidak oleh pengguna lain. Tanpa ini aplikasi galat 500 "No application encryption key".
$SSH 'cd /srv/filkomhub && sudo chgrp 82 .env && chmod 640 .env && ls -ln .env'
```

Diharapkan: `4`, lalu `.env` berizin `-rw-r-----` dengan grup `82`. Catatan:

| Pengaturan | Alasan |
|---|---|
| `APP_PORT=127.0.0.1:8080`, `FORWARD_DB_PORT=127.0.0.1:5432`, `FORWARD_REDIS_PORT=127.0.0.1:6379` | nginx, PostgreSQL, dan Redis hanya terbuka di dalam VM; dari internet hanya lewat Caddy |
| `SSO_DRIVER=dummy` | Belum ada SSO UB sungguhan; akun demo dipilih di halaman pemilih akun (keterbatasan, lihat bagian 6) |
| `MAIL_MAILER=log` | Email notifikasi tercatat di `storage/logs`, belum dikirim lewat SMTP |
| `APP_KEY` | Dibuat otomatis oleh `docker/php/entrypoint.sh` saat container `app` pertama kali menyala |

### Langkah 6: jalankan container

Pertama kali sekitar 5–10 menit: build image PHP dan `ai-service`, `composer install`, `npm ci` dan
`npm run build`, migrasi dan seeder data demo (semuanya di `entrypoint.sh`).

Image `app`, `queue`, dan `scheduler` sama (`filkomhub-php:dev`). Bila dibangun bersamaan, build gagal
dengan *image already exists*; jadi bangun sekali, lalu nyalakan tanpa build. Pakai `nohup` agar tidak
bergantung pada sesi SSH yang lama.

```bash
$SSH 'cd /srv/filkomhub && nohup sh -c "docker compose build app ai-service && docker compose up -d --no-build" > /tmp/compose-up.log 2>&1 &'
$SSH 'cd /srv/filkomhub && for i in $(seq 1 60); do docker compose exec -T app test -f storage/framework/.ready && break; sleep 10; done; docker compose ps --format "{{.Service}} {{.State}} {{.Health}}"'
```

Diharapkan: tujuh service `running`; `postgres` dan `ai-service` `healthy`.

```bash
$SSH 'curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8080/login; cd /srv/filkomhub && docker compose exec -T app curl -s http://ai-service:8000/health | head -c 120'
```

Diharapkan: `200` dan JSON berisi `"status":"ok"`.

**Penyetelan kinerja (wajib sebelum uji beban dan demo).** Image development memakai PHP-FPM 5 proses.
Penyetelan ini hilang bila container dibuat ulang (`up --build`/`down`); ulangi setelahnya.

```bash
$SSH 'cd /srv/filkomhub && docker compose exec -T app sh -c "sed -i -E \"s/^pm.max_children = .*/pm.max_children = 24/; s/^pm.start_servers = .*/pm.start_servers = 8/; s/^pm.min_spare_servers = .*/pm.min_spare_servers = 4/; s/^pm.max_spare_servers = .*/pm.max_spare_servers = 12/\" /usr/local/etc/php-fpm.d/www.conf && kill -USR2 1 && php artisan optimize"'
```

### Langkah 7: HTTPS dengan Caddy

```bash
$SSH 'printf "%s {\n\tencode gzip\n\treverse_proxy 127.0.0.1:8080\n}\n" '"$DOMAIN"' | sudo tee /etc/caddy/Caddyfile >/dev/null && sudo systemctl reload caddy && sleep 20 && sudo journalctl -u caddy --since "2 min ago" --no-pager | grep -E "certificate obtained|error" | tail -3'
```

Diharapkan: `certificate obtained successfully`. Tanpa gerbang akses (keputusan B, bagian 6).

### Langkah 8: verifikasi dari laptop

```bash
curl -s -o /dev/null -w "login %{http_code}\n" https://$DOMAIN/login
curl -s -o /dev/null -w "http->https %{http_code} %{redirect_url}\n" http://$DOMAIN/login
curl -s https://$DOMAIN/login | grep -c 'src="http://'          # harus 0 (tanpa mixed content)
openssl s_client -connect $DOMAIN:443 -tls1_2 </dev/null 2>/dev/null | grep -E "Protocol|Cipher" | head -2
openssl s_client -connect $DOMAIN:443 -tls1_1 </dev/null 2>&1 | grep -ciE "alert|error"   # >0: TLS 1.1 ditolak
```

Diharapkan: login `200`; HTTP dialihkan ke HTTPS; `0` aset `http://`; TLS 1.2 atau 1.3 diterima, TLS 1.1
ditolak (bukti PLT-NF-05 dan FAC-NF-01 untuk sisi transport).

Lalu uji asap di browser: buka `https://DOMAIN`, masuk sebagai Rani, buka Ruang, booking F2.3, cek notifikasi
di Portal, buka Dasbor studi Advisor.

### Langkah 9: uji kinerja (FAC-NF-02/03, PLT-NF-01)

Hasil resmi 30 Nov 2026 (VM B2s_v2, 2 vCPU). k6 dijalankan **di dalam VM** lewat Caddy HTTPS lokal, agar hasil tidak
tercemar jaringan; k6 ikut memakai CPU VM yang sama sehingga hasil konservatif. Pola wajar: jeda 8–24 s antar halaman;
ramp 1 menit, tahan 3 menit. Semua pemeriksaan isi lulus 100% dan sesi tidak hilang. Bukti: `_aset/kinerja/server/*.json`.

| Modul | Pengguna | P95 | Gagal | Beban VM sesudah | Target | Hasil |
|---|---|---|---|---|---|---|
| POR (beranda, kalender, notifikasi, tiket) | 200 | 70–87 ms | 0% | 0,8 | ≤ 2 s (POR-NF-01) | Lulus |
| FAC (cari, detail, formulir) | 300 | 137–148 ms | 0% | 1,1 | ≤ 2 s (FAC-NF-02/03) | **Lulus** |
| ADV (dasbor, rencana) + rekomendasi AI | 100 | 94–103 ms; AI 177 ms | 0% | 0,7 | ≤ 2 s; AI ≤ 5 s (ADV-NF-01) | Lulus |
| ADV + rekomendasi AI | 500 | 10,2–10,4 s; AI 19,9 s | 0% | 18,6 (CPU jenuh) | ≤ 2 s; AI ≤ 5 s (ADV-NF-05) | **Tidak lulus** |
| POR chatbot (Playwright, 1 pengguna, 20 pertanyaan) | 1 | 384 ms (median 256) | 0 | – | ≤ 3 s (POR-NF-14) | Lulus (tanpa beban bersamaan) |

Kesimpulan: target platform terpenuhi untuk FAC 300, POR 200, dan ADV 100; **ADV 500 (masa KRS) tidak terpenuhi** pada VM
2 vCPU karena CPU jenuh. Rencana: VM ≥ 4 vCPU non-burstable atau skala horizontal, cache, dan worker AI terpisah.
Rincian di `docs/fac/testing-report.md` bagian 6.2 dan `docs/quality-evaluation.md`.

Cara uji (di dalam VM, lewat SSH). Salin skrip ke `/tmp/k6` di VM, lalu:

```bash
# $USERS = daftar id mahasiswa/dosen (query di bawah); $DOMAIN dipetakan ke 127.0.0.1 agar lewat Caddy lokal
docker run --rm --network host --add-host $DOMAIN:127.0.0.1 -v /tmp/k6:/k6 grafana/k6 run \
  -e BASE=https://$DOMAIN -e USERS=$USERS -e VUS=300 -e TAHAN=3m -e THINK=8 \
  --summary-export /k6/fac-300-server.json /k6/ketersediaan.js
# THINK=8: jeda 8-24 s (pola pengguna wajar); THINK=1: jeda 1-3 s (beban berat, tidak dipakai sebagai hasil resmi)
```

Daftar id pengguna:

```bash
USERS=$($SSH 'cd /srv/filkomhub && docker compose exec -T postgres psql -U filkomhub -d filkomhub -tA -c "select string_agg(id::text, '"','"') from core.users where role in ('"'mahasiswa','dosen'"')"' | tr -d '\r')
```

Diharapkan: ambang `p(95)<2000` untuk halaman cari, detail, dan formulir lulus, `http_req_failed < 1%`.

**Catatan penting**: uji dari laptop ke Azure dapat tercemar jaringan (koneksi diputus walau server menganggur; di sini
log Caddy mencatat "aborting with incomplete response" dan beban server hanya 0,14–0,57). Pengukuran awal FAC 300
dari laptop (P95 13–33 s) karena itu tidak dipakai (TMN-11). Jalankan k6 dari dalam VM atau dari VM lain di region yang
sama, dan periksa `uptime` server selama uji untuk membedakan server jenuh dari jaringan bermasalah.

## 4. Pembaruan setelah PR di-merge ke `main`

```bash
$SSH 'cd /srv/filkomhub && git pull --ff-only && git log --oneline -1'
# Bila Dockerfile, docker-compose.yml, atau ai-service/requirements.txt berubah:
$SSH 'cd /srv/filkomhub && docker compose up -d --build'
# Selalu:
$SSH 'cd /srv/filkomhub && docker compose exec -T app sh -c "composer install --no-interaction --prefer-dist -q && npm ci --no-audit --no-fund --silent && npm run build >/dev/null && php artisan migrate --force && php artisan optimize:clear" && docker compose restart queue scheduler'
$SSH 'curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8080/login'
```

Diharapkan: `200`. Bila rekan menambah seeder data demo baru, jalankan seeder itu dengan
`php artisan db:seed --class=... --force`, bukan `migrate:fresh`.

## 5. Operasi lain

| Operasi | Perintah | Catatan |
|---|---|---|
| Lihat log aplikasi | `$SSH 'cd /srv/filkomhub && docker compose logs --tail 100 app'` | |
| Lihat email yang "terkirim" | `$SSH 'cd /srv/filkomhub && docker compose exec -T app grep -a "Subject:" storage/logs/laravel.log \| tail'` | `MAIL_MAILER=log` |
| Reset data demo | `$SSH 'cd /srv/filkomhub && docker compose exec -T app php artisan migrate:fresh --seed --force'` | **Menghapus semua data; minta konfirmasi** |
| Kembali ke commit sebelumnya | `$SSH 'cd /srv/filkomhub && git checkout <commit>'` lalu langkah pembaruan | Hanya bila versi baru rusak |
| Hentikan VM setelah presentasi | Portal Azure → VM `filkomhub` → **Stop** (status *Stopped (deallocated)*) | Menghentikan biaya komputasi; disk tetap |
| Nyalakan lagi | Portal Azure → **Start**; container menyala sendiri (`restart: unless-stopped`) | IP dan nama DNS tetap |

## 6. Keputusan dan keterbatasan

| ID | Hal | Status |
|---|---|---|
| B | SSO dummy di server publik: siapa pun yang tahu alamatnya bisa masuk sebagai akun demo | **Diputuskan ketua dev (30 Nov 2026): tanpa gerbang akses.** Server hanya berisi data demo; dicatat sebagai keterbatasan. Bila perlu, gerbang `basic_auth` bisa ditambahkan di Caddy tanpa mengubah kode |
| C | Email notifikasi lewat SMTP sungguhan | Ditunda; saat ini `MAIL_MAILER=log` |
| – | Ketersediaan 99,5% (PLT-NF-02) | Tidak bisa diklaim tanpa pemantauan bulanan; laporkan sebagai keterbatasan |
| – | Enkripsi data pribadi saat disimpan (PLT-NF-05) | Disk Azure terenkripsi oleh platform; kolom pribadi belum memakai cast `encrypted` |
| – | CI/CD | Belum; pembaruan manual (bagian 4). Bisa ditambah GitHub Actions yang menjalankan langkah pembaruan lewat SSH |

## 7. Pemecahan masalah

| Gejala | Kemungkinan penyebab | Tindakan |
|---|---|---|
| SSH `Permission denied (publickey)` | Kunci salah atau pengguna salah | Pakai `-i ~/.ssh/filkomhub_deploy` dan pengguna `filkom` |
| SSH timeout | VM mati, NSG tidak membuka 22, atau **jaringan laptop memblokir port 22 keluar** (Wi-Fi kampus/kantor) | Cek `ssh -T git@github.com`: bila juga timeout, pindah jaringan (mis. hotspot) atau buka SSH di port lain. Status sshd bisa dicek lewat Azure **Run command** |
| Galat 500 "No application encryption key" padahal `APP_KEY` ada | `.env` tidak terbaca www-data (izin 600) | Langkah 5: `chgrp 82 .env && chmod 640 .env` |
| Build gagal "image already exists" | `app`, `queue`, `scheduler` dibangun bersamaan | Langkah 6: `build app` lalu `up -d --no-build` |
| `git clone` ditolak | Deploy key belum ditambahkan | Langkah 3 |
| Container `app` tidak pernah siap | Galat di `entrypoint.sh` (composer, npm, migrasi) | `docker compose logs app` |
| `app` menunggu terus | `ai-service` belum *healthy* | `docker compose logs ai-service` |
| Halaman `https` tanpa gaya atau tombol tidak bereaksi | Mixed content: prasyarat P1 belum ada | Pasang P1, langkah 4 |
| Caddy gagal mendapat sertifikat | Port 80 tertutup atau DNS belum mengarah ke IP | Cek NSG dan `nslookup $DOMAIN` |
| 419 *Page Expired* setelah masuk | Cookie sesi atau `APP_URL` tidak cocok dengan domain | Pastikan `APP_URL=https://$DOMAIN`, `SESSION_SECURE_COOKIE=true`, lalu `php artisan optimize:clear` |
