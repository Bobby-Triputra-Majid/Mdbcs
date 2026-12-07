# CRUD Data Mahasiswa (100.000 data + Indexing)

Aplikasi web CRUD (PHP + MySQL) untuk tabel `mahasiswa` berisi **100.000 baris** dengan indexing,
dijalankan di **VM Ubuntu (VirtualBox)**, kode diambil (*pull*) dari **GitHub**, dan dibuka di **HP** lewat tunneling **ngrok**.

```
┌──────────── VM Ubuntu (VirtualBox) ────────────┐
│  MySQL (db_mahasiswa) ◄── APP PHP (CRUD) ◄─────┼── git pull ── GitHub
└────────────────────────────┬───────────────────┘
                             │ ngrok http 80
                             ▼
                 https://xxxx.ngrok-free.app  ──►  HP
```

## Fitur
| Fitur | File |
|---|---|
| **Create** – tambah mahasiswa (validasi + cek NIM/email unik) | `form.php` |
| **Read** – daftar, cari NIM/nama, filter prodi/angkatan/status, pagination | `index.php` |
| **Update** – edit data | `form.php?id=…` |
| **Delete** – hapus data | `delete.php` |
| **Uji Indexing** – bandingkan waktu query dengan vs tanpa index + `EXPLAIN` | `indexing.php` |

## Database
- `database/schema.sql` – membuat database `db_mahasiswa` + tabel + index
- `database/create_user.sql` – user aplikasi `mhs_app`
- `database/seed.php` – mengisi 100.000 data dummy

Index pada tabel `mahasiswa`:

| Index | Kolom | Kegunaan |
|---|---|---|
| `PRIMARY` | `id` | clustered index |
| `uk_nim` (UNIQUE) | `nim` | cari NIM, cegah NIM ganda |
| `uk_email` (UNIQUE) | `email` | cegah email ganda |
| `idx_nama` | `nama` | cari awalan nama (`LIKE 'abc%'`) |
| `idx_prodi_angkatan` (composite) | `prodi, angkatan` | filter prodi + angkatan |
| `idx_status` | `status` | filter status |
| `idx_ipk` | `ipk` | urut / ranking IPK |

## Menjalankan di VM Ubuntu
```bash
sudo git clone <URL_REPO_GITHUB> /var/www/html/crud-mahasiswa
cd /var/www/html/crud-mahasiswa
sudo bash deploy/setup_vm.sh          # install LAMP, buat DB, isi 100k data, install ngrok
ngrok config add-authtoken <TOKEN>    # token dari https://dashboard.ngrok.com
ngrok http 80
```
Buka `https://xxxx.ngrok-free.app/crud-mahasiswa/` di HP.

Update kode dari GitHub: `sudo bash deploy/update.sh`

## Menjalankan di Windows (XAMPP)
```bash
mysql -uroot < database/schema.sql
mysql -uroot < database/create_user.sql
php database/seed.php
```
Buka `http://localhost/crud-mahasiswa/`.
