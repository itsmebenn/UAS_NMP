USE omnishelf_db;

START TRANSACTION;

UPDATE media_items
SET
    poster_url = REGEXP_REPLACE(poster_url, '\\.[a-zA-Z0-9]+$', '.webp'),
    banner_url = REGEXP_REPLACE(banner_url, '\\.[a-zA-Z0-9]+$', '.webp')
WHERE poster_url IS NOT NULL
   OR banner_url IS NOT NULL;

-- Cek beberapa hasil sebelum permanen
SELECT id, poster_url, banner_url FROM media_items LIMIT 10;

COMMIT;
-- Jalankan ROLLBACK; (bukan COMMIT) jika hasil belum sesuai