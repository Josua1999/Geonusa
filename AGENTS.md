<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

<geonusa-ai-maintenance-rules>
# Catatan Wajib untuk AI (Pemeliharaan Kode & Anti-Penumpukan)

Aturan berikut WAJIB dipatuhi oleh setiap AI yang mengembangkan atau memodifikasi repositori GEONUSA:

1. **Jangan Mempertahankan Kode, Aset, atau Skrip yang Tidak Digunakan**
   - Setiap kali mengganti fitur, gambar (`public/images/*`), rute, komponen, controller, atau gaya CSS, **hapus** versi lama/yatim yang sudah tidak direferensikan agar proyek tetap bersih dan ringan.
   - Jangan meninggalkan file cadangan (`*.bak`, `*.orig`, `*_v2`, `*_old`) di dalam direktori repositori (`app/`, `resources/`, `public/`, `routes/`).

2. **Dilarang Menumpuk-numpuk Program**
   - Lakukan modifikasi langsung (in-place) atau ekstrak ke helper/service terpusat (seperti `GeothermalMediaService`) daripada membuat file/controller/komponen duplikat yang saling tumpang tindih.
   - Jangan menumpuk skrip debug, tangkapan layar uji coba, atau folder sementara (seperti `scratch/` atau file `.cjs`/`.mjs`/`.py` satu kali pakai) di dalam akar repositori. Jika perlu skrip sementara, simpan di luar repo atau bersihkan kembali setelah selesai.

3. **Jaga Fitur Aktif & Isolasi Perubahan Responsif**
   - Perubahan khusus tampilan **mobile** (mis. `<source media="(max-width: 767px), (orientation: portrait)">` atau kelas `md:` / Tailwind responsif) **tidak boleh mengganggu** tata letak, aset, atau fungsi tampilan **desktop**, begitu juga sebaliknya.
   - Pastikan build (`npm run build`) dan pengujian terkait (`php artisan test`) selalu lulus tanpa residu file tak terpakai setelah perubahan selesai.
</geonusa-ai-maintenance-rules>
