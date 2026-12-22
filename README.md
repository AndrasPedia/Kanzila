<div align="center">

```text
╭───────────────────────────────────────────────────────────────────────╮
│                                                                       │
│   ██╗  ██╗ █████╗ ███╗   ██╗███████╗██╗██╗      █████╗                │
│   ██║ ██╔╝██╔══██╗████╗  ██║╚══███╔╝██║██║     ██╔══██╗               │
│   █████╔╝ ███████║██╔██╗ ██║  ███╔╝ ██║██║     ███████║               │
│   ██╔═██╗ ██╔══██║██║╚██╗██║ ███╔╝  ██║██║     ██╔══██║               │
│   ██║  ██╗██║  ██║██║ ╚████║███████╗██║███████╗██║  ██║               │
│   ╚═╝  ╚═╝╚═╝  ╚═╝╚═╝  ╚═══╝╚══════╝╚═╝╚══════╝╚═╝  ╚═╝               │
│                                                                       │
│   > kanzila.id :: "Satu Tujuan, Banyak Kebutuhan."                    │
│   > "Belanja Lengkap, Lebih Praktis."                                 │
╰───────────────────────────────────────────────────────────────────────╯
```

**Platform E-Commerce Multi-Kategori Modern berbasis Laravel, Livewire & Tailwind CSS**

[![Laravel](https://img.shields.io/badge/Laravel-11--13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![MySQL/MariaDB](https://img.shields.io/badge/MariaDB%2FMySQL-Ready-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mariadb.org)
[![Xendit](https://img.shields.io/badge/Payment-Xendit_%2B_COD-0055D4?style=for-the-badge)](https://xendit.co)
[![RajaOngkir](https://img.shields.io/badge/Shipping-RajaOngkir-022873?style=for-the-badge)](https://rajaongkir.com)

[Identitas Merek](#-kanzilabrand-identity--identitas-merek-resmi) • [Instalasi](#-install--cara-pasang-di-laptop-lain-multi-os) • [Alur Git](#-git-workflow--ambil-update--upload-perubahan) • [Helper CachyOS](#-configfishconfigfish--helper-function-khusus-cachyos--arch) • [Checklist](#-git-status--checklist-cepat-sebelum-publikasi)

</div>

---

## ╭─ `fastfetch` :: System & Architecture Info

```text
      /\         user@cachyos
     /  \        ────────────
    /\   \       Project   : Kanzila E-Commerce (kanzila.id)
   /  __  \      Repo      : https://github.com/AndrasPedia/Kanzila
  /  (  )  \     Role      : Admin Hybrid · Penjual · Pembeli · Affiliate
 / __|  |__ \    Stack     : Laravel · Livewire · Vite · Tailwind · MySQL/MariaDB
/.\          \   Gateway   : Xendit (Webhook & Disbursement) + COD
                 Shipping  : RajaOngkir API
                 Shell     : /usr/bin/fish (Starship/Tide ready)
                 Palette   : Navy (#022873) · Azure (#0088FF) · Royal (#0055D4)
```

---

## ╭─ `~/Kanzila/brand-identity` :: Identitas Merek Resmi

Berdasarkan dokumen **`KANZILA_Brand_Identity_revisi_v2.pdf`**, berikut adalah standar baku yang wajib diterapkan pada antarmuka web maupun materi komunikasi Kanzila.

### `01` · Inti Merek & Gaya Bahasa
- **Positioning:** Platform ritel daring multi-kategori yang menyederhanakan belanja dalam satu website (`kanzila.id`) dengan informasi produk jelas, rincian biaya transparan, dan alur transaksi terstruktur.
- **Tagline Utama:** *"Satu Tujuan, Banyak Kebutuhan."*
- **Tagline Pendukung:** *"Belanja Lengkap, Lebih Praktis."*
- **Nilai Inti:** Kejelasan & Transparansi, Keandalan Sistem, Keadilan & Objektivitas (kebijakan retur konsisten), Kemudahan Berkelanjutan.
- **Brand Voice:** Ramah (sapa pelanggan **"Kak"** secara wajar), lugas, informatif, solutif, dengan istilah status pesanan seragam di web, email, dan WhatsApp.

### `02` · Sistem Warna Resmi (`60% Netral : 30% Navy : 10% Aksen`)

| Peran | Nama Warna | HEX | Aturan Penggunaan |
| :--- | :--- | :---: | :--- |
| **Primer / Struktural** | Deep Navy Blue | `#022873` | Logotype, heading utama, header, elemen struktural |
| **Aksen & CTA** | Vibrant Azure Blue | `#0088FF` | Tombol utama, highlight, fokus input *(gunakan teks `#022873` di atasnya)* |
| **Gradasi / Pendamping** | Royal Blue | `#0055D4` | Pendamping gradasi logo dan aksen sekunder |
| **Latar Highlight** | Sky Tint | `#EFF6FF` | Banner info ringan, kotak promo, callout |
| **Latar Utama** | Pure White | `#FFFFFF` | Latar katalog produk dan area baca konten |
| **Latar Section** | Cool Gray | `#F8FAFC` | Latar pemisah section dan ringkasan checkout |
| **Border / Garis** | Border Gray | `#E2E8F0` | Garis tepi kartu produk, input form, divider halus |
| **Teks Utama** | Text Dark | `#0F172A` | Judul produk, harga, isi teks utama |
| **Teks Sekunder** | Text Muted | `#64748B` | Metadata, label pendukung, placeholder |
| **Status Berhasil** | Success Green | `#10B981` | Status lunas/selesai *(wajib disertai label teks/ikon)* |
| **Status Peringatan** | Warning Amber | `#F59E0B` | Batas waktu bayar/reservasi *(wajib disertai label teks/ikon)* |
| **Status Gagal** | Error Red | `#EF4444` | Status gagal, batal, atau ditolak *(wajib disertai label teks/ikon)* |

### `03` · Tipografi & Standar UI
- **Font Utama (Identitas):** `Plus Jakarta Sans` — Hero (`32-40px` Bold/ExtraBold), Judul Halaman (`20-24px` SemiBold), Harga (`18-22px` Bold), Paragraf (`14-16px` Regular).
- **Sub Font (Form & Data):** `Inter` — Label (`14px` Medium), Input (`16px` Regular), Helper/Error (`12-13px`). Aktifkan angka tabular (`font-feature-settings: "tnum"`) untuk nominal, resi, kode pos, dan telepon.
- **Ikonografi:** **Lucide Icons** (outline, ketebalan `1.75–2px`).
- **Radius & Foto:** Kartu/Modal `12px`, Tombol/Input `8px`, Badge `rounded-full`. Foto produk wajib rasio `1:1` format **WebP** (`~400px` grid, `~1200px` zoom).

### `04` · Filosofi Logo
- **Tas Belanja:** Wadah kokoh multi-kategori (*Satu Tujuan, Banyak Kebutuhan*).
- **Huruf "K" Putih (Ruang Negatif):** Bersih, jujur, dan transparan di jantung pengalaman belanja.
- **Orbit Biru Terang:** Alur transaksi terstruktur (dipilih → dibayar → dikirim → diterima).
- **Kilau Bintang (Sparkle):** Kualitas pilihan dan keandalan sistem.

---

## ╭─ `~/install` :: Cara Pasang di Laptop Lain (Multi-OS)

Pilih langkah instalasi paket sistem sesuai sistem operasi Anda, lalu lanjutkan ke bagian **Setup Proyek**.

### `A` · Arch Linux / CachyOS (Fish Shell)
```fish
sudo pacman -Syu git php php-sqlite composer nodejs npm mariadb
sudo systemctl enable --now mariadb
```

### `B` · Linux Berbasis Debian (Ubuntu / Linux Mint / Pop!_OS)
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git php php-cli php-mbstring php-xml php-curl php-zip php-mysql php-sqlite3 composer nodejs npm mariadb-server
sudo systemctl enable --now mariadb
```

### `C` · Windows (Laragon / PowerShell)
1. Unduh dan pasang **Git for Windows**, **Node.js (LTS)**, serta **Laragon** (sudah termasuk PHP, Composer, & MySQL).
2. Buka **PowerShell** atau **Terminal Laragon**, lalu pastikan semua alat sudah terbaca:
   ```powershell
   git --version; php -v; composer -V; node -v; npm -v
   ```
3. Klik **Start All** di aplikasi Laragon untuk menyalakan MySQL.

---

### `01` · Clone Repository (Semua OS)
```bash
git clone https://github.com/AndrasPedia/Kanzila.git
cd Kanzila
```

### `02` · Install Dependensi & Setup `.env` (Semua OS)
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```
> **Catatan Windows PowerShell:** Jika perintah `cp` tidak dikenali, gunakan `copy .env.example .env`.

Buka file `.env` (misal dengan `micro .env`, `nano .env`, atau VS Code `code .env`) lalu sesuaikan konfigurasi:
```env
APP_NAME=Kanzila
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kanzila_db
DB_USERNAME=root
DB_PASSWORD=

# Payment Gateway & Ongkir
XENDIT_SECRET_KEY=your_xendit_secret_key
XENDIT_WEBHOOK_TOKEN=your_xendit_webhook_token
RAJAONGKIR_API_KEY=your_rajaongkir_api_key
```

### `03` · Migrasi Database & Link Storage (Semua OS)
```bash
php artisan migrate --seed
php artisan storage:link
```

### `04` · Jalankan Server Development (Semua OS)
Buka **dua tab terminal** terpisah:

**Tab 1 (Frontend Vite):**
```bash
npm run dev
```

**Tab 2 (Backend Laravel):**
```bash
php artisan serve
```

Akses melalui browser:
- **Storefront:** `http://localhost:8000`
- **Admin Hybrid:** `http://localhost:8000/admin/dashboard`

---

## ╭─ `git workflow` :: Ambil, Update & Upload Perubahan

Panduan lengkap kolaborasi Git untuk mengambil proyek, menarik update terbaru dari tim, membuat branch fitur, hingga mengunggah perubahan ke GitHub.

### `01` · Cek Status & Remote Repository
```bash
git status
git remote -v
```

### `02` · Ambil (Pull) Update Terbaru dari GitHub
Selalu lakukan ini **sebelum mulai ngoding** agar kode lokalmu sinkron dengan repositori utama:
```bash
git pull origin main
```
*(Jika ada perubahan di `composer.json`, `package.json`, atau migration baru, jalankan juga:)*
```bash
composer install && npm install && php artisan migrate
```

### `03` · Upload (Push) Perubahan ke GitHub
Setelah selesai mengedit kode:
```bash
# 1. Tambahkan semua perubahan (atau ganti "." dengan nama file spesifik)
git add .

# 2. Simpan perubahan dengan pesan commit yang jelas
git commit -m "feat: deskripsi singkat perubahan"

# 3. Unggah ke repositori GitHub
git push origin main
```

### `04` · Bekerja dengan Branch (Direkomendasikan untuk Tim)
Agar tidak bentrok dengan anggota tim lain:
```bash
# Buat & pindah ke branch baru
git checkout -b feat/nama-fitur

# ...lakukan perubahan kode...

# Stage, commit, lalu push branch baru ke GitHub
git add .
git commit -m "feat: tambah fitur baru"
git push -u origin feat/nama-fitur
```
Setelah selesai, buka GitHub dan buat **Pull Request (PR)** ke branch `main`.

### `05` · Mengatasi Konflik / Batalkan Perubahan Lokal
```bash
# Simpan sementara perubahan lokal yang belum di-commit
git stash

# Tarik update terbaru dari GitHub
git pull origin main

# Kembalikan perubahan lokal yang tadi disimpan
git stash pop
```
```bash
# Lihat riwayat commit terbaru secara ringkas
git log --oneline -n 10
```

> **Catatan Keamanan:** Jangan pernah meng-upload file `.env`, folder `vendor/`, atau `node_modules/` ke GitHub (sudah otomatis diabaikan oleh `.gitignore`).

---

## ╭─ `~/.config/fish/config.fish` :: Helper Function (Khusus CachyOS / Arch)

Tambahkan fungsi ini agar Anda cukup mengetik **`kanzila`** di terminal Fish mana pun untuk membersihkan cache dan langsung menyalakan server:

```fish
function kanzila --description "Start Kanzila Laravel dev server"
    set -l proj_dir "$HOME/Kanzila"
    if test -d "$proj_dir"
        cd "$proj_dir"
        php artisan optimize:clear
        php artisan serve
    else
        echo "Direktori $proj_dir tidak ditemukan!"
    end
end
```

---

## ╭─ `git status` :: Checklist Cepat Sebelum Publikasi

- [ ] File master logo SVG/PNG (Horizontal, Stacked, Logomark, Monokrom) sudah tersedia.
- [ ] Palet `#022873` & `#0088FF` diterapkan dengan kontras terbaca di mobile & desktop.
- [ ] Subtotal, ongkir, biaya layanan, pajak, dan kebijakan retur tampil transparan sebelum checkout.
- [ ] Integrasi **Xendit Webhook**, **COD**, dan **RajaOngkir** aktif tanpa klaim fitur berlebihan.
- [ ] Kanal resmi terverifikasi (`order@kanzila.id`, `cs@kanzila.id`).

---

<div align="center">
  <sub>Dibangun dengan rapi untuk ekosistem <strong>Kanzila (kanzila.id)</strong> · <em>"Satu Tujuan, Banyak Kebutuhan."</em></sub>
</div>
