📦 Order Management System (OMS) - Skill Test

Sistem Manajemen Pesanan (OMS) tingkat perusahaan yang dibangun dengan Laravel 8, mengutamakan integritas data, efisiensi antrean (queue), dan skalabilitas arsitektur. Proyek ini diselesaikan sebagai bagian dari seleksi System Development Supervisor.

## 🚀 Arsitektur Utama
Sistem ini menggunakan pendekatan Clean Architecture untuk memisahkan logika bisnis dari infrastruktur:
- Service Layer: Mengelola logika bisnis utama (validasi harga, perhitungan berat, dan koordinasi API).
- Repository Pattern: Memisahkan logika kueri database untuk integritas data yang lebih baik.
- Event-Driven Architecture: Menggunakan Laravel Events & Listeners untuk memproses tugas berat di latar belakang.
- FIFO Inventory System: Sistem pelacakan stok fisik per unit (serialized) untuk akurasi nilai aset dan audit keuangan.

## 🗄️ Skema Database (ERD Highlights)
- Orders: Header transaksi, shipping cost, dan total amount.
- OrderItems: Snapshot produk (harga & nama) saat transaksi dibuat.
- ProductStocks: Tabel header nilai aset dan jumlah total stok.
- ProductStockDetails: Detail per unit fisik barang (item_code, status, unit_price).
- ProductStockLogs: Audit trail lengkap untuk setiap pergerakan barang (In/Out).
- OrderStatusHistories: Rekaman jejak waktu setiap perubahan status pesanan.

## ✨ Fitur Unggulan
1.  Idempotency Key: Menjamin satu pesanan hanya diproses sekali meskipun klien mengirimkan permintaan ganda.
2.  Atomic Transactions: Seluruh perubahan status (Order, Stok, Log) dibungkus dalam `DB::Transaction` untuk mencegah data "setengah matang".
3.  FIFO Physical Stock Tracking: Stok dikurangi berdasarkan barang yang paling lama di gudang, lengkap dengan pencatatan `total_value` dan `unit_price`.
4.  Automated Webhooks: Integrasi otomatis status pembayaran (Xendit simulasi) dan status pengiriman kurir.
5.  Low Stock Alert: Notifikasi otomatis ke tim gudang via email saat stok produk menyentuh batas kritis (<= 10 unit).
6.  Queue & Async Processing: Pengiriman email notifikasi dan request payment dijalankan secara asinkron agar API tetap responsif.

## 🛠️ Teknologi
- Framework: Laravel 8
- Database: MySQL 8.0
- Queue Driver: Database / Redis
- Integrasi API: FakeStore API (Product) & RajaOngkir/Komerce (Shipping)

## ⚙️ Instalasi

1.  Clone Repositori:
	bash
    	git clone [https://github.com/Optimus766hi/OMS-Skill-Test.git](https://github.com/Optimus766hi/OMS-Skill-Test.git)
    	cd OMS-Skill-Test

2.  Instal Dependensi:
    bash
    composer install
    

3.  Konfigurasi Environment:
    bash
    cp .env.example .env
    php artisan key:generate
    
    *Pastikan untuk mengisi database dan kredensial API eksternal di file `.env`.*

4.  Migrasi & Seeding:
    bash
    php artisan migrate --seed
    
    *Perintah ini akan membuat tabel dan mengisi stok awal (Product ID 1-5, masing-masing 50 unit) secara otomatis.*

5.  Jalankan Queue Worker:
    PENTING: Agar notifikasi email dan request payment berjalan, jalankan:
    bash
    php artisan queue:work
    

6.  Jalankan Server:
    bash
    php artisan serve
    

## 📚 API Documentation
Dokumentasi lengkap mengenai endpoint, header, dan contoh request/response dapat diakses melalui tautan berikut:
👉 [https://documenter.getpostman.com/view/20402929/2sBXqMKLEA]

## 📊 Alur Sistem (System Flow)
sequenceDiagram
    participant Client
    participant API as Order Controller
    participant Service as Order Service
    participant DB as Database (Atomic)
    participant Worker as Queue Worker

    Client->>API: POST /api/orders (Idempotency Key)
    API->>Service: processNewOrder()
    Service->>DB: DB Transaction: Lock Stock FIFO
    DB-->>Service: Success
    Service->>Worker: Dispatch OrderCreated Event
    Service-->>API: Return OrderResource (201)
    API-->>Client: Success JSON

    Note over Worker: Background: Send Email & Generate Payment
    