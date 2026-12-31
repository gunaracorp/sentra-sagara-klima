# 🧬 GIT-PUSH — Memuat SENTRA SAGARA KLIMA CMS ke github.com/gunaracorp/komprenusa

> Karena push butuh kredensial GitHub milik Anda, langkah ini dijalankan di komputer/terminal Anda sendiri. Paket sudah berupa **git repo ter-inisialisasi dengan commit pertama** — tinggal tambahkan remote dan push.

## 1. Persiapan sekali saja

```bash
# pastikan git terpasang
git --version

# identitas commit (sekali saja di komputer ini)
git config --global user.name  "gunaracorp"
git config --global user.email "email-anda@sagaraklima.web.id"
```

Autentikasi GitHub — pilih salah satu:
- **HTTPS + Personal Access Token**: GitHub → Settings → Developer settings → Personal access tokens → Generate (scope `repo`). Token dipakai sebagai password saat push.
- **SSH**: buat key (`ssh-keygen -t ed25519`) → tempel publik key ke GitHub → Settings → SSH and GPG keys.

## 2. Push paket ini ke repo

```bash
cd sagara-cms                    # folder paket (sudah `git init` + commit awal)

git remote add origin https://github.com/gunaracorp/komprenusa.git
git branch -M main
git push -u origin main            # masukkan username + token/SSH saat diminta
```

> Repo `komprenusa` saat ini berisi proyek Next.js lama. **Dua pilihan:**
> - **Replace total (disarankan)**: di GitHub → Settings → Danger Zone → *Delete this repository* → buat repo kosong baru bernama `komprenusa` (tanpa README) → jalankan push di atas.
> - **Replace via force push** (menjaga riwayat issues/settings): `git push -u origin main --force`. Riwayat commit lama Next.js akan hilang dari branch main.
> - Ingin menyimpan arsip kode lama? Push dulu ke branch arsip: `git push origin <sha-lama>:refs/heads/archive-nextjs` dari clone lama.

## 3. Verifikasi

```bash
git log --oneline            # commit awal SENTRA SAGARA KLIMA CMS v1.0.0
git remote -v                # origin → gunaracorp/komprenusa
```
Buka `https://github.com/gunaracorp/komprenusa` — README.md tier-max akan tampil dengan logo & lencana.

## 4. Alur kerja update berikutnya

```bash
# kerjakan perubahan, lalu:
git add . && git commit -m "feat: tambah modul keranjang"
git push origin main

# konvensi pesan commit (Conventional Commits, konsisten dengan repo lama):
#   feat:   fitur baru        → versi MINOR (v1.1.0)
#   fix:    perbaikan bug     → versi PATCH (v1.0.1)
#   docs:   dokumentasi       → PATCH
#   feat!:  breaking change   → MAJOR  (v2.0.0, codename era baru)
```

Setiap rilis: naikkan versi di `app/bootstrap.php` (`SSK_VERSION` + `SSK_CODENAME`), tambahkan entri `CHANGELOG.md`, commit `release: v1.x.y «codename»`, dan buat GitHub Release.

## 5. Apa yang TIDAK ikut ke GitHub (sudah di .gitignore)

```txt
config.php                ← kredensial database hosting — JANGAN pernah commit
data/sagara.sqlite*     ← database mode demo
data/uploads/ · data/logs/ · data/backup/
```
Jadi repo tetap bersih dan aman — kredensial hanya hidup di server hosting.
