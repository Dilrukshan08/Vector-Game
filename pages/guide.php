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
    <title>Game Guide — Vector Heart Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="../css/guide.css">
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
        <a href="dashboard.php" class="btn-back">← Dashboard</a>
    </header>

    <div class="page-heading">
        <span class="page-eyebrow">Briefing Room</span>
        <h1 class="page-title">Game <span>Guide</span></h1>
    </div>

    <div class="guide-body">

        <div class="guide-card card-full accent-cyan">
            <div class="card-header">
                <span class="card-icon">🌐</span>
                <span class="card-title">Mission Briefing</span>
            </div>
            <div class="card-body">
                <p>You are a <strong>vector warrior</strong> trapped inside a digital battlefield. Your mission is to defeat the enemy bot and survive as long as possible. Use your combat skills and strategic thinking to achieve the highest score and claim your place on the global leaderboard.</p>
            </div>
        </div>

        <div class="guide-card accent-green">
            <div class="card-header">
                <span class="card-icon">🎮</span>
                <span class="card-title">Controls</span>
            </div>
            <div class="card-body">
                <div class="kv-row">
                    <span class="kv-key">↑ ↓ ← →</span>
                    <span class="kv-val">Move character</span>
                </div>
                <div class="kv-row">
                    <span class="kv-key">Space</span>
                    <span class="kv-val">Fire projectile</span>
                </div>
                <div class="kv-row">
                    <span class="kv-key">S</span>
                    <span class="kv-val">Special 3-way attack</span>
                </div>
                <div class="kv-row">
                    <span class="kv-key">W / ↑</span>
                    <span class="kv-val">Jump</span>
                </div>
            </div>
        </div>

        <div class="guide-card accent-red">
            <div class="card-header">
                <span class="card-icon">❤️</span>
                <span class="card-title">Life System</span>
            </div>
            <div class="card-body">
                <div class="life-row">
                    <div class="life-dot">❤️</div>
                    <div class="life-dot">❤️</div>
                    <div class="life-dot">❤️</div>
                    <span style="font-size:12px;color:rgba(255,255,255,0.3);letter-spacing:1px;margin-left:4px;">START</span>
                </div>
                <div class="bullet-list">
                    <div class="bullet-item"><span class="bullet-dot"></span>Each time health hits zero you lose one life</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Health resets to 100% and you respawn on life loss</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Losing all 3 lives triggers the Heart Puzzle</div>
                </div>
            </div>
        </div>

        <div class="guide-card card-full accent-purple">
            <div class="card-header">
                <span class="card-icon">💜</span>
                <span class="card-title">Heart Puzzle System</span>
            </div>
            <div class="card-body">
                <p>When all 3 lives are lost, the <strong>Heart Game API</strong> is triggered — giving you one final chance to continue. A mathematical puzzle image will appear. Solve it correctly to earn <strong>1 extra life</strong>. This lifeline can only be used <strong>once per game session</strong>. Fail the puzzle and the game ends permanently.</p>
            </div>
        </div>

        <div class="guide-card accent-gold">
            <div class="card-header">
                <span class="card-icon">⚡</span>
                <span class="card-title">Scoring System</span>
            </div>
            <div class="card-body">
                <div class="score-row">
                    <span class="score-action">Hit enemy</span>
                    <span class="score-pts">+10 PTS</span>
                </div>
                <div class="score-row">
                    <span class="score-action">Defeat enemy</span>
                    <span class="score-pts">+50 PTS</span>
                </div>
                <div class="score-row">
                    <span class="score-action">Enemy respawns at full health</span>
                    <span class="score-pts" style="color:rgba(255,255,255,0.3);font-size:11px;">LOOP</span>
                </div>
                <p style="margin-top:6px;">Your final score is automatically saved to the leaderboard at game over.</p>
            </div>
        </div>

        <div class="guide-card accent-blue">
            <div class="card-header">
                <span class="card-icon">🏆</span>
                <span class="card-title">Leaderboard</span>
            </div>
            <div class="card-body">
                <div class="bullet-list">
                    <div class="bullet-item"><span class="bullet-dot"></span>Displays the <strong>top 10</strong> highest-scoring operatives globally</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Top 3 earn a Gold, Silver, and Bronze podium spot</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Your own row is highlighted when you appear in the rankings</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Keep fighting to climb the board every session</div>
                </div>
            </div>
        </div>

        <div class="guide-card accent-cyan">
            <div class="card-header">
                <span class="card-icon">🔩</span>
                <span class="card-title">Low Coupling & Cohesion</span>
                <span class="concept-num">01 / 04</span>
            </div>
            <div class="card-body">
                <p>Each module has a <strong>single responsibility</strong> with minimal dependencies between them.</p>
                <div class="module-list" style="margin-top:6px;">
                    <span class="module-tag">auth.js</span>
                    <span class="module-tag">api.js</span>
                    <span class="module-tag">game.js</span>
                    <span class="module-tag">config.php</span>
                </div>
            </div>
        </div>

        <div class="guide-card accent-green">
            <div class="card-header">
                <span class="card-icon">⚙️</span>
                <span class="card-title">Event-Driven Programming</span>
                <span class="concept-num">02 / 04</span>
            </div>
            <div class="card-body">
                <div class="bullet-list">
                    <div class="bullet-item"><span class="bullet-dot"></span>Keyboard input triggers movement and attacks</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Collision detection fires damage events</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Zero health triggers life-loss event</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Zero lives triggers Heart API puzzle event</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>Form submissions trigger authentication flow</div>
                </div>
            </div>
        </div>

        <div class="guide-card accent-purple">
            <div class="card-header">
                <span class="card-icon">🔗</span>
                <span class="card-title">Interoperability</span>
                <span class="concept-num">03 / 04</span>
            </div>
            <div class="card-body">
                <div class="bullet-list">
                    <div class="bullet-item"><span class="bullet-dot"></span>JavaScript talks to PHP backend via <strong>fetch API</strong></div>
                    <div class="bullet-item"><span class="bullet-dot"></span>PHP proxy fetches from external <strong>Heart Game API</strong></div>
                    <div class="bullet-item"><span class="bullet-dot"></span>All data exchange uses <strong>JSON</strong> format</div>
                    <div class="bullet-item"><span class="bullet-dot"></span>MySQL stores and retrieves persistent user data</div>
                </div>
            </div>
        </div>

        <div class="guide-card accent-gold">
            <div class="card-header">
                <span class="card-icon">🪪</span>
                <span class="card-title">Virtual Identity</span>
                <span class="concept-num">04 / 04</span>
            </div>
            <div class="card-body">
                <div class="bullet-list">
                    <div class="bullet-item"><span class="bullet-dot"></span><strong>Registration</strong> — username, email, and password</div>
                    <div class="bullet-item"><span class="bullet-dot"></span><strong>Authentication</strong> — session and cookie management</div>
                    <div class="bullet-item"><span class="bullet-dot"></span><strong>Persistence</strong> — scores saved to database per user</div>
                    <div class="bullet-item"><span class="bullet-dot"></span><strong>Leaderboard</strong> — public display of achievements</div>
                </div>
            </div>
        </div>

    </div>

    <div class="status-bar">
        <div class="status-item"><span class="status-dot"></span> Servers Online</div>
        <div class="status-item">Season 1 Active</div>
        <div class="status-item">v2.0.0</div>
    </div>

</div>

<script>
(function () {
    const canvas = document.getElementById('bgCanvas');
    const ctx    = canvas.getContext('2d');
    let W, H, stars;

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }

    function makeStars(n) {
        return Array.from({ length: n }, () => ({
            x: Math.random() * W, y: Math.random() * H,
            r: Math.random() * 1.4 + 0.2,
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
        g.addColorStop(0,   'rgba(0,40,20,0.2)');
        g.addColorStop(0.5, 'rgba(0,20,40,0.12)');
        g.addColorStop(1,   'transparent');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);

        stars.forEach(s => {
            s.x -= s.speed;
            if (s.x < 0) { s.x = W; s.y = Math.random() * H; }
            const twinkle = 0.5 + 0.5 * Math.sin(tick * 0.04 + s.phase);
            ctx.globalAlpha = s.alpha * twinkle;
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
            ctx.fill();
        });
        ctx.globalAlpha = 1;
        requestAnimationFrame(draw);
    }

    resize();
    stars = makeStars(160);
    draw();
    window.addEventListener('resize', () => { resize(); stars = makeStars(160); });
})();
</script>
</body>
</html>