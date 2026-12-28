# OpenTopup · Diagram sistem

[Beranda](../README.md) · [PRD](./PRD.md)

## Arsitektur sistem

Rujukan implementasi: [Promo](../tests/Feature/Storefront/PromoAndFlashSaleTest.php) · [Tes checkout](../tests/Feature/Storefront/CheckoutTest.php).

```mermaid
flowchart TD
    UI[Etalase Inertia] --> Quote[Hitung total]
    Quote --> Order[Pesanan]
    Order --> Pay[Pembayaran]
    Pay -->|Lunas| Delivery[Pengiriman]
    Delivery --> Events[Riwayat status]
    Order --> Events
    Events --> Invoice[Invoice]
```

## Alur pengguna

Pembeli memilih produk, mengisi tujuan, memeriksa rincian tagihan dan membuat pesanan. Aplikasi menerima konfirmasi pembayaran lalu mengirim pesanan melalui jalur pemenuhan. Invoice menampilkan perkembangan hasilnya.

```mermaid
flowchart TD
    P[Pilih produk dan nominal] --> C[Periksa tujuan dan total]
    C --> I[Buat invoice]
    I --> State{Pembayaran}
    State -->|Menunggu| W[Periksa invoice yang sama]
    State -->|Lunas| D[Proses pengiriman]
    D --> R[Lihat hasil atau tindak lanjut]
```

## ERD inti

Hanya tabel dan kolom inti yang ditampilkan. Tabel pendukung lain tidak digambar.

```mermaid
erDiagram
    categories ||--o{ products : mengelompokkan
    products ||--o{ denominations : menawarkan
    products |o--o{ orders : dipilih
    denominations |o--o{ orders : nominal
    payment_methods |o--o{ orders : metode
    orders ||--o{ order_events : mencatat
    orders |o--o{ webhook_calls : pemberitahuan
    orders {
        bigint id PK
        string invoice UK
        bigint product_id FK
        bigint denomination_id FK
        bigint payment_method_id FK
        string status
    }
    denominations {
        bigint id PK
        bigint product_id FK
    }
    order_events {
        bigint order_id FK
    }
```

[Katalog](../database/migrations/2026_12_13_000002_create_products_table.php) menghubungkan produk dengan nominal. Pada [pesanan](../database/migrations/2026_12_13_000004_create_orders_table.php), referensi produk, nominal dan metode bersifat opsional. `order_events` wajib memiliki pesanan, `webhook_calls` dapat belum terhubung.
