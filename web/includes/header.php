<?php
declare(strict_types=1);

/**
 * Header & Navigasi utama OmniShelf.
 * Variabel opsional sebelum include:
 * - $pageTitle (string)
 * - $activeNav (string: 'home'|'explore'|'shelf'|'community'|'manage'|'profile')
 * - $pdo (PDO)
 */

$pageTitle = $pageTitle ?? 'OmniShelf';
$activeNav = $activeNav ?? '';
$authUser = isset($pdo) && $pdo instanceof PDO ? currentUser($pdo) : null;
$flash = getFlash();
$globalSearch = trim((string) ($_GET['q'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — OmniShelf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-logo">OS</span>
            <span class="brand-text">Omni<strong>Shelf</strong></span>
        </a>

        <form action="explore.php" method="get" class="nav-search" role="search">
            <input type="search" name="q" value="<?= e($globalSearch) ?>" placeholder="Cari film, buku, musik, game, kreator...">
            <button type="submit" aria-label="Cari">🔍</button>
        </form>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Menu">☰</button>

        <nav class="nav-links" id="navLinks">
            <a href="index.php" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a>
            <a href="explore.php" class="<?= $activeNav === 'explore' ? 'active' : '' ?>">Jelajahi</a>
            <a href="community.php" class="<?= $activeNav === 'community' ? 'active' : '' ?>">Komunitas</a>
            <?php if ($authUser): ?>
                <a href="shelf.php" class="<?= $activeNav === 'shelf' ? 'active' : '' ?>">Rak Saya</a>
                <a href="manage_media.php" class="<?= $activeNav === 'manage' ? 'active' : '' ?>">+ Media</a>
                <div class="nav-user">
                    <a href="profile.php?id=<?= (int) $authUser['id'] ?>" class="nav-user-pill <?= $activeNav === 'profile' ? 'active' : '' ?>">
                        <img src="<?= e(userAvatarUrl($authUser)) ?>" alt="<?= e($authUser['name']) ?>">
                        <span><?= e($authUser['username']) ?></span>
                    </a>
                    <a href="logout.php" class="btn btn-ghost btn-sm" title="Keluar">Keluar</a>
                </div>
            <?php else: ?>
                <div class="nav-auth">
                    <a href="login.php" class="btn btn-ghost btn-sm">Masuk</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Daftar</a>
                </div>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container flash-wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
        </div>
    </div>
<?php endif; ?>

<main class="main-content">
