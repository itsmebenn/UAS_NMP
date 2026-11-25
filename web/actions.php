<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$pdo = requireDB();

if (!verifyCsrf()) {
    setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
    safeRedirect('index.php');
}

$action = trim((string) ($_POST['action'] ?? ''));
$user = requireLogin($pdo);
$userId = (int) $user['id'];

try {
    switch ($action) {
        case 'shelf_save':
            $mediaId = (int) ($_POST['id_media'] ?? 0);
            $status = trim((string) ($_POST['status'] ?? 'wishlist'));
            if ($mediaId <= 0 || !in_array($status, ['wishlist', 'in_progress', 'completed'], true)) {
                setFlash('error', 'Data rak tidak valid.');
                break;
            }
            $completedExpr = $status === 'completed' ? 'NOW()' : 'NULL';
            $sql = "INSERT INTO shelf (id_user, id_media, status, completed_at)
                    VALUES (?, ?, ?, $completedExpr)
                    ON DUPLICATE KEY UPDATE
                        status = VALUES(status),
                        completed_at = IF(VALUES(status) = 'completed', COALESCE(completed_at, NOW()), NULL)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $mediaId, $status]);
            $sMeta = shelfStatusMeta($status);
            setFlash('success', 'Status rak berhasil diperbarui menjadi "' . $sMeta['label'] . '".');
            break;

        case 'shelf_remove':
            $mediaId = (int) ($_POST['id_media'] ?? 0);
            if ($mediaId > 0) {
                $stmt = $pdo->prepare('DELETE FROM shelf WHERE id_user = ? AND id_media = ?');
                $stmt->execute([$userId, $mediaId]);
                setFlash('success', 'Item berhasil dihapus dari rak kamu.');
            }
            break;

        case 'review_save':
            $mediaId = (int) ($_POST['id_media'] ?? 0);
            $rating = (int) ($_POST['rating'] ?? 0);
            $comment = trim((string) ($_POST['comment'] ?? ''));
            if ($mediaId <= 0 || $rating < 1 || $rating > 5) {
                setFlash('error', 'Rating harus antara 1 sampai 5 bintang.');
                break;
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (id_user, id_media, rating, comment)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                     rating = VALUES(rating),
                     comment = VALUES(comment),
                     updated_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute([$userId, $mediaId, $rating, $comment !== '' ? $comment : null]);
            syncMediaRating($pdo, $mediaId);
            $pdo->commit();
            setFlash('success', 'Ulasan kamu berhasil disimpan!');
            break;

        case 'review_delete':
            $mediaId = (int) ($_POST['id_media'] ?? 0);
            if ($mediaId > 0) {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('DELETE FROM reviews WHERE id_user = ? AND id_media = ?');
                $stmt->execute([$userId, $mediaId]);
                syncMediaRating($pdo, $mediaId);
                $pdo->commit();
                setFlash('success', 'Ulasan kamu berhasil dihapus.');
            }
            break;

        case 'toggle_follow':
            $targetId = (int) ($_POST['target_user_id'] ?? 0);
            if ($targetId <= 0 || $targetId === $userId) {
                setFlash('warning', 'Tidak dapat mengikuti akun tersebut.');
                break;
            }
            $chk = $pdo->prepare('SELECT 1 FROM followers WHERE id_user1 = ? AND id_user2 = ?');
            $chk->execute([$userId, $targetId]);
            if ($chk->fetchColumn()) {
                $del = $pdo->prepare('DELETE FROM followers WHERE id_user1 = ? AND id_user2 = ?');
                $del->execute([$userId, $targetId]);
                setFlash('info', 'Berhenti mengikuti pengguna.');
            } else {
                $ins = $pdo->prepare('INSERT INTO followers (id_user1, id_user2) VALUES (?, ?)');
                $ins->execute([$userId, $targetId]);
                setFlash('success', 'Berhasil mengikuti pengguna!');
            }
            break;

        case 'profile_update':
            $name = trim((string) ($_POST['name'] ?? ''));
            $bio = trim((string) ($_POST['bio'] ?? ''));
            $avatarUrl = trim((string) ($_POST['avatar_url'] ?? ''));
            if ($name === '') {
                setFlash('error', 'Nama lengkap tidak boleh kosong.');
                break;
            }
            $prefs = [
                'isMovieEnabled' => isset($_POST['pref_movie']),
                'isBooksEnabled' => isset($_POST['pref_book']),
                'isMusicEnabled' => isset($_POST['pref_music']),
                'isGameEnabled'  => isset($_POST['pref_game']),
            ];
            $stmt = $pdo->prepare(
                'UPDATE users SET name = ?, bio = ?, avatar_url = ?, preferences = ? WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $bio !== '' ? $bio : null,
                $avatarUrl !== '' ? $avatarUrl : null,
                json_encode($prefs),
                $userId,
            ]);
            setFlash('success', 'Profil dan preferensi media berhasil diperbarui.');
            break;

        case 'sync_ratings':
            syncAllMediaRatings($pdo);
            setFlash('success', 'Seluruh rating media berhasil disinkronisasi dari tabel reviews.');
            break;

        default:
            setFlash('error', 'Aksi tidak dikenali.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', 'Terjadi kesalahan: ' . $e->getMessage());
}

safeRedirect('index.php');
