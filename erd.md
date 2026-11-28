# ERD: Fitur Task Checklist

## 1. Ringkasan Relasi Entitas

```mermaid
erDiagram
    users ||--o{ tasks : "owns"
    tasks ||--o{ task_checklists : "has"

    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }

    tasks {
        bigint id PK
        bigint user_id FK
        string title
        text description
        string status
        timestamp created_at
        timestamp updated_at
    }

    task_checklists {
        bigint id PK
        bigint task_id FK
        string title
        string note
        boolean is_done
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Detail Tabel `task_checklists`

| Kolom | Tipe Data | Constraint & Aturan Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identifier unik item checklist |
| `task_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY REFERENCES tasks(id) ON DELETE CASCADE` | Relasi ke tugas induk; terhapus otomatis jika tugas dihapus |
| `title` | `VARCHAR(120)` | `NOT NULL`, bagian dari `UNIQUE(task_id, title)` | Nama langkah checklist, unik dalam satu tugas |
| `note` | `VARCHAR(255)` | `NULLABLE` | Catatan singkat opsional untuk langkah tersebut |
| `is_done` | `BOOLEAN` | `NOT NULL`, `DEFAULT false` | Status penyelesaian langkah (`true` = selesai) |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan record |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan terakhir record |

## 3. Aturan yang Ditegakkan di Level Database vs Aplikasi

1. **Ditegakkan langsung di Database (via migrasi):**
   * **Integritas Referensial (`FOREIGN KEY`):** `task_id` merujuk `tasks.id` dengan `ON DELETE CASCADE` sehingga tidak ada record yatim (*orphan*).
   * **Keunikan Langkah (`UNIQUE`):** Kombinasi `(task_id, title)` diindeks unik (`task_checklists_task_id_title_unique`) agar duplikasi nama langkah dalam satu tugas mustahil tersimpan. Panjang `title` dibatasi `120` karakter agar aman di batas panjang indeks `utf8mb4` MariaDB.
   * **Kewajiban Kolom (`NOT NULL` / `NULLABLE`):** `task_id`, `title`, dan `is_done` wajib bernilai; hanya `note` yang boleh `NULL`.
2. **Ditegakkan di Level Aplikasi (Business Logic Controller):**
   * Batas maksimal 3 item checklist per `task_id`.
   * Penguncian modifikasi checklist saat `tasks.status === 'completed'`.
   * Pemeriksaan kepemilikan `tasks.user_id === auth()->id()`.
