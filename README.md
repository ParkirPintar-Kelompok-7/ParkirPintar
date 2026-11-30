# ParkirPintar

Layanan manajemen parkir gedung perkantoran dengan karcis digital: area parkir dan kapasitas per jenis kendaraan, check-in, check-out dengan perhitungan tarif otomatis, serta laporan okupansi dan pendapatan.

Tugas Besar 1 Komputasi Awan 2026-2027 (CI/CD Pipeline Jenkins), **Kelompok 7, studi kasus K07 ParkirPintar**.

## Tim

| Nama | Peran |
|---|---|
| Firza  | Tech Lead / Backend |
| Fadhil | DevOps Engineer |
| Jingga | Container Engineer |
| Rafi   | QA Engineer & Tech Writer |

## Stack

- Laravel (PHP 8.3), REST API (JSON)
- MySQL
- Test: PHPUnit lewat `php artisan test`
- Container: Docker + Docker Compose
- CI/CD: Jenkins + GitHub Webhook (Ngrok)

## Fitur

- CRUD area parkir dan kapasitas per jenis kendaraan (motor/mobil)
- Check-in kendaraan (plat nomor, jenis, area)
- Check-out dengan perhitungan tarif
- Laporan okupansi per area dan pendapatan per hari
- Endpoint `GET /health` (status aplikasi dan koneksi database)

## Aturan bisnis

**Tarif**

| Jenis | Jam pertama | Jam berikutnya | Maksimal per hari |
|---|---|---|---|
| Motor | Rp2.000 | Rp1.000 per jam | Rp20.000 |
| Mobil | Rp5.000 | Rp3.000 per jam | Rp50.000 |

- Durasi dibulatkan ke atas per jam (61 menit dihitung 2 jam).
- Durasi 15 menit atau kurang: gratis (Rp0). Lewat dari itu, ditagih dari total durasi.
- Batas harian berlaku per blok 24 jam. Parkir 25 jam = 1 blok penuh + tarif 1 jam untuk sisanya.

**Check-in**
- Ditolak (409) jika plat yang sama masih berstatus ACTIVE.
- Ditolak (409) jika area penuh untuk jenis kendaraan tersebut. Kapasitas dihitung per area dan per jenis kendaraan.
- Plat dinormalisasi (huruf besar, spasi tunggal): `b  1234 xyz` menjadi `B 1234 XYZ`.

**Check-out**
- Mengubah record ACTIVE menjadi DONE, mengisi `check_out_at` dan `fee`.
- Ditolak (404) jika tidak ada record ACTIVE untuk plat tersebut.

**Area parkir**
- Nama area unik.
- Kapasitas tidak boleh diturunkan di bawah jumlah kendaraan yang sedang parkir (422).
- Area yang sudah punya riwayat parkir tidak bisa dihapus (409). Set kapasitas ke 0 sebagai gantinya.

## Endpoint API

Semua request API wajib memakai header `Accept: application/json`, kalau tidak Laravel membalas dengan redirect, bukan JSON.

| Method | URL | Keterangan |
|---|---|---|
| GET | `/health` | Status aplikasi. 200 jika database terhubung, 503 jika tidak |
| GET | `/api/areas` | Daftar area |
| POST | `/api/areas` | Tambah area |
| GET | `/api/areas/{id}` | Detail area |
| PUT | `/api/areas/{id}` | Ubah area |
| DELETE | `/api/areas/{id}` | Hapus area |
| POST | `/api/check-in` | Check-in kendaraan |
| POST | `/api/check-out` | Check-out kendaraan |
| GET | `/api/reports/occupancy` | Laporan okupansi per area |
| GET | `/api/reports/revenue?date=YYYY-MM-DD` | Laporan pendapatan per hari (default: hari ini) |

Contoh body:

```json
// POST /api/areas  (juga untuk PUT)
{ "name": "Gedung A", "capacity_motor": 50, "capacity_mobil": 20 }

// POST /api/check-in
{ "plate_number": "B 1234 XYZ", "vehicle_type": "motor", "parking_area_id": 1 }

// POST /api/check-out
{ "plate_number": "B 1234 XYZ" }
```

## Menjalankan di lokal

### Prasyarat

- PHP 8.3 dengan ekstensi: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`
- Composer
- Git
- MySQL (misalnya dari XAMPP) dengan database kosong bernama `parkirpintar`

### Langkah

```bash
git clone https://github.com/ParkirPintar-Kelompok-7/ParkirPintar
cd ParkirPintar
composer install
cp .env.example .env        # di CMD/PowerShell: copy .env.example .env
php artisan key:generate
```

Buat database `parkirpintar` (lewat phpMyAdmin atau `CREATE DATABASE parkirpintar;`), cek isi `.env` sesuai MySQL Anda, lalu:

```bash
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000/health`. Hasil yang benar:

```json
{"status":"ok","database":"up"}
```

## Menjalankan test

```bash
php artisan test
```

Test memakai SQLite in-memory (diatur di `phpunit.xml`), jadi tidak menyentuh database MySQL lokal dan tidak butuh MySQL saat dijalankan di container atau Jenkins. Semua test harus hijau sebelum membuka Pull Request.

## Variabel lingkungan

`.env` **tidak boleh di-commit**. Yang di-commit hanya `.env.example` (tanpa password asli).

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_NAME` | `ParkirPintar` | Nama aplikasi |
| `APP_ENV` | `local` | `production` saat deploy |
| `APP_KEY` | (hasil `php artisan key:generate`) | Wajib terisi |
| `APP_DEBUG` | `true` | Harus `false` saat deploy |
| `APP_URL` | `http://localhost:8000` | URL aplikasi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Opsional, default sudah Asia/Jakarta |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` | `127.0.0.1` | Di Docker Compose: nama service database |
| `DB_PORT` | `3306` | |
| `DB_DATABASE` | `parkirpintar` | |
| `DB_USERNAME` | `root` | |
| `DB_PASSWORD` | (kosong di lokal) | Di server/Jenkins: simpan sebagai secret |

## Alur kerja Git (wajib dibaca semua anggota)

Aturan utama:

1. **Dilarang push langsung ke `main`.** Semua perubahan lewat branch, lalu Pull Request (PR), lalu merge.
2. **Jangan pernah commit** `.env`, token, atau password. Cek dengan `git status` sebelum commit.
3. **Setiap anggota harus punya commit sendiri** di repo ini (dinilai dari riwayat GitHub).

### Pertama kali (sekali saja per laptop)

Atur identitas supaya commit tercatat atas nama Anda:

```bash
git config --global user.name "Nama Anda"
git config --global user.email "email-yang-dipakai-di-github"
```

Clone repo (Anda harus sudah diundang sebagai collaborator):

```bash
git clone <url-repo-kelompok>
cd <nama-folder-repo>
```

Kalau diminta login, pakai login lewat browser atau Personal Access Token. Password akun GitHub tidak lagi diterima untuk Git.

### Setiap kali mulai bekerja

```bash
git checkout main
git pull                                  # ambil perubahan terbaru
git checkout -b <nama-branch>             # contoh: docker/dockerfile, devops/jenkinsfile, qa/readme
```

Penamaan branch: `<bidang>/<hal-singkat>`, contoh `docker/compose`, `devops/jenkinsfile`, `feature/laporan`.

### Setelah selesai mengerjakan sesuatu

```bash
git status                                # pastikan tidak ada .env atau file rahasia
git add .
git commit -m "Pesan singkat tentang apa yang diubah"
git push -u origin <nama-branch>
```

Lalu di GitHub: klik **Compare & pull request**, isi judul, **Create pull request**. Minta satu anggota lain melihatnya, lalu **Merge pull request**.

### Setelah PR ter-merge

```bash
git checkout main
git pull
git branch -d <nama-branch>
```

### Kalau `main` sudah berubah saat Anda masih mengerjakan branch

```bash
git checkout main
git pull
git checkout <nama-branch>
git merge main
```

Kalau muncul conflict, buka file yang ditandai di VS Code, pilih versi yang benar, simpan, lalu `git add .` dan `git commit`.

## Catatan untuk Container Engineer

- Port aplikasi: **8000**. Cara paling sederhana: `php artisan serve --host=0.0.0.0 --port=8000`.
- Base image yang disarankan: `php:8.3-cli`. Tambahkan ekstensi `pdo_mysql` (`docker-php-ext-install pdo_mysql`). `pdo_sqlite` sudah ada di image resmi.
- Composer: salin dari image `composer`. Stage test pakai `composer install` (dengan dev dependency), stage final pakai `composer install --no-dev --optimize-autoloader`.
- **Stage test:** jalankan `php artisan test`. Tidak butuh MySQL. Tapi `APP_KEY` harus ada: lakukan `cp .env.example .env && php artisan key:generate` di dalam stage, atau kirim `APP_KEY` sebagai environment variable. Tanpa itu, test akan gagal dengan `MissingAppKeyException`.
- **Migrasi:** jalankan `php artisan migrate --force` setelah database healthy dan sebelum smoke test. Untuk data contoh: `php artisan db:seed --force`. Perhatikan: `/health` hanya mengecek koneksi database, bukan keberadaan tabel.
- Variabel yang wajib dikirim ke container aplikasi: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, dan semua `DB_*`. `DB_HOST` adalah nama service database di `compose.yaml`.
- Tambahkan `.dockerignore` untuk `vendor`, `.git`, `.env`, dan `node_modules`.

## Catatan untuk DevOps Engineer

- Smoke test: `curl -fsS http://localhost:8000/health` (gagal jika status bukan 200). Boleh ditambah `curl -fsS http://localhost:8000/api/reports/occupancy -H "Accept: application/json"`.
- Perintah test: `php artisan test`. Untuk laporan JUnit (tantangan K07): `vendor/bin/phpunit --log-junit storage/logs/junit.xml`, lalu publikasikan dengan langkah `junit` di blok `post { always { ... } }`.
- Jumlah test saat ini lebih dari 60 dan berjalan dalam hitungan detik.
- `Jenkinsfile` ada di root repository. Credential (Docker Hub, GitHub, secret file `.env`) disimpan di Jenkins Credentials, bukan di kode.

## Troubleshooting

| Masalah | Penyebab dan solusi |
|---|---|
| `could not find driver` | Ekstensi `pdo_mysql` atau `pdo_sqlite` belum aktif. Hapus tanda `;` di depan `extension=...` di `php.ini`, lalu buka terminal baru |
| `composer install` timeout | Masalah jaringan atau DNS. Coba hotspot, ganti DNS ke `8.8.8.8`, atau matikan IPv6 di adapter WiFi |
| `No application encryption key has been generated` | Jalankan `php artisan key:generate` |
| `Your local changes would be overwritten by merge` | Commit dulu perubahan Anda, atau simpan sementara dengan `git stash` |
| `git push` ditolak | Jalankan `git pull` lalu push ulang |
| Port 8000 dipakai | `php artisan serve --port=8001` |
| Respons API berupa halaman HTML / redirect | Tambahkan header `Accept: application/json` |

---


## Quality Assurance dan CI/CD Pipeline

### Automated Testing

ParkirPintar menggunakan PHPUnit untuk menjalankan unit test dan feature test secara otomatis. Pengujian menggunakan SQLite in-memory sehingga tidak mengganggu database MySQL yang digunakan oleh aplikasi.

Pengujian secara lokal dapat dijalankan dengan perintah:

```bash
php artisan test
```

Pada Jenkins, pengujian dijalankan melalui Docker menggunakan konfigurasi `ci/Dockerfile.test`. Hasil pengujian disimpan dalam format JUnit XML pada `test-results/junit.xml` dan dipublikasikan melalui Jenkins Test Result.

Pada pengujian terbaru, sebanyak **71 tests dan 185 assertions berhasil dijalankan tanpa kegagalan**.

### Pengujian Tambahan QA Engineer

QA Engineer menambahkan tiga skenario pengujian pada file `tests/Feature/QABusinessFlowTest.php`, yaitu:

1. Menolak check-in dengan plat nomor yang masih berstatus ACTIVE di area parkir lain dengan HTTP 409.
2. Memastikan motor yang parkir tepat 15 menit tidak dikenakan biaya.
3. Memastikan motor yang parkir selama 15 menit 1 detik dikenakan biaya Rp2.000.

Pengujian tambahan tersebut telah digabungkan melalui Pull Request #11 ke branch `main`.

Selain pengujian fungsional, QA Engineer melakukan simulasi kegagalan untuk membuktikan bahwa Jenkins dapat menghentikan proses deployment ketika automated testing tidak berhasil.

### Tahapan CI/CD Jenkins

Pipeline CI/CD ParkirPintar menggunakan Jenkins yang dijalankan sebagai Windows Service dan terintegrasi dengan Docker Desktop.

Pipeline menggunakan `Jenkinsfile` pada root repository dan dijalankan secara otomatis melalui GitHub Webhook setelah perubahan kode digabungkan ke branch `main`.

Pipeline terdiri dari enam tahap:

| Tahap | Keterangan |
|---|---|
| Checkout | Mengambil source code terbaru dari GitHub |
| Test | Menjalankan PHPUnit dalam Docker dan menghasilkan JUnit XML |
| Build Image | Membangun Docker image aplikasi |
| Push Image | Mengunggah image ke Docker Hub dengan tag nomor build dan `latest` |
| Deploy | Menjalankan aplikasi menggunakan `compose.deploy.yaml` |
| Smoke Test | Memeriksa endpoint `/health` dan memastikan HTTP 200 |

Tahap Test berfungsi sebagai **Quality Gate**. Jika pengujian gagal, Jenkins menghentikan pipeline sehingga tahap Build Image, Push Image, Deploy, dan Smoke Test tidak dilanjutkan.

Pipeline juga menggunakan Jenkins Credentials untuk menyimpan akses Docker Hub dan konfigurasi environment deployment. Informasi rahasia tidak ditulis secara langsung dalam Jenkinsfile.

### UML Activity Diagram CI/CD

Diagram berikut menggambarkan alur CI/CD mulai dari perubahan kode di GitHub, proses webhook, pengujian otomatis, pembangunan Docker image, deployment, hingga Smoke Test.

Diagram juga menunjukkan proses Quality Gate yang menghentikan pipeline ketika pengujian gagal.

![UML Activity Diagram CI/CD ParkirPintar](docs/CI_CD_ACTIVITY.png)

File diagram yang dapat diedit:

[CI_CD_ACTIVITY.drawio](docs/CI_CD_ACTIVITY.drawio)

Dokumentasi alur pipeline:

[CI_CD_PIPELINE.md](docs/CI_CD_PIPELINE.md)

### Demonstrasi Quality Gate FAILED dan SUCCESS

Pengujian Quality Gate dilakukan untuk memastikan bahwa kode yang gagal dalam automated testing tidak dapat dilanjutkan ke tahap deployment.

Simulasi terbaru dilakukan melalui perubahan kode yang dikirim menggunakan Pull Request ke repository GitHub. Pengujian ini menghasilkan kondisi pipeline gagal dan berhasil sebagai berikut:

| Build | Hasil | Tests | Assertions | Failures | Keterangan |
|---|---|---:|---:|---:|---|
| #26 | FAILURE | - | - | - | Kesalahan sintaks pada file test simulasi |
| #27 | FAILURE | 72 | 186 | 1 | Assertion sengaja dibuat gagal |
| #28 | SUCCESS | 71 | 185 | 0 | Pengujian kembali berhasil |
| #29 | SUCCESS | 71 | 185 | 0 | Deployment berhasil dengan healthcheck aplikasi |

#### Jenkins Build #26 — Kegagalan Sintaks

Pengujian awal dilakukan dengan menambahkan file `QualityGateSimulationTest.php` melalui Pull Request #16.

Pada proses tersebut, pipeline mengalami kegagalan akibat kesalahan sintaks PHP pada file test simulasi.

Kesalahan kemudian diperbaiki melalui Pull Request #17 agar pengujian dapat dijalankan dan kegagalan assertion dapat diuji dengan benar.

#### Jenkins Build #27 — Quality Gate FAILURE

Setelah perbaikan sintaks digabungkan, Jenkins menjalankan pengujian ulang melalui Build #27.

File `tests/Feature/QualityGateSimulationTest.php` berisi assertion yang sengaja dibuat gagal menggunakan kode:

```php
$this->assertSame(
    1,
    2,
    'Simulasi QA: assertion sengaja dibuat gagal'
);
```

Pengujian menghasilkan **72 tests, 186 assertions, dan 1 failure**.

Kegagalan terjadi pada tahap Test karena nilai aktual tidak sesuai dengan nilai yang diharapkan.

Jenkins menghentikan pipeline sehingga tahap Build Image, Push Image, Deploy, dan Smoke Test tidak dijalankan.

Hasil ini membuktikan bahwa Quality Gate mampu mencegah kode yang gagal pengujian untuk masuk ke proses deployment.

#### Jenkins Build #28 — Quality Gate SUCCESS

Setelah kegagalan berhasil dibuktikan, QA Engineer membuat Pull Request #18 untuk menghapus file test sementara yang sengaja dibuat gagal.

Setelah Pull Request digabungkan ke branch `main`, GitHub Webhook memicu Jenkins untuk menjalankan pipeline kembali.

Build #28 menghasilkan **71 tests dan 185 assertions tanpa kegagalan**.

Seluruh tahap pipeline berhasil dijalankan sampai Smoke Test dan menunjukkan status akhir SUCCESS.

Docker image berhasil dibuat, dikirim ke Docker Hub, dan digunakan untuk menjalankan aplikasi melalui Docker Compose.

Perbandingan Build #27 dan Build #28 membuktikan bahwa pipeline dapat menghentikan deployment ketika pengujian gagal dan kembali melakukan deployment setelah pengujian berhasil.

### Verifikasi Deployment Terbaru — Jenkins Build #29

Setelah Quality Gate berhasil diuji, dilakukan penyempurnaan konfigurasi Docker Compose dengan menambahkan healthcheck pada container aplikasi.

Perubahan tersebut dilakukan melalui Pull Request #19 dan digabungkan ke branch `main`.

Healthcheck aplikasi menggunakan endpoint `/health` untuk memeriksa apakah layanan Laravel dapat diakses.

Setelah perubahan digabungkan, Jenkins menjalankan Build #29 dengan hasil sebagai berikut:

| Komponen | Hasil |
|---|---|
| Status pipeline | SUCCESS |
| Automated testing | 71 tests, 185 assertions |
| Checkout | SUCCESS |
| Test | SUCCESS |
| Build Image | SUCCESS |
| Push Image | SUCCESS |
| Deploy | SUCCESS |
| Smoke Test | SUCCESS |
| Docker image | `fdhil17/parkirpintar:29` |
| Tag tambahan | `fdhil17/parkirpintar:latest` |
| Container aplikasi | Healthy |
| Container MySQL | Healthy |
| Endpoint `/health` | HTTP 200 |

Aplikasi dijalankan melalui Docker Compose dengan dua container utama, yaitu aplikasi Laravel dan database MySQL 8.4.

Hasil pemeriksaan endpoint `/health` menunjukkan:

```json
{
  "status": "ok",
  "database": "up"
}
```

Hasil tersebut menunjukkan bahwa aplikasi berhasil berjalan dan terhubung dengan database.

Website ParkirPintar dapat diakses melalui:

**http://localhost:8000**

### Publikasi JUnit Test Result Trend

Sebagai pemenuhan tantangan khusus studi kasus K07, ParkirPintar menghasilkan laporan pengujian dalam format JUnit XML.

Hasil pengujian disimpan pada `test-results/junit.xml` dan dipublikasikan menggunakan langkah `junit` di dalam blok `post` pada Jenkinsfile.

Dengan mekanisme ini, Jenkins dapat menampilkan hasil pengujian beserta grafik Test Result Trend dari beberapa build.

Riwayat Build #27, #28, dan #29 digunakan sebagai bukti pengujian pipeline serta pemulihan setelah kegagalan.

### Akses Jenkins dan Website untuk Demonstrasi

Pada implementasi ParkirPintar, Jenkins dijalankan sebagai Windows Service dan terhubung dengan Docker Desktop. Konfigurasi ini mengikuti Opsi B pada Modul Praktikum Jenkins.

Alamat akses lokal:

| Layanan | Alamat |
|---|---|
| Jenkins | http://localhost:8080 |
| Website ParkirPintar | http://localhost:8000 |
| Health Check | http://localhost:8000/health |

Jenkins juga dapat diakses melalui Ngrok selama layanan Jenkins dan tunnel Ngrok dijalankan.

Alamat Ngrok Jenkins:

https://repeater-savings-heroics.ngrok-free.dev

Akses Jenkins tetap menggunakan autentikasi akun. Kredensial akun khusus dosen disampaikan melalui laporan pengumpulan dan tidak dicantumkan dalam repository publik.

### Riwayat Pull Request Pengujian Terbaru

Berikut Pull Request yang berkaitan dengan demonstrasi Quality Gate dan penyempurnaan deployment:

| PR | Keterangan |
|---|---|
| [#16](https://github.com/ParkirPintar-Kelompok-7/ParkirPintar/pull/16) | Menambahkan test simulasi Quality Gate |
| [#17](https://github.com/ParkirPintar-Kelompok-7/ParkirPintar/pull/17) | Memperbaiki kesalahan sintaks PHP pada test |
| [#18](https://github.com/ParkirPintar-Kelompok-7/ParkirPintar/pull/18) | Mengembalikan kondisi pengujian agar seluruh test berhasil |
| [#19](https://github.com/ParkirPintar-Kelompok-7/ParkirPintar/pull/19) | Menambahkan healthcheck aplikasi pada Docker Compose |

### Hasil Akhir Implementasi CI/CD

Berdasarkan pengujian terbaru, pipeline Jenkins ParkirPintar telah berhasil menjalankan proses integrasi dan deployment secara otomatis melalui GitHub Webhook.

Quality Gate terbukti menghentikan proses deployment pada Build #27 ketika pengujian gagal. Setelah perbaikan dilakukan, Build #28 kembali berhasil menjalankan seluruh pipeline.

Penyempurnaan melalui Build #29 juga menunjukkan bahwa aplikasi dan database dapat berjalan dengan status healthy, serta endpoint `/health` mengembalikan HTTP 200.

Dengan demikian, proses CI/CD ParkirPintar telah memenuhi kebutuhan pengujian otomatis, pembangunan Docker image, publikasi ke Docker Hub, deployment menggunakan Docker Compose, serta pelaporan JUnit Test Result Trend.