select id_user, count(*) as r from reviews group by id_user order by r desc;
select id_media, count(*) as r from reviews group by id_media order by r desc;

select * from media_items where title like "%doom%";
-- 134, 99, 1759
USE omnishelf_db;
START TRANSACTION;

-- 1. Hapus maksimal N review secara acak per user untuk ID target tertentu
--    Ganti angka 2 pada `WHERE rn <= 2` sesuai jumlah N yang diinginkan
DELETE r
FROM reviews r
JOIN (
    SELECT id
    FROM (
        SELECT
            id,
            ROW_NUMBER() OVER (PARTITION BY id_user ORDER BY RAND()) AS rn
        FROM reviews
        WHERE 1 = 1
          -- Targetkan user tertentu (hapus/komentari baris ini jika ingin semua user)
          AND id_user IN (13)
          -- Targetkan media tertentu (hapus/komentari baris ini jika ingin semua media)
          -- AND id_media IN (41, 99, 134, 1759)
    ) ranked
    WHERE rn <= 90
) target ON r.id = target.id;

-- 2. Sinkronkan ulang statistik rating di media_items
UPDATE media_items m
LEFT JOIN (
    SELECT
        id_media,
        SUM(rating) AS r_sum,
        COUNT(*) AS r_cnt,
        ROUND(AVG(rating), 2) AS r_avg
    FROM reviews
    GROUP BY id_media
) r ON m.id = r.id_media
SET m.rating_sum = COALESCE(r.r_sum, 0),
    m.rating_count = COALESCE(r.r_cnt, 0),
    m.avg_rating = COALESCE(r.r_avg, 0.00);

COMMIT;