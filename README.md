<div align="center">

<img src="docs/assets/logo.svg" width="126" alt="OpenTopup">

# OpenTopup

**Toko top up open source yang benar-benar siap dipakai jualan.**
Game, pulsa, paket data, e-wallet dan token PLN, lengkap dengan checkout, invoice yang diperbarui langsung,
panel admin, serta payment gateway dan supplier H2H yang tinggal dipasang.

[![CI](https://github.com/yourboomax/opentopup/actions/workflows/ci.yml/badge.svg)](https://github.com/yourboomax/opentopup/actions/workflows/ci.yml)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![Inertia 3](https://img.shields.io/badge/Inertia-3-9553E9)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind-4-38BDF8?logo=tailwindcss&logoColor=white)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![License MIT](https://img.shields.io/badge/license-MIT-green)

**Bahasa Indonesia** · [English](README.en.md)

[Fitur](#fitur) · [Mulai cepat](#mulai-cepat) · [Arsitektur](#arsitektur) · [Mengembangkan](#mengembangkan-opentopup) · [Keamanan](#keamanan)

![Beranda](docs/screenshots/home.png)

</div>

## Ringkasan PRD

Pembeli perlu mengetahui tujuan, nominal dan biaya sebelum membayar. Setelah checkout, invoice membedakan pembayaran yang sudah diterima dari pesanan yang sudah terkirim. Pengelola dapat mencoba kedua tahap dengan driver demo tanpa melakukan transaksi nyata.

- [Kebutuhan produk dan status fitur](docs/PRD.md)
- [Arsitektur, alur pembeli dan ERD inti](docs/DIAGRAM.md)
- [Urutan checkout hingga pengiriman](#arsitektur) · [Pengujian](#pengujian)

## Kenapa OpenTopup

Kebanyakan script toko top up itu tertutup, susah diaudit dan terikat ke satu supplier. OpenTopup adalah codebase Laravel 12 yang rapi: bisa kamu baca dalam satu sore, di-rebrand dalam lima menit, lalu disambungkan ke payment gateway dan supplier yang sudah kamu pakai.

- **Jalan di mana pun PHP bisa jalan.** XAMPP di laptop, shared hosting murah atau VPS. SQLite untuk demo tanpa konfigurasi, MySQL atau MariaDB untuk production.
- **Alur sungguhan, bukan mockup.** Pesan, bayar, terima nomor SN. Dengan driver demo, kamu bisa mencoba seluruh alurnya tanpa akun apa pun.
- **Dibuat untuk dikembangkan.** Payment gateway, supplier H2H dan pengecek nickname berupa class driver kecil di balik interface yang jelas.
- **Keamanan nomor satu.** Webhook bertanda tangan, harga dihitung di server, rate limit, CSP dan tanpa jalan pintas mass assignment, lengkap dengan test untuk bagian-bagian yang penting.

## Tangkapan layar

| Halaman produk dengan Cek ID                                         | Konfirmasi pesanan                                         |
| -------------------------------------------------------------------- | ---------------------------------------------------------- |
| ![Halaman produk](docs/screenshots/product.png)                      | ![Checkout](docs/screenshots/checkout.png)                 |
| **Invoice menunggu pembayaran**                                      | **Invoice pesanan terkirim**                               |
| ![Invoice menunggu pembayaran](docs/screenshots/invoice-pending.png) | ![Invoice selesai](docs/screenshots/invoice-completed.png) |
| **Dasbor admin**                                                     | **Mode gelap**                                             |
| ![Dasbor admin](docs/screenshots/admin-dashboard.png)                | ![Mode gelap](docs/screenshots/home-dark.png)              |

<details>
<summary>Tangkapan layar lainnya</summary>

| Tampilan mobile                                 | Pesanan di admin                              | Editor produk di admin                               |
| ----------------------------------------------- | --------------------------------------------- | ---------------------------------------------------- |
| ![Tampilan mobile](docs/screenshots/mobile.png) | ![Pesanan](docs/screenshots/admin-orders.png) | ![Editor produk](docs/screenshots/admin-product.png) |

| Flash sale                                     | Kode promo saat checkout                  | FAQ                              |
| ---------------------------------------------- | ----------------------------------------- | -------------------------------- |
| ![Flash sale](docs/screenshots/flash-sale.png) | ![Kode promo](docs/screenshots/promo.png) | ![FAQ](docs/screenshots/faq.png) |

| Akun pembeli                                  | Email kabar pesanan                                |
| --------------------------------------------- | -------------------------------------------------- |
| ![Akun pembeli](docs/screenshots/account.png) | ![Email kabar pesanan](docs/screenshots/email.png) |

![Bagian showcase](docs/screenshots/showcase.png)

</details>

Instalasi baru sudah membawa katalog demo sendiri. Tangkapan layar di atas memakai katalog Omnisaku, sedangkan ini yang kamu dapat dari `php artisan migrate --seed`:

![Katalog demo bawaan](docs/screenshots/demo-catalog.png)

## Fitur

**Toko**

- Slider utama, produk populer, filter kategori dan palet pencarian `Ctrl K`
- Halaman produk dalam empat langkah: data akun, nominal, metode pembayaran, kontak
- Cek ID: menampilkan nickname in-game sebelum pembeli membayar
- Biaya admin tiap metode pembayaran terlihat dari awal, dengan jumlah minimum dan maksimum per metode
- Dialog konfirmasi pesanan, lalu invoice yang diperbarui otomatis setiap beberapa detik
- Kode QR untuk QRIS, detail rekening bank dan virtual account dengan tombol salin, plus timer hitung mundur
- Cek pesanan lewat nomor invoice, dengan nomor HP dan email yang disamarkan sebagian
- Kode unik transfer: transfer manual ditambah beberapa rupiah (tidak pernah lebih dari Rp 999), jadi setiap pesanan yang belum dibayar menunggu nominal yang berbeda
- Flash sale per nominal dengan hitung mundur dan bar stok, plus kode promo saat checkout (persen atau nominal tetap, kuota, batas per pembeli)
- Kabar pesanan lewat email dengan SMTP apa saja: menunggu pembayaran, dibayar, terkirim beserta nomor SN, gagal dan dana dikembalikan. Salinan lewat WhatsApp (Fonnte) tersedia sebagai opsi, mati secara default
- Akun pembeli: masuk dengan kode yang dikirim ke email (tanpa password), riwayat pesanan, dan ID game yang terisi otomatis dari pesanan sebelumnya
- Halaman FAQ, syarat dan ketentuan, kebijakan privasi dan kebijakan refund yang diminta payment gateway, sudah terisi data tokomu
- Pratinjau Open Graph untuk link yang dibagikan di WhatsApp dan media sosial, `sitemap.xml` dan `robots.txt`
- Mode gelap, responsif penuh, Bahasa Indonesia sebagai bahasa utama plus bahasa Inggris, animasi Framer Motion

**Panel admin**

- Dasbor dengan grafik pendapatan, kondisi pesanan dan produk terlaris
- Pesanan: cari, filter, konfirmasi pembayaran manual, refund, kirim ulang ke supplier, log webhook
- Member: cari akun pembeli, lihat pesanan dan total belanjanya, hapus akun kalau pembeli memintanya
- Produk beserta nominal dan flash sale-nya, kategori, metode pembayaran, banner slider utama dan kode promo
- Halaman: edit FAQ dan halaman legal dalam Markdown, atau tetap pakai teks bawaan
- Pengaturan: nama toko, logo, warna brand, kontak dan bar pengumuman, langsung tayang tanpa deploy
- Notifikasi email untuk pemilik toko: transfer manual baru yang perlu dicek, pengiriman gagal, dan kalau mau, setiap pesanan yang dibayar
- Berbahasa Indonesia secara default, dengan tombol ganti ID/EN

**Integrasi**

| Jenis            | Driver                                                                                                |
| ---------------- | ----------------------------------------------------------------------------------------------------- |
| Payment gateway  | Transfer manual dan QRIS (langsung jalan tanpa setup), Tripay, Midtrans, Duitku                       |
| Pengiriman (H2H) | Demo (langsung sukses), Omnisaku, Digiflazz                                                           |
| Cek ID           | Demo, Omnisaku                                                                                        |
| Kabar pesanan    | Email lewat server SMTP apa saja, WhatsApp lewat Fonnte (opsional, mati secara default)               |
| Impor katalog    | `php artisan omnisaku:sync` mengimpor game, PPOB dan aplikasi premium lengkap dengan gambar dan harga |

## Mulai cepat

Yang kamu butuhkan: PHP 8.2 atau lebih baru, Composer, Node.js 20 atau lebih baru, dan npm.

### Opsi A: `php artisan serve` dengan SQLite (dua menit)

```bash
git clone https://github.com/yourboomax/opentopup.git
cd opentopup
composer run setup
php artisan serve
```

`composer run setup` memasang dependency, membuat `.env` dan database SQLite berisi data demo, lalu mem-build frontend. Buka http://127.0.0.1:8000.

### Opsi B: XAMPP dengan MySQL

1. Clone atau salin project ke `htdocs`, misalnya `C:\xampp\htdocs\opentopup` atau `/Applications/XAMPP/xamppfiles/htdocs/opentopup`.
2. Jalankan Apache dan MySQL, lalu buat database kosong bernama `opentopup` di phpMyAdmin.
3. Di folder project:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

4. Ubah `.env`:

   ```dotenv
   APP_URL=http://localhost/opentopup/public
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=opentopup
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Jalankan migration dan seeder, lalu build frontend:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm install
   npm run build
   ```

6. Buka http://localhost/opentopup/public.

> [!TIP]
> Di macOS dan Linux, Apache bisa berjalan sebagai user yang berbeda dari terminalmu. Kalau muncul error 500, pastikan `storage` dan `bootstrap/cache` bisa ditulis oleh user Apache, misalnya dengan `chmod -R 777 storage bootstrap/cache` (khusus di komputer lokal).

Root project sudah dilengkapi `.htaccess` yang menolak semua akses di luar `public/`, jadi `.env`, database dan log tetap tertutup dari luar walaupun seluruh folder ada di dalam `htdocs`.

### Login demo

|             |                     |
| ----------- | ------------------- |
| Panel admin | `/admin`            |
| Email       | `admin@example.com` |
| Kata sandi  | `password`          |

Login ini hanya ada di instalasi lokal. Dengan `APP_ENV=production`, seeder tidak pernah memakai `password`: seeder mengambil `STORE_ADMIN_EMAIL` dan `STORE_ADMIN_PASSWORD` dari `.env`, atau membuat kata sandi acak lalu menampilkannya sekali saja. Kapan pun, `php artisan store:admin` bisa membuat admin baru atau me-reset kata sandi.

### Coba alur lengkapnya

1. Buka produk apa saja, masukkan ID seperti `123456789` dan zone `2345`, lalu tekan **Cek ID**.
2. Pilih nominal, pilih QRIS atau bank, lalu pesan.
3. Di halaman invoice, tekan **Simulasikan pembayaran**. Dalam sedetik status pesanan berpindah ke Dibayar, Diproses lalu Selesai, dan nomor SN muncul.

ID yang berakhiran `0000` sengaja ditolak oleh driver demo, jadi kamu juga bisa mencoba alur gagal, kirim ulang dan refund.

Untuk mencoba akun pembeli, buka `/login` dan masukkan email apa saja. Dengan `MAIL_MAILER=log`, kode masuk dan email kabar pesanan ditulis ke `storage/logs/laravel.log`, bukan dikirim.

### Muat katalog asli dari Omnisaku

[Omnisaku](https://omnisaku.com/dokumentasi-api) menyediakan development key gratis yang bisa membaca katalognya. Masukkan key ke `.env`, lalu jalankan:

```bash
php artisan omnisaku:sync --replace
```

Perintah ini mengimpor sekitar 200 produk dan 2.700 nominal (game, pulsa, token PLN, TV dan aplikasi premium) lengkap dengan gambar, menerapkan markup kamu (`CATALOG_MARKUP_PERCENT`) dan menggantikan katalog demo bawaan. Jalankan lagi kapan saja untuk memperbarui harga. Pilihan yang kamu atur di admin, seperti kategori, status populer dan produk yang disembunyikan, tetap dipertahankan.

Dengan development key atau production key dari akun Omnisaku milikmu sendiri, atur `FULFILLMENT_PROVIDER=omnisaku` dan `ACCOUNT_CHECKER=omnisaku` supaya pesanan yang sudah dibayar dikirim ke Omnisaku dan nickname dicek sungguhan. Key katalog bersama dari dokumentasi mereka hanya bisa membaca produk, jadi pesanan dan Cek ID akan dijawab `catalog_only`.

Di mode Development (key `osk_test_`), pesanan berstatus diproses selama 30 detik, lalu empat digit terakhir ID menentukan hasilnya: `1111` gagal dan dananya dikembalikan, `3333` tetap diproses, selain itu sukses dengan `SN-TEST`. ID yang berakhiran `0000` tidak ditemukan oleh Cek ID.

## Konfigurasi

Semua pengaturan ada di `.env`. Key yang paling penting:

| Key                                         | Fungsinya                                                                                                           |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`                                  | Nama toko saat pertama kali install. Setelah itu, pakai Admin > Pengaturan                                          |
| `STORE_DEMO_MODE`                           | Menampilkan tombol Simulasikan pembayaran. **Wajib `false` di production**                                          |
| `STORE_ADMIN_EMAIL`, `STORE_ADMIN_PASSWORD` | Admin pertama yang dibuat oleh `db:seed`. Kata sandi kosong: `password` di lokal, acak di production                |
| `STORE_ORDER_EXPIRY_MINUTES`                | Batas waktu pembeli untuk membayar, dalam menit                                                                     |
| `STORE_UNIQUE_CODE_MAX`                     | Kode unik terbesar yang ditambahkan ke transfer manual, default `999`, `0` mematikannya                             |
| `STORE_INVOICE_PREFIX`                      | Awalan nomor invoice, hasilnya seperti `OT-261213-K7QX9P2M`                                                         |
| `QUEUE_CONNECTION`                          | `sync` memproses pengiriman langsung di dalam request pembayaran. Di production, pakai `database` plus queue worker |
| `FULFILLMENT_PROVIDER`                      | `demo`, `omnisaku` atau `digiflazz`                                                                                 |
| `ACCOUNT_CHECKER`                           | `demo`, `omnisaku` atau `none`                                                                                      |
| `TRIPAY_*`, `MIDTRANS_*`, `DUITKU_*`        | Kredensial gateway. Biarkan kosong sampai kamu punya akun merchant                                                  |
| `OMNISAKU_*`, `DIGIFLAZZ_*`                 | Kredensial supplier                                                                                                 |
| `CATALOG_SYNC_SCHEDULE`                     | `daily` (default), `hourly` atau `off`: memperbarui harga Omnisaku untuk produk yang sudah ada di toko              |
| `MAIL_*`                                    | SMTP untuk kabar pesanan dan kode masuk. `log` (default) menulisnya ke `storage/logs`                               |
| `ORDER_MAIL`                                | `false` menghentikan email kabar pesanan. Kode masuk tetap dikirim                                                  |
| `WHATSAPP_DRIVER`, `FONNTE_TOKEN`           | `none` (default), `fonnte` atau `log`. Tes dengan `php artisan whatsapp:test 08...`                                 |
| `STORE_SHOWCASE`, `STORE_REPOSITORY_URL`    | Tambahan untuk demo publik: bagian ajakan clone repo ini dan partner katalog                                        |

Nilai bawaan brand (nama, warna, kontak) ada di satu tempat, yaitu `config/store.php`, dan bisa diubah dari panel admin.

## Arsitektur

```mermaid
sequenceDiagram
    participant B as Pembeli
    participant S as OpenTopup
    participant G as Payment gateway
    participant P as Supplier (H2H)
    B->>S: Checkout (StoreOrderRequest)
    S->>S: CreateOrder membaca harga dan biaya admin dari database
    S->>G: createPayment()
    G-->>B: QR, nomor VA atau halaman pembayaran
    G->>S: Webhook bertanda tangan
    S->>S: MarkOrderPaid (row lock, cek jumlah bayar, idempoten)
    S->>P: Job FulfillOrder, purchase()
    P-->>S: Hasil atau webhook bertanda tangan
    S-->>B: Invoice menampilkan nomor SN
```

```text
app/
├── Actions/          Logika bisnis: CreateOrder, MarkOrderPaid, SyncOmnisakuCatalog, ...
├── AccountCheck/     Driver Cek ID di balik contract AccountChecker
├── Enums/            OrderStatus beserta transisi yang diizinkan, AccountFieldSet, ...
├── Fulfillment/      Driver H2H di balik contract FulfillmentProvider
├── Http/             Controller tipis, Form Request, InvoiceResource publik
├── Integrations/     Client API (Omnisaku)
├── Jobs/             FulfillOrder, tidak pernah di-retry otomatis supaya tidak ada yang terbeli dua kali
├── Models/           Model Eloquent, query ada di named scope
├── Mail/             OrderUpdateMail dan LoginCodeMail, HTML sederhana yang tampil rapi di semua aplikasi email
├── Observers/        OrderObserver: setiap perubahan status mengabari pembeli dan memperbarui hitungan promo serta flash sale
├── Payments/         Driver gateway di balik contract PaymentGateway
└── WhatsApp/         Driver WhatsApp di balik contract WhatsAppSender, teks OrderMessage
resources/js/
├── pages/Store       Home, Product, Invoice, Lookup
├── pages/Admin       Dashboard, Orders, Products, Categories, PaymentMethods, Banners, Settings
├── components/       Komponen UI dasar, komponen toko dan admin
└── lib/              i18n, route Ziggy, tema, format rupiah dan tanggal
```

Beberapa keputusan desain yang perlu kamu tahu:

- **Harga dari browser tidak pernah dipercaya.** Checkout hanya mengirim ID. `CreateOrder` membaca harga dan menghitung biaya admin dalam basis point berupa bilangan bulat.
- **Harga pesanan dihitung di satu tempat.** `QuoteOrder` menerapkan flash sale, lalu kode promo, lalu biaya admin. Pratinjau di halaman produk, validasi checkout dan `CreateOrder` semuanya memakai class ini. Kalau total naik setelah pembeli mengonfirmasi (flash sale habis, harga baru disinkronkan), pesanan ditolak alih-alih menagih lebih mahal.
- **Pesanan yang belum dibayar menahan jatah kode promo dan unit flash sale-nya** dengan row lock, lalu mengembalikannya saat pesanan kedaluwarsa atau dibatalkan, jadi kuota tidak pernah terjual melebihi batas.
- **Pesanan menyimpan salinannya sendiri** untuk nama produk, nominal dan metode pembayaran, jadi mengubah atau menghapus data katalog tidak pernah merusak riwayat.
- **Perubahan status lewat satu tabel** di `OrderStatus::transitions()`. Webhook yang dikirim ulang tidak bisa mengubah pesanan yang dananya sudah dikembalikan menjadi selesai lagi.
- **Satu pengiriman per pesanan.** `FulfillOrder` mengklaim pesanan dengan row lock sebelum memanggil supplier, dan supplier menerima nomor invoice sebagai referensi.
- **Webhook yang hilang tidak membuat pesanan tertahan.** `orders:refresh` menanyakan status ke supplier setiap menit untuk pesanan yang masih diproses, sampai dua hari. Hasil yang masih menunggu tidak dicatat di riwayat.
- **Kolom akun berupa preset di kode** (`AccountFieldSet`), masing-masing dengan validasi ketat, bukan JSON bebas dari database.
- **Pembeli dan admin tidak pernah berbagi sesi.** Pembeli disimpan di tabel `customers` sendiri dengan guard `customer`, dan kode masuk membuktikan email itu miliknya, jadi pesanan lama dengan email tersebut ikut masuk ke riwayatnya.

## Mengembangkan OpenTopup

### Menambah payment gateway

1. Buat class yang mengimplementasikan `App\Payments\Contracts\PaymentGateway`. Dengan meng-extend `HttpGateway`, kamu langsung dapat akses config, HTTP client dan penanganan error yang aman.

   ```php
   class XenditGateway extends HttpGateway
   {
       protected function name(): string
       {
           return 'xendit';
       }

       public function createPayment(Order $order): PaymentInstruction
       {
           $this->requireConfig('secret_key');
           // Panggil gateway, lalu jelaskan cara pembeli membayar.
           return new PaymentInstruction(type: InstructionType::Redirect, checkoutUrl: $url);
       }

       public function parseWebhook(Request $request): PaymentNotification
       {
           // Verifikasi signature pada raw body dengan hash_equals().
           // Lempar InvalidWebhookSignature kalau tidak cocok.
       }

       public function acknowledge(PaymentNotification $notification): Response
       {
           return response()->json(['success' => true]);
       }
   }
   ```

2. Daftarkan di service provider dan tambahkan pengaturannya ke `config/payment.php` supaya muncul sebagai pilihan di panel admin:

   ```php
   app(PaymentManager::class)->extend('xendit', fn () => new XenditGateway(config('payment.gateways.xendit')));
   ```

3. Arahkan callback gateway ke `https://your-store.com/webhooks/payment/xendit`.
4. Tambahkan metode pembayaran di Admin > Metode pembayaran dengan gateway `xendit` dan kode channel-nya.

Route webhook, logging, pengecekan jumlah bayar dan idempotensi sudah diurus oleh `HandlePaymentWebhook`. Lihat `TripayGateway` untuk contoh lengkap dan `tests/Feature/Payments` untuk contract test yang bisa kamu salin.

### Menambah provider pengiriman (fulfillment)

Implementasikan `App\Fulfillment\Contracts\FulfillmentProvider` dengan `purchase()`, `checkStatus()` dan `parseWebhook()`, yang masing-masing mengembalikan `FulfillmentResult` (sukses dengan nomor SN, pending, atau gagal). Daftarkan dengan `app(FulfillmentManager::class)->extend('name', ...)`, cantumkan di `config/fulfillment.php`, lalu pilih per produk atau sebagai bawaan toko. Callback dari supplier masuk ke `/webhooks/fulfillment/{name}`. `OmnisakuProvider` dan `DigiflazzProvider` bisa jadi titik awal yang bagus.

### Menambah pengecek akun (Cek ID)

Implementasikan `App\AccountCheck\Contracts\AccountChecker::check()` lalu kembalikan `AccountCheckResult::found($nickname)` atau `notFound()`. Daftarkan dengan `app(AccountCheckManager::class)->extend('name', ...)` dan atur `ACCOUNT_CHECKER=name`.

### Menambah gateway WhatsApp

Implementasikan `App\WhatsApp\Contracts\WhatsAppSender::send()` dan lempar `WhatsAppException` kalau gateway menolak pesannya. Daftarkan dengan `app(WhatsAppManager::class)->extend('name', ...)` dan atur `WHATSAPP_DRIVER=name`. `FonnteSender` bisa jadi titik awal yang bagus. Status mana saja yang mengirim kabar, lewat email maupun WhatsApp, diatur di `store.order_updates` dalam `config/store.php`.

### Menambah jenis isian pembeli baru

Tambahkan case ke `App\Enums\AccountFieldSet` beserta kolomnya, aturan validasinya, dan cara memetakannya ke nomor pelanggan di supplier. Form di halaman produk, validasi checkout dan Cek ID akan langsung memakainya secara otomatis.

## Keamanan

Ditulis seolah ada pentester yang terus mengawasi dari balik bahu:

- **Webhook** diverifikasi dengan skema signature masing-masing gateway pada raw body dan `hash_equals`. Kalau secret belum dikonfigurasi, semua webhook ditolak. Pesanan harus milik gateway yang mengirim webhook, dan jumlah yang dibayar harus menutupi total.
- **Harga dan biaya admin** dihitung ulang di server. Browser hanya mengirim ID.
- **Validasi** ada di Form Request. Kolom akun memakai regex ketat, key yang tidak dikenal ditolak, model memakai `$fillable` eksplisit dan `is_admin` tidak pernah fillable.
- **Rate limit** untuk checkout, cek pesanan, Cek ID, kode promo, pencarian, webhook, kode masuk dan login admin.
- **Kode masuk pembeli** terdiri dari 6 angka, hanya disimpan sebagai HMAC selama 10 menit dan hangus setelah 5 kali salah. Paling banyak tiga kode dikirim ke satu alamat setiap sepuluh menit.
- **Halaman** yang ditulis admin berupa Markdown, dengan HTML mentah dibuang dan link `javascript:` ditolak.
- **Invoice yang tidak bisa ditebak** (8 karakter acak dari alfabet 32 karakter) dan data kontak yang disamarkan di halaman publik.
- **Content Security Policy** dengan nonce per request, plus header `nosniff`, frame dan referrer.
- **Upload** hanya menerima JPG, PNG dan WebP (tanpa SVG) dan disimpan dengan nama acak.
- **Link banner** menolak URL `javascript:`, `data:` dan protocol-relative.
- **Route admin** bahkan tidak dicantumkan di peta route JavaScript untuk pengunjung.
- **Pengaman XAMPP**: `.htaccess` di root menjaga `.env` dan file sensitif sejenisnya tetap tidak bisa diakses.

Menemukan celah keamanan? Silakan baca [SECURITY.md](SECURITY.md).

## Checklist sebelum go live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `STORE_DEMO_MODE=false`, `STORE_SHOWCASE=false`
- [ ] HTTPS di semua halaman, `APP_URL` diisi alamat https
- [ ] Admin memakai email sendiri dan kata sandi yang kuat (`STORE_ADMIN_*` sebelum melakukan seeding, atau `php artisan store:admin`), tidak ada akun yang masih memakai `password`
- [ ] `QUEUE_CONNECTION=database` dan `php artisan queue:work` terus berjalan (Supervisor atau process manager lain)
- [ ] Cron: `* * * * * php /path/to/artisan schedule:run` (menandai pesanan yang belum dibayar sebagai kedaluwarsa, memperbarui harga supplier, mengecek pesanan yang masih diproses)
- [ ] SMTP di `MAIL_*` dengan `MAIL_FROM_ADDRESS` dari domain sendiri, sudah dicek dengan masuk lewat `/login`
- [ ] Kalau ingin salinan WhatsApp saja: `WHATSAPP_DRIVER=fonnte` dengan `FONNTE_TOKEN`, sudah dicek dengan `php artisan whatsapp:test 08...`
- [ ] Halaman FAQ, syarat dan ketentuan, kebijakan privasi dan kebijakan refund sudah dibaca dan disesuaikan di Admin > Halaman
- [ ] Email tujuan notifikasi admin sudah diisi dan notifikasinya dinyalakan di Admin > Pengaturan
- [ ] Kredensial gateway dan supplier ada di `.env`, URL webhook sudah didaftarkan di dasbor masing-masing
- [ ] `php artisan config:cache route:cache view:cache`

## Pengujian

```bash
php artisan test
```

197 test Pest mencakup checkout, rate limit, privasi invoice, setiap signature gateway dan supplier (valid, palsu dan belum dikonfigurasi), webhook yang dikirim ulang, satu pengiriman per pesanan, kuota kode promo dan stok flash sale, email dan pesan WhatsApp kabar pesanan, kode masuk pembeli, sinkronisasi katalog dan aturan akses admin. Secara default test berjalan di SQLite, dan juga lulus di MySQL serta MariaDB.

```bash
composer run check   # semua yang dijalankan CI, dengan urutan yang sama. Juga jalan sebelum setiap git push.
npm run types        # TypeScript
composer lint:check  # Pint (butuh PHP 8.3+, ada di tools/pint)
```

Lihat [CONTRIBUTING.md](CONTRIBUTING.md#before-you-push) untuk pre-push hook.

## Roadmap

- [x] Akun pelanggan dengan riwayat pesanan dan ID tersimpan
- [ ] Top up saldo dan tingkatan harga reseller
- [x] Kode promo dan harga flash sale
- [x] Kode unik transfer untuk pembayaran bank manual
- [ ] Lebih banyak gateway (Xendit, iPaymu) dan supplier (VIP Reseller, Apigames)
- [x] Notifikasi WhatsApp (opsional)
- [x] Notifikasi email
- [x] Admin dalam Bahasa Indonesia dan Inggris
- [ ] Akun staf berbasis role
- [ ] Setup Docker dan panduan deploy sekali klik

Ide dan pull request sangat diterima, lihat [CONTRIBUTING.md](CONTRIBUTING.md).

## Aset pihak ketiga

- **Sampul demo** di `public/images/demo/covers` didesain khusus untuk project ini (gradasi, tata letak dan tipografi). Masing-masing menampilkan logo resmi atau ikon aplikasi produknya, diambil dari katalog Omnisaku dan Wikimedia Commons. Logo tersebut adalah merek dagang milik pemiliknya dan disertakan hanya agar demo mudah dikenali. Ganti sebelum go live.
- **Nama dan logo produk maupun brand** seperti Mobile Legends, Free Fire, Valorant, Telkomsel, DANA, GoPay atau Netflix adalah merek dagang milik pemiliknya masing-masing. Semuanya hanya dipakai sebagai label produk demo dan tidak berarti ada dukungan resmi dari mereka.
- **Gambar katalog** yang dimuat lewat `omnisaku:sync` disajikan dari Omnisaku dan milik pemiliknya masing-masing. Gambar tersebut bukan bagian dari repository ini. Ganti dengan gambar yang hak pakainya kamu miliki sebelum go live.
- **Plus Jakarta Sans**, **Oxanium** dan **JetBrains Mono** berlisensi SIL Open Font License, sedangkan ikon **Lucide** berlisensi ISC.

## Kontribusi

Laporan bug, fitur baru dan terjemahan sangat diterima. Baca dulu [CONTRIBUTING.md](CONTRIBUTING.md) dan [Kode Etik](CODE_OF_CONDUCT.md).

## Lisensi

[MIT](LICENSE). Bebas dipakai, di-rebrand dan dipakai untuk jualan.
