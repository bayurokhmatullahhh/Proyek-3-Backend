<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel
# 🌐 Smart Urban Health - Backend API (Laravel 11)

Repositori ini berisi *source code* layanan Back-end API untuk mendukung ekosistem **Smart Urban Health**. Dibangun menggunakan **Laravel 11**, sistem ini berfungsi sebagai *core engine* yang mengelola basis data penanganan triase medis, menyediakan endpoint untuk aplikasi mobile (Flutter), serta menjembatani komunikasi data menuju ML/Chatbot engine berbasis Python.

---

## 🚀 Fitur Utama Backend
*   **RESTful API Ecosystem:** Endpoint terstruktur untuk kebutuhan registrasi, autentikasi, manajemen riwayat triase, dan integrasi eksternal.
*   **Secure Authentication:** Implementasi sistem autentikasi yang aman untuk menjaga kerahasiaan data medis pengguna.
*   **AI/ML Integration Bridge:** Menyediakan mekanisme *request-response* yang efisien untuk mengirimkan data klinis awal ke server Machine Learning dan mengembalikan hasil triase ke klien.
*   **Optimized Database Architecture:** Skema database yang dirancang untuk mendukung pencatatan rekam medis digital awal secara cepat dan konsisten.

---

## 🛠️ Tech Stack & Prasyarat

Sebelum menjalankan proyek ini, pastikan lingkungan pengembangan Anda telah memenuhi spesifikasi berikut:

*   **PHP:** v8.2 atau lebih baru
*   **Framework:** Laravel 11.x
*   **Database:** MySQL / PostgreSQL
*   **Dependency Manager:** Composer

---

## 🔧 Panduan Instalasi dan Menjalankan Proyek

Ikuti langkah-langkah berikut untuk memasang backend di lingkungan lokal Anda:

### 1. Masuk ke Direktori & Install Dependensi
```bash
cd backend_api
composer install
