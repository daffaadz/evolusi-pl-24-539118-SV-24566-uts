# PRD: Fitur Task Checklist

## 1. Masalah
Saat ini setiap tugas (`task`) pada aplikasi Task Manager hanya memiliki judul, deskripsi teks bebas, dan satu status global (`pending`, `in_progress`, `completed`). Pengguna tidak dapat memecah satu tugas besar menjadi langkah-langkah kerja kecil yang bisa dicentang satu per satu tanpa membuat banyak tugas terpisah yang memenuhi daftar utama.

## 2. Penggunanya Siapa
Pengguna terdaftar yang sudah masuk (terautentikasi via Bearer Token Sanctum) dan mengelola daftar tugas pribadinya pada Task Workspace.

## 3. Out of Scope
1. Sub-checklist bertingkat (checklist di dalam checklist) atau pengurutan ulang dengan drag-and-drop.
2. Penugasan item checklist ke pengguna lain (kolaborasi multi-user).
3. Batas waktu (`due_date`) atau pengingat notifikasi per item checklist.
4. Perubahan otomatis status tugas induk menjadi `completed` ketika semua checklist dicentang (status tugas tetap dikendalikan secara eksplisit oleh pengguna).

## 4. Acceptance Criteria
1. **Batas maksimal 3 item per tugas (aturan bisnis):** Pengguna dapat menambahkan item checklist pada tugas miliknya yang berstatus `pending` atau `in_progress` (HTTP `201`), tetapi permintaan menambah item checklist ke-4 pada tugas yang sama **harus ditolak dengan HTTP `422`** dan pesan `"Maksimal 3 item checklist per tugas."`.
2. **Penguncian tugas selesai (aturan bisnis):** Permintaan menambah (`POST`), mengubah status selesai (`PATCH`), atau menghapus (`DELETE`) item checklist pada tugas induk yang berstatus `completed` **harus ditolak dengan HTTP `422`** dan pesan `"Checklist tidak dapat diubah karena tugas sudah selesai."`.
3. **Judul checklist unik dalam satu tugas (aturan database dan validasi):** Penambahan item checklist dengan `title` yang sama pada `task_id` yang sama **harus ditolak dengan HTTP `422`** dan error validasi pada field `title`.
4. **Otorisasi kepemilikan tugas:** Permintaan melihat, menambah, mengubah, atau menghapus checklist pada `task_id` milik pengguna lain (atau `checklist_id` yang bukan milik `task_id` tersebut) **harus ditolak dengan HTTP `404`**.
5. **Kolom opsional dan panjang input:** Kolom `note` bersifat opsional (`nullable`, maksimal 255 karakter), sedangkan `title` wajib diisi (maksimal 120 karakter); payload tidak valid ditolak dengan HTTP `422`.
