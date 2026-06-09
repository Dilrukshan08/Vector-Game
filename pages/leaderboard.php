<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../php/config.php';

$db   = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("
    SELECT u.username, s.score, s.date
    FROM scores s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.score DESC
    LIMIT 10
");
$leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);

$medals = ['🥇', '🥈', '🥉'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard — Vector Heart Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="../css/leaderboard.css">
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
        <div class="heading-left">
            <span class="page-eyebrow">Global Rankings</span>
            <h1 class="page-title">Leader<span>board</span></h1>
        </div>
        <div class="total-badge">
            Top <?php echo count($leaderboard); ?> Operatives
        </div>
    </div>

    <?php if (empty($leaderboard)): ?>

        <div class="empty-state">
            <span class="empty-icon">🏆</span>
            <span class="empty-title">No Records Yet</span>
            <span class="empty-sub">Be the first operative to claim the top spot.</span>
        </div>

    <?php else: ?>

        <?php if (count($leaderboard) >= 3): ?>
        <div class="podium">
            <div class="podium-card rank-2">
                <span class="podium-medal">🥈</span>
                <span class="podium-name"><?php echo htmlspecialchars($leaderboard[1]['username']); ?></span>
                <span class="podium-score"><?php echo number_format($leaderboard[1]['score']); ?></span>
                <span class="podium-date"><?php echo date('M d, Y', strtotime($leaderboard[1]['date'])); ?></span>
            </div>
            <div class="podium-card rank-1">
                <span class="crown">👑</span>
                <span class="podium-medal">🥇</span>
                <span class="podium-name"><?php echo htmlspecialchars($leaderboard[0]['username']); ?></span>
                <span class="podium-score"><?php echo number_format($leaderboard[0]['score']); ?></span>
                <span class="podium-date"><?php echo date('M d, Y', strtotime($leaderboard[0]['date'])); ?></span>
            </div>
            <div class="podium-card rank-3">
                <span class="podium-medal">🥉</span>
                <span class="podium-name"><?php echo htmlspecialchars($leaderboard[2]['username']); ?></span>
                <span class="podium-score"><?php echo number_format($leaderboard[2]['score']); ?></span>
                <span class="podium-date"><?php echo date('M d, Y', strtotime($leaderboard[2]['date'])); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php
        $startFrom = count($leaderboard) >= 3 ? 3 : 0;
        $remaining = array_slice($leaderboard, $startFrom);
        ?>
        <?php if (!empty($remaining)): ?>
        <div class="rank-table-wrap">
            <div class="table-header-bar">
                <span>Rank</span>
                <span>Operative</span>
                <span>Score</span>
                <span>Date</span>
            </div>
            <?php foreach ($remaining as $i => $entry):
                $rank    = $startFrom + $i + 1;
                $isYou   = ($entry['username'] === $_SESSION['username']);
                $initial = strtoupper(mb_substr($entry['username'], 0, 1));
            ?>
            <div class="rank-row <?php echo $isYou ? 'is-you' : ''; ?>">
                <span class="rank-num">#<?php echo $rank; ?></span>
                <div class="rank-player">
                    <div class="player-avatar"><?php echo htmlspecialchars($initial); ?></div>
                    <span class="player-name"><?php echo htmlspecialchars($entry['username']); ?></span>
                    <?php if ($isYou): ?>
                        <span class="you-tag">YOU</span>
                    <?php endif; ?>
                </div>
                <span class="rank-score"><?php echo number_format($entry['score']); ?></span>
                <span class="rank-date"><?php echo date('M d, Y', strtotime($entry['date'])); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>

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
        g.addColorStop(0,   'rgba(30,20,0,0.25)');
        g.addColorStop(0.5, 'rgba(10,10,40,0.15)');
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