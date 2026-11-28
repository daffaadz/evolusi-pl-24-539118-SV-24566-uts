# Rencana Implementasi: Fitur Task Checklist

Pengerjaan fitur ini dibagi menjadi 5 langkah berurutan. Setiap langkah memiliki kriteria selesai/gagal yang berdiri sendiri dan diwujudkan dalam tepat **1 commit** pada branch `feat/checklist`.

## Langkah 1: Spesifikasi Produk, Bentuk Data, Kontrak API, dan Rencana Kerja
- **Target Berkas:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`
- **Kriteria Selesai:** Keempat berkas tersimpan di root repository, `PRD.md` berisi 4 bagian wajib maksimal satu halaman dengan acceptance criteria yang dapat diuji gagal, `erd.md` mendefinisikan relasi dan constraint DB, `openapi.yaml` mendokumentasikan seluruh endpoint sukses (`200`, `201`) dan error (`401`, `404`, `422`), dan `plan.md` memuat 5 langkah terstruktur.
- **Target Commit 1:** `docs(checklist): add PRD, ERD, OpenAPI contract, and implementation plan`

## Langkah 2: Skema Database dan Model Eloquent
- **Target Berkas:** `backend/database/migrations/2026_11_28_000001_create_task_checklists_table.php`, `backend/app/Models/TaskChecklist.php`, `backend/app/Models/Task.php`
- **Kriteria Selesai:** `php artisan migrate:fresh` berjalan tanpa error; tabel `task_checklists` terbentuk lengkap dengan foreign key `task_id -> tasks.id` (`cascadeOnDelete`), unique index `(task_id, title)`, serta kolom `note` nullable; relasi `Task::checklists()` dan `TaskChecklist::task()` terhubung.
- **Target Commit 2:** `feat(db): add task_checklists migration and Eloquent model relations`

## Langkah 3: Penulisan Feature Test Terlebih Dahulu (Fase Merah TDD)
- **Target Berkas:** `backend/tests/Feature/TaskChecklistApiTest.php`
- **Kriteria Selesai:** Seluruh acceptance criteria dari `PRD.md` ditulis sebagai test case PHPUnit (`201`, batas ke-4 ditolak `422`, task `completed` ditolak `422`, duplikat judul ditolak `422`, otorisasi `404`, toggle `is_done`, dan delete). Saat dijalankan dengan `php artisan test --filter=TaskChecklistApiTest`, seluruh test checklist **terbukti GAGAL (merah)** karena endpoint belum diimplementasikan.
- **Target Commit 3:** `test(checklist): add failing feature tests for task checklist acceptance criteria`

## Langkah 4: Implementasi Endpoint Backend dan Aturan Bisnis (Fase Hijau TDD)
- **Target Berkas:** `backend/app/Http/Controllers/Api/TaskChecklistController.php`, `backend/app/Http/Controllers/Api/TaskController.php`, `backend/routes/api.php`
- **Kriteria Selesai:** Controller dan routing `/tasks/{task}/checklists` diimplementasikan sesuai `openapi.yaml`, `TaskController` melakukan eager-loading `checklists`, dan eksekusi penuh `php artisan test` **LULUS (hijau)** tanpa melonggarkan atau mengubah isi `TaskChecklistApiTest.php`.
- **Target Commit 4:** `feat(api): implement task checklist endpoints and business rules`

## Langkah 5: Integrasi Antarmuka Frontend dan Verifikasi Docker Compose
- **Target Berkas:** `frontend/src/views/TasksView.vue`, `frontend/src/style.css`
- **Kriteria Selesai:** Panel checklist tampil pada kartu tugas di `TasksView.vue` (tampil daftar checklist, counter selesai, checkbox toggle, form tambah judul + catatan opsional, tombol hapus, serta banner error `422` dari server); `npm run build` sukses dan fitur terbukti berjalan end-to-end melalui stack `docker compose up --build -d`.
- **Target Commit 5:** `feat(frontend): add task checklist UI to TasksView`
