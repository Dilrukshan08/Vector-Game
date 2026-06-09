<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../php/config.php';

$message = '';
$msgType = 'success';

// Default settings
$currentColor      = $_SESSION['vector_color']     ?? '#00f5ff';
$currentDifficulty = $_SESSION['difficulty_level'] ?? 'normal';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db   = new Database();
    $conn = $db->getConnection();

    if (isset($_POST['update_username'])) {
        $newUsername = trim($_POST['username']);
        if (!empty($newUsername)) {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->execute([$newUsername, $_SESSION['user_id']]);
            $_SESSION['username'] = $newUsername;
            $message = 'Callsign updated successfully.';
        } else {
            $message = 'Username cannot be empty.';
            $msgType = 'error';
        }
    }

    if (isset($_POST['update_password'])) {
        $newPassword = $_POST['new_password'];
        if (strlen($newPassword) >= 6) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
            $message = 'Access key updated successfully.';
        } else {
            $message = 'Password must be at least 6 characters.';
            $msgType = 'error';
        }
    }

    if (isset($_POST['update_appearance'])) {
        $allowedColors = ['#00f5ff','#ff2d55','#ffd700','#a78bfa','#4ade80','#ff6b35','#f472b6','#ffffff'];
        $color = in_array($_POST['vector_color'], $allowedColors) ? $_POST['vector_color'] : '#00f5ff';
        $stmt = $conn->prepare("UPDATE users SET vector_color = ? WHERE id = ?");
        $stmt->execute([$color, $_SESSION['user_id']]);
        $_SESSION['vector_color'] = $color;
        $currentColor = $color;
        $message = 'Vector colour updated successfully.';
    }

    if (isset($_POST['update_difficulty'])) {
        $allowed    = ['easy','normal','hard','nightmare'];
        $difficulty = in_array($_POST['difficulty_level'], $allowed) ? $_POST['difficulty_level'] : 'normal';
        $stmt = $conn->prepare("UPDATE users SET difficulty_level = ? WHERE id = ?");
        $stmt->execute([$difficulty, $_SESSION['user_id']]);
        $_SESSION['difficulty_level'] = $difficulty;
        $currentDifficulty = $difficulty;
        $message = 'Combat mode updated successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Vector Heart Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="../css/settings.css">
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
        <span class="page-eyebrow">Operative Config</span>
        <h1 class="page-title">Operator <span>Settings</span></h1>
    </div>

    <?php if ($message): ?>
        <div class="flash <?php echo $msgType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="settings-grid">

        <div class="settings-panel panel-username">
            <div class="panel-bar"></div>
            <div class="panel-header">
                <span class="panel-icon">🪪</span>
                <span class="panel-title">Update Callsign</span>
                <span class="panel-subtitle">Identity</span>
            </div>
            <form method="POST" autocomplete="off">
                <div class="field-group">
                    <label class="field-label" for="username">New Username</label>
                    <input class="field-input" type="text" id="username" name="username"
                        value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required autocomplete="off">
                    <span class="field-hint">Visible on the leaderboard.</span>
                </div>
                <button class="btn-submit" type="submit" name="update_username">✦ Confirm Callsign</button>
            </form>
        </div>

        <div class="settings-panel panel-password">
            <div class="panel-bar"></div>
            <div class="panel-header">
                <span class="panel-icon">🔐</span>
                <span class="panel-title">Change Access Key</span>
                <span class="panel-subtitle">Security</span>
            </div>
            <form method="POST" autocomplete="off">
                <div class="field-group">
                    <label class="field-label" for="new_password">New Password</label>
                    <input class="field-input" type="password" id="new_password" name="new_password"
                        placeholder="Min. 6 characters" minlength="6" required autocomplete="new-password">
                    <span class="field-hint">Minimum 6 characters.</span>
                </div>
                <button class="btn-submit" type="submit" name="update_password">✦ Confirm Access Key</button>
            </form>
        </div>

        <div class="settings-panel panel-colour panel-full">
            <div class="panel-bar"></div>
            <div class="panel-header">
                <span class="panel-icon">🎨</span>
                <span class="panel-title">Vector Colour</span>
                <span class="panel-subtitle">Appearance</span>
            </div>
            <form method="POST" id="colourForm">

                <div class="colour-preview">
                    <span class="preview-label">Live<br>Preview</span>
                    <canvas id="previewCanvas" width="90" height="90"></canvas>
                    <div class="preview-right">
                        <span class="preview-colour-name" id="previewName">Cyber</span>
                        <span class="preview-colour-hex"  id="previewHex"><?php echo $currentColor; ?></span>
                    </div>
                </div>

                <div class="colour-grid">
                    <?php
                    $swatches = [
                        '#00f5ff' => 'Cyber',
                        '#ff2d55' => 'Crimson',
                        '#ffd700' => 'Gold',
                        '#a78bfa' => 'Violet',
                        '#4ade80' => 'Matrix',
                        '#ff6b35' => 'Blaze',
                        '#f472b6' => 'Neon',
                        '#ffffff' => 'Ghost',
                    ];
                    foreach ($swatches as $hex => $name):
                        $checked = ($currentColor === $hex) ? 'checked' : '';
                    ?>
                    <label class="colour-swatch">
                        <input type="radio" name="vector_color" value="<?php echo $hex; ?>"
                            data-name="<?php echo $name; ?>" <?php echo $checked; ?>
                            onchange="updatePreview('<?php echo $hex; ?>', '<?php echo $name; ?>')">
                        <div class="swatch-body">
                            <div class="swatch-dot" style="background:<?php echo $hex; ?>;box-shadow:0 0 10px <?php echo $hex; ?>55;"></div>
                            <span class="swatch-name"><?php echo $name; ?></span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <button class="btn-submit" type="submit" name="update_appearance">✦ Apply Colour</button>
            </form>
        </div>

        <div class="settings-panel panel-difficulty panel-full">
            <div class="panel-bar"></div>
            <div class="panel-header">
                <span class="panel-icon">⚔️</span>
                <span class="panel-title">Combat Mode</span>
                <?php
                $diffLabels = ['easy'=>'Rookie','normal'=>'Operative','hard'=>'Veteran','nightmare'=>'Nightmare'];
                $activeLabel = $diffLabels[$currentDifficulty] ?? 'Operative';
                ?>
                <span class="diff-active-badge"><?php echo $activeLabel; ?> Active</span>
            </div>
            <form method="POST">
                <div class="difficulty-grid">
                    <?php
                    $difficulties = [
                        'easy'      => ['icon'=>'🟢','label'=>'Rookie',    'desc'=>'Enemy is slower. Perfect for learning the basics.',         'class'=>'diff-easy'],
                        'normal'    => ['icon'=>'🔵','label'=>'Operative', 'desc'=>'Balanced challenge. The standard arena experience.',        'class'=>'diff-normal'],
                        'hard'      => ['icon'=>'🟡','label'=>'Veteran',   'desc'=>'Enemy hits harder and attacks more frequently.',            'class'=>'diff-hard'],
                        'nightmare' => ['icon'=>'🔴','label'=>'Nightmare', 'desc'=>'Maximum aggression. Only for elite operatives.',           'class'=>'diff-nightmare'],
                    ];
                    foreach ($difficulties as $val => $d):
                        $checked = ($currentDifficulty === $val) ? 'checked' : '';
                    ?>
                    <label class="diff-option <?php echo $d['class']; ?>">
                        <input type="radio" name="difficulty_level" value="<?php echo $val; ?>" <?php echo $checked; ?>>
                        <div class="diff-body">
                            <span class="diff-icon"><?php echo $d['icon']; ?></span>
                            <div class="diff-name"><?php echo $d['label']; ?></div>
                            <div class="diff-desc"><?php echo $d['desc']; ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn-submit" type="submit" name="update_difficulty">✦ Apply Combat Mode</button>
            </form>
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
    function resize() { W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
    function makeStars(n) {
        return Array.from({ length: n }, () => ({
            x: Math.random()*W, y: Math.random()*H,
            r: Math.random()*1.4+0.2, speed: Math.random()*0.25+0.04,
            alpha: Math.random()*0.55+0.2, phase: Math.random()*Math.PI*2,
        }));
    }
    let tick = 0;
    function draw() {
        tick++;
        ctx.clearRect(0,0,W,H);
        const g = ctx.createRadialGradient(W*.5,H*.45,0, W*.5,H*.45,W*.55);
        g.addColorStop(0,'rgba(40,0,100,0.2)'); g.addColorStop(0.5,'rgba(0,20,60,0.1)'); g.addColorStop(1,'transparent');
        ctx.fillStyle=g; ctx.fillRect(0,0,W,H);
        stars.forEach(s => {
            s.x -= s.speed;
            if (s.x < 0) { s.x = W; s.y = Math.random()*H; }
            ctx.globalAlpha = s.alpha * (0.5+0.5*Math.sin(tick*0.04+s.phase));
            ctx.fillStyle='#fff';
            ctx.beginPath(); ctx.arc(s.x,s.y,s.r,0,Math.PI*2); ctx.fill();
        });
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    resize(); stars=makeStars(160); draw();
    window.addEventListener('resize',()=>{resize();stars=makeStars(160);});
})();

function updatePreview(color, name) {
    document.getElementById('previewName').textContent = name || '';
    document.getElementById('previewName').style.color = color;
    document.getElementById('previewHex').textContent  = color;

    const canvas = document.getElementById('previewCanvas');
    const ctx    = canvas.getContext('2d');
    const W = 90, H = 90;
    ctx.clearRect(0,0,W,H);

    ctx.fillStyle = '#0a0a1a';
    ctx.fillRect(0,0,W,H);

    const fg = ctx.createLinearGradient(0,76,0,90);
    fg.addColorStop(0,'rgba(0,40,80,0.9)'); fg.addColorStop(1,'rgba(0,5,20,1)');
    ctx.fillStyle=fg; ctx.fillRect(0,76,W,14);
    ctx.fillStyle=color; ctx.globalAlpha=0.4;
    ctx.fillRect(0,75,W,2);
    ctx.globalAlpha=1;

    const cx = W/2;

    ctx.globalAlpha=0.35;
    ctx.fillStyle='rgba(0,0,0,0.8)';
    ctx.beginPath(); ctx.ellipse(cx,77,14,4,0,0,Math.PI*2); ctx.fill();
    ctx.globalAlpha=1;

    ctx.fillStyle='#1a3a6e';
    ctx.beginPath(); ctx.roundRect(cx-12,54,9,18,2); ctx.fill();
    ctx.beginPath(); ctx.roundRect(cx+3, 54,9,18,2); ctx.fill();

    ctx.fillStyle='#0d2040';
    ctx.beginPath(); ctx.roundRect(cx-13,66,12,10,2); ctx.fill();
    ctx.beginPath(); ctx.roundRect(cx+2, 66,12,10,2); ctx.fill();

    const tg = ctx.createLinearGradient(cx,28,cx,56);
    tg.addColorStop(0,'#3a8ac4'); tg.addColorStop(1,'#1a5a8a');
    ctx.fillStyle=tg;
    ctx.beginPath(); ctx.roundRect(cx-15,28,30,28,4); ctx.fill();

    ctx.fillStyle=color; ctx.globalAlpha=0.6;
    ctx.shadowColor=color; ctx.shadowBlur=8;
    ctx.beginPath(); ctx.roundRect(cx-3,31,6,22,3); ctx.fill();
    ctx.shadowBlur=0; ctx.globalAlpha=1;

    ctx.fillStyle='#2070a0';
    ctx.beginPath(); ctx.roundRect(cx-21,30,8,20,3); ctx.fill();
    ctx.beginPath(); ctx.roundRect(cx+13,30,8,20,3); ctx.fill();

    ctx.fillStyle='#111';
    ctx.beginPath(); ctx.roundRect(cx-28,40,18,6,2); ctx.fill();
    ctx.fillStyle=color; ctx.globalAlpha=0.7;
    ctx.shadowColor=color; ctx.shadowBlur=6;
    ctx.beginPath(); ctx.roundRect(cx-34,41,8,4,1); ctx.fill();
    ctx.shadowBlur=0; ctx.globalAlpha=1;

    ctx.fillStyle='#f0c890';
    ctx.beginPath(); ctx.roundRect(cx-4,22,8,9,2); ctx.fill();

    ctx.fillStyle='#f0c890';
    ctx.beginPath(); ctx.arc(cx,16,11,0,Math.PI*2); ctx.fill();
    ctx.fillStyle='#0d2040';
    ctx.beginPath(); ctx.arc(cx,15,11,Math.PI,0); ctx.fill();
    ctx.fillStyle=color; ctx.globalAlpha=0.88;
    ctx.shadowColor=color; ctx.shadowBlur=10;
    ctx.beginPath(); ctx.roundRect(cx-7,12,14,5,3); ctx.fill();
    ctx.fillStyle='rgba(255,255,255,0.35)'; ctx.shadowBlur=0;
    ctx.beginPath(); ctx.roundRect(cx-4,13,6,2,1); ctx.fill();
    ctx.globalAlpha=1;
    ctx.fillStyle=color;
    ctx.shadowColor=color; ctx.shadowBlur=7;
    ctx.beginPath(); ctx.arc(cx+3,15,2,0,Math.PI*2); ctx.fill();
    ctx.shadowBlur=0;
}

updatePreview(
    '<?php echo htmlspecialchars($currentColor); ?>',
    '<?php
        $swNames = ['#00f5ff'=>'Cyber','#ff2d55'=>'Crimson','#ffd700'=>'Gold','#a78bfa'=>'Violet','#4ade80'=>'Matrix','#ff6b35'=>'Blaze','#f472b6'=>'Neon','#ffffff'=>'Ghost'];
        echo $swNames[$currentColor] ?? 'Cyber';
    ?>'
);
</script>
</body>
</html>