# TODO List for POS Application Development

## 1. Project Structure Setup
- [x] Create folders: login, master, transaksi, dashboard, utils, assets, reports
- [x] Create index.php as entry point
- [x] Create config.php for database connection

## 2. Database Setup
- [x] Create schema.sql with tables: users, barang, supplier, customer, penjualan, detail_penjualan
- [ ] Run schema.sql to create database

## 3. Authentication System
- [x] Create login.php with form and session handling
- [x] Create logout.php
- [x] Add session checks to protected pages
- [x] Create register.php for new user registration

## 4. Dashboard
- [x] Create dashboard.php with stats (daily sales, top items)
- [x] Include charts using Chart.js

## 5. Master Data
- [x] Create master/barang.php (CRUD for items)
- [x] Create master/supplier.php (CRUD for suppliers)
- [x] Create master/customer.php (CRUD for customers)
- [x] Use Bootstrap modals for add/edit forms

## 6. Transactions
- [x] Create transaksi/penjualan.php (sales page with cart)
- [x] Implement add to cart, calculate totals, discounts, taxes
- [x] Add payment methods (Cash, Transfer, E-Wallet, QRIS)
- [x] Generate PDF receipt using a library (e.g., FPDF)

## 7. Reports
- [x] Create reports/laporan_penjualan.php (sales reports with filters)
- [x] Create reports/laporan_stok.php (stock reports)
- [ ] Add export to PDF/Excel functionality

## 8. Settings
- [x] Create utils/pengaturan.php (edit store name, logo, theme)
- [x] Implement theme toggle (light/dark mode)

## 9. Assets and UI
- [x] Add Bootstrap CSS/JS to assets/
- [x] Add custom CSS and JS files
- [x] Ensure responsive design
- [x] Implement sidebar navigation for all pages

## 10. Testing and Finalization
- [x] Test all features on localhost
- [ ] Fix any bugs
- [ ] Add security measures (CSRF, input validation)
