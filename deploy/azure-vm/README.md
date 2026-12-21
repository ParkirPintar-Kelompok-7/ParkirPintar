# Deploy ParkirPintar ke Azure VM (Jalur IaaS - Tubes 2)

| Item | Nilai |
|---|---|
| VM | `vm-k07-parkirpintar` (Ubuntu 24.04 LTS, Standard_B2ats_v2, 2 vCPU, RAM 1 GB + swap 2 GB) |
| Resource group / region | `rg-k07-parkirpintar` / Indonesia Central |
| URL aplikasi | http://70.153.148.86 |
| NSG inbound | 80, 443 (publik), 22 (hanya IP pengelola) |
| Image | `fdhil17/parkirpintar` dari Docker Hub (hasil pipeline Jenkins Tubes 1) |

## Perbedaan dengan compose.yaml Tubes 1
- Port app `80:8000` (NSG hanya membuka 80/443)
- `APP_URL` diambil dari `.env`
- MySQL `--performance-schema=OFF` untuk menghemat RAM VM 1 GB
- Database tetap di network `backend` (internal) tanpa port ke host

## Langkah setup di VM
1. Swap 2 GB: `fallocate` -> `mkswap` -> `swapon`, didaftarkan di `/etc/fstab`
2. Install Docker Engine + Compose plugin dari repo resmi Docker, `systemctl enable docker`
3. `mkdir ~/parkirpintar`, salin `compose.yaml`, buat `.env` dari `.env.example` (`chmod 600 .env`)
4. `docker compose pull && docker compose up -d`
5. `docker compose exec app php artisan migrate --force`
6. `docker compose exec app php artisan db:seed --class=ParkingAreaSeeder --force`

## Pengujian
- Persistensi: `docker compose down` -> `up -d`, data tetap ada (volume `mysql_data`)
- Restart: `sudo reboot`, container kembali healthy otomatis (`restart: unless-stopped`)

## Operasional
- VM di-Stop (deallocated) setelah pengujian; auto-shutdown tidak didukung di region Indonesia Central
- Log: `docker compose logs`, status: `docker compose ps`
- File `.env` asli tidak di-commit
