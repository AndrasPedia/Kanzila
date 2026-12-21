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

## ╭─ `fastfetch` :: System & Architecture Info

```text
      /\         user@cachyos
     /  \        ────────────
    /\   \       Project   : Kanzila E-Commerce (kanzila.id)
   /  __  \      Repo      : https://github.com/AndrasPedia/Kanzila
  /  (  )  \     Role      : Admin Hybrid · Penjual · Pembeli · Affiliate
 / __|  |__ \    Stack     : Laravel · Vite · Tailwind · MySQL/MariaDB
/.\          \   Gateway   : Xendit (Webhook & Disbursement) + COD
                 Shipping  : RajaOngkir API
                 Shell     : /usr/bin/fish (Starship/Tide ready)
                 Palette   : Navy (#022873) · Azure (#0088FF) · Royal (#0055D4)
```

---

## ╭─ `~/Kanzila/brand-identity` :: Identitas Merek Resmi

Berdasarkan dokumen **`KANZILA_Brand_Identity_revisi_v2.pdf`**, berikut adalah standar baku yang wajib diterapkan pada antarmuka web maupun materi komunikasi Kanzila.

### `01` · Inti Merek & Gaya Bahasa
* **Positioning:** Platform ritel daring multi-kategori yang menyederhanakan belanja dalam satu website (`kanzila.id`) dengan informasi produk jelas, rincian biaya transparan, dan alur transaksi terstruktur.
* **Tagline Utama:** *"Satu Tujuan, Banyak Kebutuhan."*
* **Tagline Pendukung:** *"Belanja Lengkap, Lebih Praktis."*
* **Nilai Inti:** Kejelasan & Transparansi, Keandalan Sistem, Keadilan & Objektivitas (kebijakan retur konsisten), Kemudahan Berkelanjutan.
* **Brand Voice:** Ramah (sapa pelanggan **"Kak"** secara wajar), lugas, informatif, solutif, dengan istilah status pesanan seragam di web, email, dan WhatsApp.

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
* **Font Utama (Identitas):** `Plus Jakarta Sans` — Hero (`32-40px` Bold/ExtraBold), Judul Halaman (`20-24px` SemiBold), Harga (`18-22px` Bold), Paragraf (`14-16px` Regular).
* **Sub Font (Form & Data):** `Inter` — Label (`14px` Medium), Input (`16px` Regular), Helper/Error (`12-13px`). Aktifkan angka tabular (`font-feature-settings: "tnum"`) untuk nominal, resi, kode pos, dan telepon.
* **Ikonografi:** **Lucide Icons** (outline, ketebalan `1.75–2px`).
* **Radius & Foto:** Kartu/Modal `12px`, Tombol/Input `8px`, Badge `rounded-full`. Foto produk wajib rasio `1:1` format **WebP** (`~400px` grid, `~1200px` zoom).

### `04` · Filosofi Logo
* **Tas Belanja:** Wadah kokoh multi-kategori (*Satu Tujuan, Banyak Kebutuhan*).
* **Huruf "K" Putih (Ruang Negatif):** Bersih, jujur, dan transparan di jantung pengalaman belanja.
* **Orbit Biru Terang:** Alur transaksi terstruktur (dipilih → dibayar → dikirim → diterima).
* **Kilau Bintang (Sparkle):** Kualitas pilihan dan keandalan sistem.

---

## ╭─ `~/install` :: Cara Pasang di Laptop Lain (Multi-OS)

Pilih langkah instalasi paket sistem sesuai sistem operasi Anda, lalu lanjutkan ke bagian **Setup Proyek**.

### `A` · Arch Linux / CachyOS (Fish Shell)
```fish
❯ sudo pacman -Syu git php php-sqlite composer nodejs npm mariadb
❯ sudo systemctl enable --now mariadb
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
*(Khusus Windows PowerShell jika `cp` tidak dikenali, gunakan: `copy .env.example .env`)*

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
Buka dua tab terminal terpisah:

**Tab 1 (Frontend Vite):**
```bash
npm run dev
```

**Tab 2 (Backend Laravel):**
```bash
php artisan serve
```

Akses melalui browser:
* **Storefront:** `http://localhost:8000`
* **Admin Hybrid:** `http://localhost:8000/admin/dashboard`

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

* [ ] File master logo SVG/PNG (Horizontal, Stacked, Logomark, Monokrom) sudah tersedia.
* [ ] Palet `#022873` & `#0088FF` diterapkan dengan kontras terbaca di mobile & desktop.
* [ ] Subtotal, ongkir, biaya layanan, pajak, dan kebijakan retur tampil transparan sebelum checkout.
* [ ] Integrasi **Xendit Webhook**, **COD**, dan **RajaOngkir** aktif tanpa klaim fitur berlebihan.
* [ ] Kanal resmi terverifikasi (`order@kanzila.id`, `cs@kanzila.id`).
