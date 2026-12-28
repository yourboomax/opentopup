# OpenTopup · Kebutuhan produk

> Ringkasan retrospektif ini disusun dari artefak produk yang sudah ada. “Sudah ada” berarti tersedia di repositori, bukan bukti penggunaan atau keberhasilan di produksi.

[Beranda](../README.md) · [Diagram](./DIAGRAM.md)

## Masalah dan pengguna

Pembeli perlu memantau pembayaran dan pengiriman sebagai dua tahap terpisah. Pengelola memerlukan jalur demo yang tidak memproses transaksi nyata serta cara mengganti integrasi tanpa memindahkan logika toko.

## Tujuan dan ruang lingkup

Cakupan meliputi katalog, promo, akun pelanggan, invoice, pengelolaan dan kontrak integrasi. Penambahan saldo dan tingkatan harga reseller masih berupa [usulan dalam roadmap](../README.md#roadmap).

## Kebutuhan fungsional

| Kebutuhan                                                                         | Status    | Bukti                                                                 |
| --------------------------------------------------------------------------------- | --------- | --------------------------------------------------------------------- |
| Cari produk, filter kategori dan pilih nominal dengan harga promo bila tersedia   | Sudah ada | [Promo](../tests/Feature/Storefront/PromoAndFlashSaleTest.php)        |
| Periksa isian akun, nominal, biaya dan metode pembayaran sebelum menyetujui total | Sudah ada | [Tes checkout](../tests/Feature/Storefront/CheckoutTest.php)          |
| Pisahkan pelunasan dari pengiriman serta rekam perubahan status                   | Sudah ada | [Proses pesanan](../app/Actions/Orders/)                              |
| Tinjau riwayat pembelian dan identitas gim yang disimpan                          | Sudah ada | [Akun pelanggan](../tests/Feature/Storefront/CustomerAccountTest.php) |

## Alur utama

Pembeli memilih produk, mengisi tujuan, memeriksa rincian tagihan dan membuat pesanan. Aplikasi menerima konfirmasi pembayaran lalu mengirim pesanan melalui jalur pemenuhan. Invoice menampilkan perkembangan hasilnya. [Lihat diagram alur](./DIAGRAM.md#alur-pengguna).

## Kebutuhan nonfungsional dan batasan

- Konfirmasi yang sama tidak boleh memproses pembayaran berulang. Periksa [tes webhook](../tests/Feature/Payments/PaymentWebhookTest.php).
- Jangan menyalin konfigurasi aktif atau informasi pelanggan ke tangkapan layar. Kirim laporan sensitif mengikuti [kebijakan keamanan](../SECURITY.md).
- Nilai contoh dan hasil demo bukan bukti aktivasi kanal nyata.
