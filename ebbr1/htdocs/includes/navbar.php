<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">EBBR</div>
        
        <button class="hamburger" onclick="toggleMenu()" aria-label="Abrir Menu">
            ☰
        </button>
        
        <ul class="nav-links" id="navLinks">
            <li><a href="<?= $path ?>index.php" class="nav-btn">🏠 Início</a></li>
            <li><a href="<?= $path ?>sobre.php" class="nav-btn">📖 Sobre</a></li>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="<?= $path ?>admin/dashboard.php" class="nav-btn" style="color: #ff4d4d;">⚙️ Painel</a></li>
                <li><a href="<?= $path ?>logout.php" class="nav-btn">🚪 Sair</a></li>
            <?php else: ?>
                <li><a href="<?= $path ?>login.php" class="nav-btn">🔒 Admin</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<script>
    function toggleMenu() {
        const menu = document.getElementById("navLinks");
        menu.classList.toggle("active");
    }
</script>