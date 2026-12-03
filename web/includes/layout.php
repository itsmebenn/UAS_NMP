<?php
require_once __DIR__ . '/bootstrap.php';

function renderHeader(string $pageTitle, string $activeKey = 'explore', bool $isAdminSection = false): void
{
    global $dbError;
    $user = currentUser();
    $flashes = popFlashes();

    $mainNav = array(
        array('key' => 'explore', 'label' => 'Beranda', 'href' => appUrl('index.php')),
        array('key' => 'browse', 'label' => 'Katalog', 'href' => appUrl('browse.php')),
        array('key' => 'curated', 'label' => 'Kurasi', 'href' => appUrl('curated.php')),
        array('key' => 'shelf', 'label' => 'Rak & Koleksi', 'href' => appUrl('shelf.php')),
        array('key' => 'community', 'label' => 'Komunitas', 'href' => appUrl('community.php')),
        array('key' => 'admin', 'label' => 'Panel Admin', 'href' => appUrl('admin/index.php')),
    );

    $adminSubNav = array(
        array('key' => 'admin_overview', 'label' => 'Ringkasan', 'href' => appUrl('admin/index.php')),
        array('key' => 'admin_media', 'label' => 'Kelola Media', 'href' => appUrl('admin/media.php')),
        array('key' => 'admin_users', 'label' => 'Kelola Pengguna', 'href' => appUrl('admin/users.php')),
        array('key' => 'admin_genres', 'label' => 'Genre', 'href' => appUrl('admin/genres.php')),
        array('key' => 'admin_curated', 'label' => 'Daftar Kurasi', 'href' => appUrl('admin/curated.php')),
        array('key' => 'admin_moderation', 'label' => 'Moderasi', 'href' => appUrl('admin/moderation.php')),
    );

    $fullTitle = $pageTitle !== '' ? $pageTitle . ' | OmniShelf' : 'OmniShelf';
    ?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mali:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('omnishelf_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (err) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/app.css')) ?>">
</head>
<body class="<?= $isAdminSection ? 'is-admin-area' : '' ?>">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="container header-inner">
            <div class="header-left">
                <a class="brand-wordmark" href="<?= e(appUrl('index.php')) ?>">
                    OmniShelf
                    <?php if ($isAdminSection): ?>
                        <span class="brand-scope">Admin</span>
                    <?php endif; ?>
                </a>

                <?php if ($user !== null): ?>
                    <nav class="primary-nav" aria-label="Navigasi utama">
                        <?php foreach ($mainNav as $item):
                            $isActive = ($item['key'] === $activeKey) || ($item['key'] === 'admin' && $isAdminSection);
                        ?>
                            <a class="nav-link <?= $isActive ? 'is-active' : '' ?>"
                               href="<?= e($item['href']) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>

            <div class="header-actions">
                <button type="button" class="btn-icon theme-toggle" id="themeToggleBtn" aria-label="Ganti tema terang atau gelap" aria-pressed="false">
                    <span class="theme-icon-sun" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3M4.93 19.07l2.12-2.12M16.95 7.05l2.12-2.12"/></svg>
                    </span>
                    <span class="theme-icon-moon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </span>
                    <span class="theme-label">Tema</span>
                </button>

                <?php if ($user !== null): ?>
                    <a class="user-pill" href="<?= e(appUrl('profile.php')) ?>" title="Profil <?= e($user['name']) ?>">
                        <img src="<?= e($user['resolved_avatar_url']) ?>" alt="Avatar <?= e($user['name']) ?>" class="avatar-xs" loading="lazy">
                        <span class="user-pill-name"><?= e($user['username']) ?></span>
                    </a>
                    <a class="btn btn-ghost btn-sm hide-mobile" href="<?= e(appUrl('settings.php')) ?>">Pengaturan</a>
                    <a class="btn btn-outline btn-sm hide-mobile" href="<?= e(appUrl('logout.php')) ?>">Keluar</a>

                    <button type="button" class="btn-menu-mobile" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileDrawer">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                        <span>Menu</span>
                    </button>
                <?php else: ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e(appUrl('login.php')) ?>">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="<?= e(appUrl('register.php')) ?>">Daftar Akun</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($user !== null && $isAdminSection): ?>
            <div class="admin-subnav-bar">
                <div class="container admin-subnav-inner">
                    <nav class="admin-subnav" aria-label="Menu panel admin">
                        <?php foreach ($adminSubNav as $sub):
                            $subActive = ($sub['key'] === $activeKey);
                        ?>
                            <a class="subnav-link <?= $subActive ? 'is-active' : '' ?>"
                               href="<?= e($sub['href']) ?>"
                               <?= $subActive ? 'aria-current="page"' : '' ?>>
                                <?= e($sub['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($user !== null): ?>
        <div class="mobile-drawer" id="mobileDrawer" hidden>
            <div class="mobile-drawer-backdrop" data-close-drawer></div>
            <div class="mobile-drawer-panel" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                <div class="mobile-drawer-head">
                    <span class="brand-wordmark">OmniShelf</span>
                    <button type="button" class="btn btn-ghost btn-sm" data-close-drawer aria-label="Tutup menu">Tutup</button>
                </div>
                <div class="mobile-drawer-user">
                    <img src="<?= e($user['resolved_avatar_url']) ?>" alt="Avatar <?= e($user['name']) ?>" class="avatar-sm">
                    <div>
                        <div class="fw-600"><?= e($user['name']) ?></div>
                        <div class="text-muted text-sm">@<?= e($user['username']) ?></div>
                    </div>
                </div>
                <nav class="mobile-drawer-links" aria-label="Navigasi seluler">
                    <?php foreach ($mainNav as $item):
                        $isActive = ($item['key'] === $activeKey) || ($item['key'] === 'admin' && $isAdminSection);
                    ?>
                        <a class="drawer-link <?= $isActive ? 'is-active' : '' ?>" href="<?= e($item['href']) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                    <hr class="drawer-divider">
                    <div class="drawer-group-title">Pintasan Admin</div>
                    <?php foreach ($adminSubNav as $sub): ?>
                        <a class="drawer-link <?= $sub['key'] === $activeKey ? 'is-active' : '' ?>" href="<?= e($sub['href']) ?>">
                            <?= e($sub['label']) ?>
                        </a>
                    <?php endforeach; ?>
                    <hr class="drawer-divider">
                    <a class="drawer-link <?= $activeKey === 'profile' ? 'is-active' : '' ?>" href="<?= e(appUrl('profile.php')) ?>">Profil &amp; Ringkasan</a>
                    <a class="drawer-link <?= $activeKey === 'settings' ? 'is-active' : '' ?>" href="<?= e(appUrl('settings.php')) ?>">Pengaturan Akun</a>
                    <a class="drawer-link drawer-link-danger" href="<?= e(appUrl('logout.php')) ?>">Keluar</a>
                </nav>
            </div>
        </div>
    <?php endif; ?>

    <main id="main-content" class="page-main">
        <div class="container">
            <?php if ($dbError !== null): ?>
                <div class="alert alert-error" role="alert">
                    <strong>Koneksi database gagal.</strong>
                    <span>Periksa layanan MySQL dan kredensial pada <code>web/koneksi.php</code> (<?= e($dbError) ?>).</span>
                </div>
            <?php endif; ?>

            <?php foreach ($flashes as $f):
                $alertClass = 'alert-info';
                if ($f['type'] === 'success') $alertClass = 'alert-success';
                elseif ($f['type'] === 'error') $alertClass = 'alert-error';
            ?>
                <div class="alert <?= $alertClass ?>" role="status">
                    <span><?= e($f['message']) ?></span>
                    <button type="button" class="alert-close" data-dismiss-alert aria-label="Tutup pesan">&times;</button>
                </div>
            <?php endforeach; ?>
    <?php
}

function renderFooter(): void
{
    $user = currentUser();
    ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <span class="brand-wordmark brand-wordmark-sm">OmniShelf</span>
                <p class="text-muted text-sm">Katalog film, buku, musik, game, rak pribadi, dan konsol pengelolaan basis data.</p>
            </div>
            <?php if ($user !== null): ?>
                <nav class="footer-links" aria-label="Tautan bawah">
                    <a href="<?= e(appUrl('index.php')) ?>">Beranda</a>
                    <a href="<?= e(appUrl('browse.php')) ?>">Katalog</a>
                    <a href="<?= e(appUrl('shelf.php')) ?>">Rak &amp; Koleksi</a>
                    <a href="<?= e(appUrl('community.php')) ?>">Komunitas</a>
                    <a href="<?= e(appUrl('admin/index.php')) ?>">Panel Admin</a>
                </nav>
            <?php endif; ?>
        </div>
    </footer>

    <script src="<?= e(appUrl('assets/js/app.js')) ?>" defer></script>
</body>
</html>
    <?php
}
