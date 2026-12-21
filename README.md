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

<div align="center">

![OS](https://img.shields.io/badge/OS-CachyOS-0088FF?style=for-the-badge&logo=archlinux&logoColor=white)
![Shell](https://img.shields.io/badge/Shell-Fish_3.x-10B981?style=for-the-badge&logo=gnubash&logoColor=white)
![Framework](https://img.shields.io/badge/Laravel-10.x-022873?style=for-the-badge&logo=laravel&logoColor=white)
![Payment](https://img.shields.io/badge/Payment-Xendit_%2B_COD-0055D4?style=for-the-badge)

</div>

---

## ╭─ `fastfetch` :: System & Architecture Info

```text
      /\         user@cachyos
     /  \        ────────────
    /\   \       Project   : Kanzila E-Commerce (kanzila.id)
   /  __  \      Role      : Admin Hybrid · Penjual · Pembeli · Affiliate
  /  (  )  \     Stack     : Laravel · Vite · Tailwind · MySQL/MariaDB
 / __|  |__ \    Gateway   : Xendit (Webhook & Disbursement) + COD
/.\          \   Shipping  : RajaOngkir API
                 Shell     : /usr/bin/fish (Starship/Tide ready)
                 Palette   : Navy (#022873) · Azure (#0088FF) · Royal (#0055D4)
```

---

## ╭─ `~/kanzila/brand-identity` :: Identitas Merek Resmi

Berdasarkan dokumen **`KANZILA_Brand_Identity_revisi_v2.pdf`**, berikut adalah standar baku yang wajib diterapkan pada antarmuka web maupun materi komunikasi Kanzila.

### `01` · Inti Merek & Gaya Bahasa
* **Positioning:** Platform ritel daring multi-kategori yang menyederhanakan belanja dalam satu website (`kanzila.id`) dengan informasi produk jelas, rincian biaya transparan, dan alur transaksi terstruktur.
* **Tagline Utama:** *"Satu Tujuan, Banyak Kebutuhan."*
* **Tagline Pendukung:** *"Belanja Lengkap, Lebih Praktis."*
* **Nilai Inti:** Kejelasan & Transparansi, Keandalan Sistem, Keadilan & Objektivitas (kebijakan retur konsisten), Kemudahan Berkelanjutan.
* **Brand Voice:** Ramah (sapa pelanggan **"Kak"** secara wajar), lugas, informatif, solutif, dengan istilah status pesanan seragam di web, email, dan WhatsApp.

### `02` · Sistem Warna Resmi (`60% Netral : 30% Navy : 10% Aksen`)

| Peran | Nama Warna | HEX | Aturan Penggunaan |
| :--- | :--- | :--- | :--- |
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

## ╭─ `~/install` :: Cara Pasang di Laptop Lain (CachyOS / Fish)

> [!TIP]
> Seluruh perintah di bawah ini ditulis khusus untuk **Fish Shell** di **CachyOS / Arch Linux**.

### `01` · Pasang Paket Sistem (Jika Laptop Baru)
```fish
❯ sudo pacman -Syu git php php-sqlite composer nodejs npm mariadb
❯ sudo systemctl enable --now mariadb
```

### `02` · Clone Repository
```fish
❯ git clone https://github.com/USERNAME/kanzila.git
❯ cd kanzila
```

### `03` · Install Dependensi & Setup `.env`
```fish
❯ composer install
❯ npm install
❯ cp .env.example .env
❯ php artisan key:generate
```

Edit file `.env` menggunakan editor terminal favorit Anda:
```fish
❯ micro .env
```

Isi konfigurasi database dan integrasi utama:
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

### `04` · Migrasi Database & Link Storage
```fish
❯ php artisan migrate --seed
❯ php artisan storage:link
```

### `05` · Jalankan Server Development
Buka dua tab terminal di Fish:

**Tab 1 (Frontend Vite):**
```fish
❯ npm run dev
```

**Tab 2 (Backend Laravel):**
```fish
❯ php artisan serve
```

Akses melalui browser:
* **Storefront:** `http://localhost:8000`
* **Admin Hybrid:** `http://localhost:8000/admin/dashboard`

---

## ╭─ `~/.config/fish/config.fish` :: Helper Function CachyOS

Tambahkan fungsi ini agar Anda cukup mengetik **`kanzila`** di terminal mana pun untuk membersihkan cache dan langsung menyalakan server:

```fish
function kanzila --description "Start Kanzila Laravel dev server"
    set -l proj_dir "$HOME/kanzila"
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
  <code>❮❯</code> Dibangun untuk ekosistem <b>Kanzila (kanzila.id)</b> · <i>CachyOS Fish Edition</i> <code>❯</code>
</div>
