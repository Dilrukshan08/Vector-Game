<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Vector Heart Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600&display=swap" rel="stylesheet">
   
</head>
<body>

<canvas id="bgCanvas"></canvas>

<div class="page">

    <header class="site-header">
        <div class="logo-group">
            <span class="logo-sub">Combat Arena</span>
            <span class="logo-main">Vector Heart</span>
        </div>
        <div class="header-right">
            <div class="welcome-tag">
                Operative
                <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            </div>
            <a href="../php/logout.php" class="btn-logout">⏻ Logout</a>
        </div>
    </header>

    <div class="hero">
        <span class="hero-eyebrow">Mission Control</span>
        <h1 class="hero-title">
            <span class="line1">Battle</span><br>
            <span class="line2">Dashboard</span>
        </h1>
        <p class="hero-sub">Choose your operation</p>
        <div class="divider"><span class="divider-icon">⚡</span></div>
    </div>

    <nav class="menu-grid">

        <div class="menu-card card-play" onclick="location.href='game.php'">
            <span class="card-icon">⚔️</span>
            <div class="card-play-text">
                <span class="card-label">Play Game</span>
                <span class="card-desc">Deploy into the arena. Defeat enemy bots, survive waves, and climb the ranks.</span>
                <span class="play-badge">→ Launch Mission</span>
            </div>
        </div>

        <div class="menu-card card-board" onclick="location.href='leaderboard.php'">
            <span class="card-icon">🏆</span>
            <span class="card-label">Leaderboard</span>
            <span class="card-desc">Global rankings of the highest-scoring operatives.</span>
        </div>

        <div class="menu-card card-settings" onclick="location.href='settings.php'">
            <span class="card-icon">⚙️</span>
            <span class="card-label">Settings</span>
            <span class="card-desc">Customise your profile, controls, and display.</span>
        </div>

        <div class="menu-card card-guide" onclick="location.href='guide.php'">
            <span class="card-icon">📖</span>
            <span class="card-label">Game Guide</span>
            <span class="card-desc">Learn controls, mechanics, and advanced tactics.</span>
        </div>

    </nav>

    <div class="status-bar">
        <div class="status-item">
            <span class="status-dot"></span>
            Servers Online
        </div>
        <div class="status-item">Season 1 Active</div>
        <div class="status-item">v2.0.0</div>
    </div>

</div>

<script>
(function () {
    const canvas = document.getElementById('bgCanvas');
    const ctx    = canvas.getContext('2d');
    let W, H, stars, frameId;

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }

    function makeStars(n) {
        return Array.from({ length: n }, () => ({
            x:     Math.random() * W,
            y:     Math.random() * H,
            r:     Math.random() * 1.4 + 0.2,
            speed: Math.random() * 0.25 + 0.04,
            alpha: Math.random() * 0.55 + 0.2,
            phase: Math.random() * Math.PI * 2,
        }));
    }

    let tick = 0;
    function draw() {
        tick++;
        ctx.clearRect(0, 0, W, H);

        const g = ctx.createRadialGradient(W * 0.5, H * 0.45, 0, W * 0.5, H * 0.45, W * 0.55);
        g.addColorStop(0,   'rgba(20,0,80,0.25)');
        g.addColorStop(0.5, 'rgba(0,30,80,0.12)');
        g.addColorStop(1,   'transparent');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);

        stars.forEach(s => {
            s.x -= s.speed;
            if (s.x < 0) { s.x = W; s.y = Math.random() * H; }

            const twinkle = 0.5 + 0.5 * Math.sin(tick * 0.04 + s.phase);
            ctx.globalAlpha = s.alpha * twinkle;
            ctx.fillStyle   = '#ffffff';
            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
            ctx.fill();
        });

        ctx.globalAlpha = 1;
        frameId = requestAnimationFrame(draw);
    }

    resize();
    stars = makeStars(180);
    draw();
    window.addEventListener('resize', () => { resize(); stars = makeStars(180); });
})();
</script>
</body>
</html>