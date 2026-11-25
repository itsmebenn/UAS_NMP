</main>

<footer class="footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <div class="brand">
                <span class="brand-logo">OS</span>
                <span class="brand-text">Omni<strong>Shelf</strong></span>
            </div>
            <p class="muted">Satu rak digital untuk mencatat, mengulas, dan menjelajahi Film, Buku, Musik, dan Game favoritmu bersama komunitas.</p>
        </div>
        <div class="footer-links">
            <div>
                <h4>Jelajahi</h4>
                <a href="explore.php?type=movie">🎬 Film</a>
                <a href="explore.php?type=book">📚 Buku</a>
                <a href="explore.php?type=music">🎵 Musik</a>
                <a href="explore.php?type=game">🎮 Game</a>
            </div>
            <div>
                <h4>Fitur</h4>
                <a href="shelf.php">Rak Pribadi</a>
                <a href="community.php">Komunitas & Feed</a>
                <a href="manage_media.php">Kelola Katalog Media</a>
                <a href="setup.php">Status Database</a>
            </div>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> OmniShelf — Dibangun dengan PHP & MySQL (omnishelf_db)</span>
    </div>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>
