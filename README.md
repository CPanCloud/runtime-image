# CPanCloud Runtime Images & Standardized Eggs (`ghcr.io/cpancloud/*`)

Repositori resmi **CPanCloud** untuk seluruh base Docker Runtime Images (`Pods Host` & `Game Host`) beserta katalog definisi Egg Pterodactyl yang bersih, seragam, dan tanpa variabel Git.

## Fitur Utama
- **Satu Namespace Resmi (`ghcr.io/cpancloud/*`, Public)**: Semua node Wings menarik image dari satu sumber resmi tanpa perlu login registry.
- **Smart Runtime Runner (`/usr/local/bin/cpancloud-run`)**:
  - Otomatis memuat `.env` secara aman tanpa `eval`.
  - Lockfile SHA-256 caching — restart pod instan (< 1 detik) tanpa `npm install`/`pip install` ulang bila dependency tidak berubah.
  - Kompatibel dengan segala struktur project modern (Next.js, NestJS, Express, FastAPI, Django, Laravel, Go, Rust, Spring Boot, .NET, Elixir, Ruby, SPA/Static, dan monorepo lewat `ROOT_DIR`).
- **Zero Git Clutter pada Egg**: Seluruh integrasi GitHub OAuth, Deploy Key, Pull, Commit & Push, dan Webhook dikelola mandiri oleh **CPanCloud Control Center**.

## Cara Publish ke GitHub & GHCR (`ghcr.io/cpancloud/*` — Unlimited Gratis)
1. Buat repositori **Public** baru di organisasi GitHub `cpancloud` dengan nama `runtime-images` (`https://github.com/cpancloud/runtime-images`).
2. Push direktori ini dari server:
   ```bash
   cd /var/www/cpancloud-images
   git remote add origin git@github.com:cpancloud/runtime-images.git
   git push -u origin main
   ```
3. **GitHub Actions** (`.github/workflows/publish-ghcr.yml`) otomatis membangun seluruh image secara paralel dan mem-push ke `ghcr.io/cpancloud/*`.
4. Di GitHub Organization `cpancloud` → **Packages**, pastikan visibilitas tiap package diset **Public** (agar semua node Wings bisa `docker pull` langsung).
5. Jalankan sinkronisasi Egg di Control Center agar seluruh Egg Pterodactyl langsung beralih dari fallback ke `ghcr.io/cpancloud/*`:
   ```bash
   docker exec cpancloud-control-center-php php artisan cpancloud:pterodactyl:sync-eggs
   ```
   *(Atau klik tombol **Sync CPanCloud Eggs** di Admin → External Panels.)*
