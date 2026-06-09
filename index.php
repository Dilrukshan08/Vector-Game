<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vector Heart Battle — Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="css/index.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600&display=swap" rel="stylesheet">
    
</head>
<body>

<canvas id="bgCanvas"></canvas>

<div class="page">

    <div class="page-left">
        <span class="brand-eyebrow">Combat Arena · Season 1</span>
        <h1 class="brand-title">
            <span class="line1">Vector</span>
            <span class="line2">Heart Battle</span>
        </h1>
        <p class="brand-tagline">Enter the digital arena</p>

        <div class="feature-list">
            <div class="feature-item"><span class="feature-dot"></span> Real-time vector combat engine</div>
            <div class="feature-item"><span class="feature-dot gold"></span> Global leaderboard rankings</div>
            <div class="feature-item"><span class="feature-dot purple"></span> Heart Puzzle lifeline system</div>
            <div class="feature-item"><span class="feature-dot red"></span> Four difficulty combat modes</div>
        </div>

        <canvas id="arenaCanvas" width="340" height="130"></canvas>
    </div>

    <div class="page-right">

        <span class="version-badge">v2.0.0</span>

        <div class="auth-box">

            <div class="auth-tabs">
                <button class="tab-btn active" id="tabLogin"    onclick="switchTab('login')">Login</button>
                <button class="tab-btn"         id="tabRegister" onclick="switchTab('register')">Register</button>
            </div>

            <div class="form-panel active" id="loginPanel">
                <div class="form-heading">
                    <span class="form-eyebrow">Access Portal</span>
                    <h2 class="form-title">Operative <span>Login</span></h2>
                </div>

                <form id="loginFormElement">
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <div class="field-group">
                            <label class="field-label">Email Address</label>
                            <input class="field-input" type="email" name="email" placeholder="operative@arena.net" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Access Key</label>
                            <input class="field-input" type="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>
                    <div id="loginMessage" class="form-message"></div>
                    <button class="btn-submit" type="submit" style="margin-top:14px;">
                        ⚡ Enter Arena
                    </button>
                </form>

                <div class="form-divider">or</div>

                <div style="text-align:center;font-size:13px;color:rgba(255,255,255,0.35);letter-spacing:0.5px;">
                    No account yet?
                    <a href="#" onclick="switchTab('register')" style="color:var(--cyan);text-decoration:none;font-weight:600;">
                        Register now
                    </a>
                </div>
            </div>

            <!-- Register -->
            <div class="form-panel" id="registerPanel">
                <div class="form-heading">
                    <span class="form-eyebrow">New Recruit</span>
                    <h2 class="form-title">Create <span>Account</span></h2>
                </div>

                <form id="registerFormElement">
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <div class="field-group">
                            <label class="field-label">Callsign</label>
                            <input class="field-input" type="text" name="username" placeholder="Your battle name" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Email Address</label>
                            <input class="field-input" type="email" name="email" placeholder="operative@arena.net" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Access Key</label>
                            <input class="field-input" type="password" name="password" placeholder="Min. 6 characters" minlength="6" required>
                        </div>
                    </div>
                    <div id="registerMessage" class="form-message"></div>
                    <button class="btn-submit" type="submit" style="margin-top:14px;">
                        ✦ Deploy Operative
                    </button>
                </form>

                <div class="form-divider">or</div>

                <div style="text-align:center;font-size:13px;color:rgba(255,255,255,0.35);letter-spacing:0.5px;">
                    Already deployed?
                    <a href="#" onclick="switchTab('login')" style="color:var(--cyan);text-decoration:none;font-weight:600;">
                        Login here
                    </a>
                </div>
            </div>

        </div>

        <div class="auth-status">
            <div class="status-item"><span class="status-dot"></span> Servers Online</div>
            <div class="status-item">Season 1 Active</div>
        </div>

    </div>
</div>

<script src="js/auth.js"></script>
<script>
function switchTab(tab) {
    document.getElementById('loginPanel').classList.toggle('active',    tab === 'login');
    document.getElementById('registerPanel').classList.toggle('active', tab === 'register');
    document.getElementById('tabLogin').classList.toggle('active',      tab === 'login');
    document.getElementById('tabRegister').classList.toggle('active',   tab === 'register');
}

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
        const g = ctx.createRadialGradient(W*.35,H*.5,0, W*.35,H*.5,W*.6);
        g.addColorStop(0,'rgba(0,40,100,0.18)');
        g.addColorStop(0.5,'rgba(20,0,60,0.1)');
        g.addColorStop(1,'transparent');
        ctx.fillStyle=g; ctx.fillRect(0,0,W,H);
        stars.forEach(s => {
            s.x -= s.speed;
            if (s.x < 0) { s.x = W; s.y = Math.random()*H; }
            ctx.globalAlpha = s.alpha*(0.5+0.5*Math.sin(tick*0.04+s.phase));
            ctx.fillStyle='#fff';
            ctx.beginPath(); ctx.arc(s.x,s.y,s.r,0,Math.PI*2); ctx.fill();
        });
        ctx.globalAlpha=1;
        requestAnimationFrame(draw);
    }
    resize(); stars=makeStars(160); draw();
    window.addEventListener('resize',()=>{resize();stars=makeStars(160);});
})();

(function() {
    const canvas = document.getElementById('arenaCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const W = 340, H = 130;

    const player = { x: 40, y: 60, vy: 0, onGround: true, walkTick: 0, walkFrame: 0 };
    const enemy  = { x: 268, y: 60 };
    const projectiles = [];
    let tick = 0;
    const floorY = 100;

    function drawChar(cx, topY, color, accentColor, facingRight) {
        const flip = facingRight ? 1 : -1;
        ctx.save();
        if (!facingRight) { ctx.translate(cx*2, 0); ctx.scale(-1,1); }

        ctx.fillStyle = '#1a3a6e';
        ctx.beginPath(); ctx.roundRect(cx-8,topY+38,7,14,2); ctx.fill();
        ctx.beginPath(); ctx.roundRect(cx+1, topY+38,7,14,2); ctx.fill();
        ctx.fillStyle='#0d2040';
        ctx.beginPath(); ctx.roundRect(cx-9,topY+47,9,7,2); ctx.fill();
        ctx.beginPath(); ctx.roundRect(cx,  topY+47,9,7,2); ctx.fill();
        const tg = ctx.createLinearGradient(cx,topY+18,cx,topY+40);
        tg.addColorStop(0,color); tg.addColorStop(1,'#1a5a8a');
        ctx.fillStyle=tg;
        ctx.beginPath(); ctx.roundRect(cx-11,topY+18,22,22,3); ctx.fill();
        ctx.fillStyle=accentColor; ctx.globalAlpha=0.6;
        ctx.shadowColor=accentColor; ctx.shadowBlur=6;
        ctx.beginPath(); ctx.roundRect(cx-2,topY+21,4,16,2); ctx.fill();
        ctx.shadowBlur=0; ctx.globalAlpha=1;
        ctx.fillStyle='#2070a0';
        ctx.beginPath(); ctx.roundRect(cx-16,topY+20,7,15,3); ctx.fill();
        ctx.fillStyle='#111';
        ctx.beginPath(); ctx.roundRect(cx-22,topY+28,14,5,2); ctx.fill();
        ctx.fillStyle=accentColor; ctx.globalAlpha=0.7;
        ctx.shadowColor=accentColor; ctx.shadowBlur=5;
        ctx.beginPath(); ctx.roundRect(cx-28,topY+29,8,3,1); ctx.fill();
        ctx.shadowBlur=0; ctx.globalAlpha=1;
        ctx.fillStyle='#f0c890';
        ctx.beginPath(); ctx.roundRect(cx-3,topY+13,6,7,2); ctx.fill();
        ctx.fillStyle='#f0c890';
        ctx.beginPath(); ctx.arc(cx,topY+9,9,0,Math.PI*2); ctx.fill();
        ctx.fillStyle='#0d2040';
        ctx.beginPath(); ctx.arc(cx,topY+8,9,Math.PI,0); ctx.fill();
        ctx.fillStyle=accentColor; ctx.globalAlpha=0.85;
        ctx.shadowColor=accentColor; ctx.shadowBlur=8;
        ctx.beginPath(); ctx.roundRect(cx-5,topY+5,10,4,2); ctx.fill();
        ctx.shadowBlur=0; ctx.globalAlpha=1;
        ctx.fillStyle=accentColor;
        ctx.shadowColor=accentColor; ctx.shadowBlur=5;
        ctx.beginPath(); ctx.arc(cx+3,topY+8,1.5,0,Math.PI*2); ctx.fill();
        ctx.shadowBlur=0;

        ctx.restore();
    }

    function drawFloor() {
        const fg = ctx.createLinearGradient(0,floorY,0,H);
        fg.addColorStop(0,'rgba(0,40,80,0.9)'); fg.addColorStop(1,'rgba(0,5,20,1)');
        ctx.fillStyle=fg; ctx.fillRect(0,floorY,W,H-floorY);
        const gl = ctx.createLinearGradient(0,floorY-2,0,floorY+2);
        gl.addColorStop(0,'rgba(0,245,255,0)');
        gl.addColorStop(0.5,'rgba(0,245,255,0.45)');
        gl.addColorStop(1,'rgba(0,245,255,0)');
        ctx.fillStyle=gl; ctx.fillRect(0,floorY-1,W,3);
        ctx.strokeStyle='rgba(0,245,255,0.04)'; ctx.lineWidth=1;
        for(let x=0;x<W;x+=30){ ctx.beginPath();ctx.moveTo(x,floorY);ctx.lineTo(x,H);ctx.stroke(); }
    }

    function loop() {
        tick++;
        ctx.clearRect(0,0,W,H);

        const sky = ctx.createLinearGradient(0,0,0,H);
        sky.addColorStop(0,'#020212'); sky.addColorStop(1,'#0a0a28');
        ctx.fillStyle=sky; ctx.fillRect(0,0,W,H);

        for(let i=0;i<18;i++){
            const sx = (i*53+tick*0.3)%W;
            const sy = (i*37)%floorY;
            const tw = 0.3+0.4*Math.sin(tick*0.04+i);
            ctx.globalAlpha=tw*0.6; ctx.fillStyle='#fff';
            ctx.beginPath(); ctx.arc(sx,sy,0.8,0,Math.PI*2); ctx.fill();
        }
        ctx.globalAlpha=1;

        drawFloor();

        ctx.strokeStyle='rgba(0,245,255,0.05)'; ctx.lineWidth=1;
        ctx.setLineDash([4,8]);
        ctx.beginPath(); ctx.moveTo(W/2,0); ctx.lineTo(W/2,floorY); ctx.stroke();
        ctx.setLineDash([]);

        player.vy += 0.5;
        player.y += player.vy;
        if(player.y >= floorY-55){ player.y=floorY-55; player.vy=0; player.onGround=true; }
        if(tick%90===0){ player.vy=-10; player.onGround=false; }

        if(tick%35===0){
            projectiles.push({ x:player.x+28, y:player.y+22, vx:6, color:'#00f5ff', trail:[] });
        }

        for(let i=projectiles.length-1;i>=0;i--){
            const p=projectiles[i];
            p.trail.push({x:p.x,y:p.y});
            if(p.trail.length>7) p.trail.shift();
            p.x+=p.vx;
            for(let j=1;j<p.trail.length;j++){
                const a=j/p.trail.length*0.4;
                ctx.globalAlpha=a; ctx.strokeStyle=p.color; ctx.lineWidth=2;
                ctx.beginPath(); ctx.moveTo(p.trail[j-1].x,p.trail[j-1].y); ctx.lineTo(p.trail[j].x,p.trail[j].y); ctx.stroke();
            }
            ctx.globalAlpha=1;
            ctx.shadowColor=p.color; ctx.shadowBlur=10;
            ctx.fillStyle=p.color;
            ctx.beginPath(); ctx.ellipse(p.x,p.y,8,4,0,0,Math.PI*2); ctx.fill();
            ctx.shadowBlur=0;
            if(p.x > enemy.x-12 && p.x < enemy.x+12 && p.y > enemy.y && p.y < enemy.y+55){
                projectiles.splice(i,1);
                for(let k=0;k<6;k++){
                    const a=Math.random()*Math.PI*2, sp=Math.random()*3+1;
                    ctx.globalAlpha=0.8; ctx.fillStyle='#ff6b35';
                    ctx.beginPath(); ctx.arc(enemy.x+Math.cos(a)*8,enemy.y+20+Math.sin(a)*8,2,0,Math.PI*2); ctx.fill();
                    ctx.globalAlpha=1;
                }
                continue;
            }
            if(p.x>W) projectiles.splice(i,1);
        }

        const eY = enemy.y + Math.sin(tick*0.05)*3;

        drawChar(player.x, player.y, '#2980b9', '#00f5ff', true);
        drawChar(enemy.x,  eY,       '#8b1a1a', '#ff2d55', false);

        requestAnimationFrame(loop);
    }
    loop();
})();
</script>
</body>
</html>