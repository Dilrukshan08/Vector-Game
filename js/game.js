

class VectorGame {
    constructor() {
        this.canvas = document.getElementById('gameCanvas');
        this.ctx    = this.canvas.getContext('2d');
        this.W      = this.canvas.width;  
        this.H      = this.canvas.height;  

        this.lives       = 3;
        this.enemyLives  = 3;
        this.score       = 0;
        this.hiScore     = parseInt(localStorage.getItem('vhb_hiscore') || '0');
        this.gameOver    = false;
        this.paused      = false;
        this.puzzleUsed  = false;
        this.frameCount  = 0;

        this.round           = 1;
        this.roundTimer      = 60;       
        this.timerTick       = 0;        
        this.roundActive     = false;

        this.combo           = 0;
        this.comboTimer      = 0;       
        this.COMBO_WINDOW    = 90;       

        this.killStreak      = 0;       
        this.totalKills      = 0;

        this.playerXp        = 0;
        this.playerLevel     = 1;
        this.playerXpNeeded  = 100;
        this.enemyLevel      = 1;

        this.specialCharge   = 0;        
        this.SPECIAL_NEEDED  = 100;
        this.enemyBerserk    = false;    
        this.enemyBerserkCharge = 0;

        this.powerUps        = [];       
        this.activeBuffs     = {};       

        this.floatingTexts   = [];      

        this.achievements    = new Set();
        this.ACHIEVEMENTS    = {
            firstBlood:  { icon: '🩸', title: 'Achievement Unlocked', sub: 'First Blood' },
            comboKing:   { icon: '👑', title: 'Achievement Unlocked', sub: 'Combo King (x5)' },
            tripleKill:  { icon: '💀', title: 'Achievement Unlocked', sub: 'Triple Kill' },
            survivor:    { icon: '🛡️', title: 'Achievement Unlocked', sub: 'Survivor (Round 3)' },
            centuryScore:{ icon: '💯', title: 'Achievement Unlocked', sub: 'Century Score (1000+)' },
            untouchable: { icon: '👻', title: 'Achievement Unlocked', sub: 'Untouchable (full HP in round)' },
        };

        this.stars  = this._makeStars(120);
        this.clouds = this._makeClouds(6);

        this.floorY = this.H - 80;

        this.player = {
            x: 100, y: this.floorY - 70,
            w: 44,  h: 70,
            vx: 0,  vy: 0,
            speed: 5,
            health: 100,
            maxHealth: 100,
            onGround: true,
            facingRight: true,
            attackCooldown: 0,
            hitFlash: 0,
            walkFrame: 0,
            walkTick: 0,
            special: false,
            roundStartHealth: 100,  
        };

        this.enemy = {
            x: 680, y: this.floorY - 70,
            w: 44,  h: 70,
            vx: 0,  vy: 0,
            speed: 2,
            health: 100,
            maxHealth: 100,
            onGround: true,
            facingRight: false,
            attackCooldown: 0,
            hitFlash: 0,
            walkFrame: 0,
            walkTick: 0,
            berserkMode: false,
        };

        this.playerAttacks  = [];
        this.enemyAttacks   = [];
        this.particles      = [];
        this.screenShake    = 0;

        this.keys = {};
        this._bindEvents();
        this._updateUI();
        this._showRoundAnnounce(this.round, () => {
            this.roundActive = true;
            this.roundTimer  = this._roundTime();
        });
    }



    _makeStars(n) {
        return Array.from({ length: n }, () => ({
            x:     Math.random() * this.W,
            y:     Math.random() * (this.H * 0.7),
            r:     Math.random() * 1.5 + 0.3,
            speed: Math.random() * 0.3 + 0.05,
            alpha: Math.random() * 0.6 + 0.3,
        }));
    }

    _makeClouds(n) {
        return Array.from({ length: n }, () => ({
            x:     Math.random() * this.W,
            y:     Math.random() * (this.H * 0.4) + 20,
            w:     Math.random() * 120 + 60,
            h:     Math.random() * 30 + 15,
            speed: Math.random() * 0.2 + 0.05,
            alpha: Math.random() * 0.08 + 0.03,
        }));
    }

    _roundTime() {
        return Math.max(25, 60 - (this.round - 1) * 5);
    }

    _enemySpeed() {
        return 1.8 + (this.round - 1) * 0.3;
    }

    _enemyFireRate() {
        return Math.max(0.035, 0.012 + (this.round - 1) * 0.005);
    }

    _rectsOverlap(a, b) {
        return a.x < b.x + b.w && a.x + a.w > b.x &&
               a.y < b.y + b.h && a.y + a.h > b.y;
    }

    

    _bindEvents() {
        document.addEventListener('keydown', (e) => {
            this.keys[e.key] = true;
            if ([' ', 'ArrowUp', 'ArrowDown'].includes(e.key)) e.preventDefault();

            if (!this.gameOver && !this.paused) {
                if (e.key === ' ')            this._playerAttack();
                if (e.key === 's' || e.key === 'S') this._playerSpecial();
                if ((e.key === 'ArrowUp' || e.key === 'w' || e.key === 'W') && this.player.onGround) {
                    this.player.vy = -14;
                    this.player.onGround = false;
                    this._spawnDust(this.player.x + this.player.w / 2, this.floorY, 6);
                }
            }
            if (e.key === 'r' || e.key === 'R') this._restart();
        });
        document.addEventListener('keyup', (e) => { this.keys[e.key] = false; });
    }

    _restart() {
        if (this.score > this.hiScore) {
            localStorage.setItem('vhb_hiscore', this.score);
        }
        window.location.reload();
    }



    _playerAttack() {
        if (this.player.attackCooldown > 0) return;
        this.player.attackCooldown = 18;

        const dir   = this.player.facingRight ? 1 : -1;
        const ox    = this.player.facingRight ? this.player.w : 0;
        const dmg   = this.activeBuffs.damageBoost ? 18 : 10;

        this.playerAttacks.push({
            x: this.player.x + ox,
            y: this.player.y + this.player.h * 0.35,
            w: 22, h: 8,
            vx: 10 * dir,
            color: this.activeBuffs.damageBoost ? '#ffd700' : '#00f5ff',
            glowColor: this.activeBuffs.damageBoost ? 'rgba(255,215,0,0.7)' : 'rgba(0,245,255,0.6)',
            damage: dmg,
            trail: [],
        });
        this._spawnBurst(this.player.x + ox, this.player.y + this.player.h * 0.35, '#00f5ff', 8);
    }

    _playerSpecial() {
        if (this.specialCharge < this.SPECIAL_NEEDED) return;
        this.specialCharge = 0;
        this.player.special = true;
        setTimeout(() => { this.player.special = false; }, 300);

        const dir = this.player.facingRight ? 1 : -1;
        const ox  = this.player.facingRight ? this.player.w : 0;
        const cx  = this.player.x + ox;
        const cy  = this.player.y + this.player.h * 0.35;

        [-15, 0, 15].forEach(angle => {
            const rad = angle * Math.PI / 180;
            this.playerAttacks.push({
                x: cx, y: cy,
                w: 18, h: 6,
                vx: Math.cos(rad) * 11 * dir,
                vy: Math.sin(rad) * 11,
                color: '#a78bfa',
                glowColor: 'rgba(167,139,250,0.7)',
                damage: 30,
                trail: [],
                special: true,
            });
        });

        this.screenShake = 10;
        this._spawnBurst(cx, cy, '#a78bfa', 20);
        this._updateUI();
    }

    _enemyFire() {
        if (this.enemy.attackCooldown > 0) { this.enemy.attackCooldown--; return; }
        const fireChance = this._enemyFireRate() + (this.enemyBerserkCharge >= 100 ? 0.02 : 0);
        if (Math.random() > fireChance) return;
        this.enemy.attackCooldown = this.enemy.berserkMode ? 25 : 40;

        const projCount = this.enemy.berserkMode ? 2 : 1;

        for (let i = 0; i < projCount; i++) {
            const spread = this.enemy.berserkMode ? (Math.random() - 0.5) * 3 : 0;
            this.enemyAttacks.push({
                x: this.enemy.x,
                y: this.enemy.y + this.enemy.h * 0.35 + spread * 5,
                w: 20, h: 7,
                vx: -8 - (this.round - 1) * 0.5,
                vy: spread * 0.3,
                color: this.enemy.berserkMode ? '#ff6b00' : '#ff2d55',
                glowColor: this.enemy.berserkMode ? 'rgba(255,107,0,0.7)' : 'rgba(255,45,85,0.6)',
                damage: this.enemy.berserkMode ? 22 : 15,
                trail: [],
            });
        }

        this._spawnBurst(this.enemy.x, this.enemy.y + this.enemy.h * 0.35, '#ff2d55', 6);
    }



    _spawnBurst(x, y, color, count) {
        for (let i = 0; i < count; i++) {
            const angle = Math.random() * Math.PI * 2;
            const speed = Math.random() * 5 + 1;
            this.particles.push({
                x, y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 2,
                life: 1, decay: 0.05 + Math.random() * 0.05,
                r: Math.random() * 3 + 1, color,
            });
        }
    }

    _spawnHit(x, y, color) {
        for (let i = 0; i < 14; i++) {
            const angle = Math.random() * Math.PI * 2;
            const speed = Math.random() * 6 + 2;
            this.particles.push({
                x, y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 3,
                life: 1, decay: 0.04 + Math.random() * 0.04,
                r: Math.random() * 4 + 2, color,
            });
        }
    }

    _spawnDust(x, y, count) {
        for (let i = 0; i < count; i++) {
            this.particles.push({
                x: x + (Math.random() - 0.5) * 20, y,
                vx: (Math.random() - 0.5) * 3,
                vy: -Math.random() * 2 - 0.5,
                life: 1, decay: 0.07,
                r: Math.random() * 3 + 1,
                color: 'rgba(180,200,255,0.6)',
            });
        }
    }

    _spawnDeathBurst(x, y) {
        for (let i = 0; i < 36; i++) {
            const angle = (i / 36) * Math.PI * 2;
            const speed = Math.random() * 8 + 3;
            this.particles.push({
                x, y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 4,
                life: 1, decay: 0.02 + Math.random() * 0.02,
                r: Math.random() * 6 + 2,
                color: ['#ffd700', '#ff6b35', '#ff2d55', '#ffffff'][Math.floor(Math.random() * 4)],
            });
        }
    }

    

    _trySpawnPowerUp(x, y) {
        if (Math.random() > 0.4) return;   
        const types = ['health', 'speed', 'damage', 'shield'];
        const type  = types[Math.floor(Math.random() * types.length)];
        this.powerUps.push({
            x, y: this.floorY - 24,
            w: 24, h: 24,
            type,
            lifetime: 300,   
            bobOffset: Math.random() * Math.PI * 2,
        });
    }

    _collectPowerUps() {
        const p = this.player;
        this.powerUps = this.powerUps.filter(pu => {
            pu.lifetime--;
            if (pu.lifetime <= 0) return false;

            const px = { x: p.x, y: p.y, w: p.w, h: p.h };
            const pw = { x: pu.x - pu.w / 2, y: pu.y - pu.h / 2, w: pu.w, h: pu.h };
            if (!this._rectsOverlap(px, pw)) return true;

            this._applyPowerUp(pu.type);
            this._spawnBurst(pu.x, pu.y, '#ffd700', 14);
            return false;
        });
    }

    _applyPowerUp(type) {
        const ICONS = { health: '❤️', speed: '⚡', damage: '💥', shield: '🛡️' };
        const NAMES = { health: 'Health Restore', speed: 'Speed Boost', damage: 'Damage Boost', shield: 'Shield Up' };

        switch (type) {
            case 'health':
                this.player.health = Math.min(this.player.maxHealth, this.player.health + 35);
                break;
            case 'speed':
                this.activeBuffs.speedBoost = 300;   
                break;
            case 'damage':
                this.activeBuffs.damageBoost = 300;
                break;
            case 'shield':
                this.activeBuffs.shield = 200;
                break;
        }
        this._showToast(ICONS[type], 'Power-Up!', NAMES[type]);
        this._updateUI();
    }

  

    _addXp(amount) {
        this.playerXp += amount;
        while (this.playerXp >= this.playerXpNeeded) {
            this.playerXp    -= this.playerXpNeeded;
            this.playerLevel++;
            this.playerXpNeeded = Math.floor(this.playerXpNeeded * 1.4);
            this._showToast('⬆️', 'Level Up!', `You are now Level ${this.playerLevel}!`);
            this.screenShake = 6;
            this.player.health = Math.min(this.player.maxHealth, this.player.health + 20);
        }
    }


    _registerHit(damage) {
        this.combo++;
        this.comboTimer = this.COMBO_WINDOW;

        const multiplier = Math.min(this.combo, 8);
        const bonus      = Math.floor(damage * multiplier);
        this.score      += bonus;

        this._floatText(`+${bonus}`, this.enemy.x + this.enemy.w / 2, this.enemy.y - 10,
            this.combo >= 5 ? '#ffd700' : '#00f5ff');

        if (this.combo >= 2) {
            const cd = document.getElementById('comboCount');
            if (cd) cd.textContent = `x${this.combo}`;
            document.getElementById('comboDisplay')?.classList.remove('hidden');
        }

        if (this.combo >= 5) this._unlock('comboKing');

        this.specialCharge = Math.min(100, this.specialCharge + 12);
        this._updateUI();
    }

    _resetCombo() {
        this.combo      = 0;
        this.comboTimer = 0;
        document.getElementById('comboDisplay')?.classList.add('hidden');
    }



    _registerKill() {
        this.killStreak++;
        this.totalKills++;

        if (this.totalKills === 1) this._unlock('firstBlood');
        if (this.totalKills >= 3) this._unlock('tripleKill');

        const banners = {
            2: 'DOUBLE KILL!',
            3: 'TRIPLE KILL!',
            4: 'QUAD KILL!',
            5: 'PENTA KILL!',
        };
        if (banners[this.killStreak]) {
            this._showStreakBanner(banners[this.killStreak]);
        } else if (this.killStreak >= 6) {
            this._showStreakBanner('UNSTOPPABLE!');
        }

        const streakBonus = this.killStreak * 25;
        this.score += streakBonus;
        this._floatText(`KILL +${streakBonus}`, this.enemy.x + this.enemy.w / 2, this.enemy.y - 30, '#ff6b35');
    }

    

    _nextRound() {
        if (this.player.health === this.player.roundStartHealth) {
            this._unlock('untouchable');
        }

        this.round++;
        this.roundActive = false;
        this.paused      = true;

        this.enemy.speed = this._enemySpeed();
        this.enemyLevel  = this.round;

        if (this.round >= 3) this._unlock('survivor');

        this._showRoundAnnounce(this.round, () => {
            this.player.x = 100;
            this.player.y = this.floorY - this.player.h;
            this.player.vy = 0;
            this.player.health = this.player.maxHealth;
            this.player.roundStartHealth = this.player.maxHealth;

            this.enemy.x  = 680;
            this.enemy.y  = this.floorY - this.enemy.h;
            this.enemy.vy = 0;
            this.enemy.health = this.enemy.maxHealth;

            this.playerAttacks = [];
            this.enemyAttacks  = [];
            this.killStreak    = 0;

            this.roundTimer  = this._roundTime();
            this.timerTick   = 0;
            this.roundActive = true;
            this.paused      = false;

            const roundBonus = this.round * 100;
            this.score += roundBonus;
            this._addXp(50 + this.round * 20);

            this._floatText(`ROUND CLEAR! +${roundBonus}`, this.W / 2, this.H / 2 - 40, '#ffd700');
            this._updateUI();
        });
    }



    _unlock(id) {
        if (this.achievements.has(id)) return;
        this.achievements.add(id);
        const a = this.ACHIEVEMENTS[id];
        if (a) this._showToast(a.icon, a.title, a.sub);
    }

    _showToast(icon, title, sub) {
        const el = document.getElementById('achievementToast');
        if (!el) return;
        document.getElementById('toastIcon').textContent  = icon;
        document.getElementById('toastTitle').textContent = title;
        document.getElementById('toastSub').textContent   = sub;
        el.classList.remove('hidden', 'show');
        void el.offsetWidth;
        el.classList.add('show');
        clearTimeout(this._toastTimer);
        this._toastTimer = setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.classList.add('hidden'), 400);
        }, 2800);
    }

    _showStreakBanner(text) {
        const el = document.getElementById('streakBanner');
        if (!el) return;
        document.getElementById('streakText').textContent = text;
        el.classList.remove('hidden', 'show');
        void el.offsetWidth;
        el.classList.add('show');
        clearTimeout(this._streakTimer);
        this._streakTimer = setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.classList.add('hidden'), 500);
        }, 1800);
    }

    _showRoundAnnounce(round, cb) {
        const el  = document.getElementById('roundAnnounce');
        const num = document.getElementById('roundAnnounceNum');
        const sub = document.getElementById('roundAnnounceSub');
        if (!el) { cb && cb(); return; }

        if (num) num.textContent = round;
        if (sub) sub.textContent = round === 1 ? 'FIGHT!' : round > 3 ? 'SURVIVE!' : 'FIGHT!';
        el.classList.remove('hidden');

        this.paused = true;
        setTimeout(() => {
            el.classList.add('hidden');
            this.paused = false;
            if (cb) cb();
        }, 2000);
    }

    _floatText(text, x, y, color = '#ffffff') {
        this.floatingTexts.push({ text, x, y, color, life: 1, vy: -1.5 });
    }

    

    _loseLife() {
        this.lives--;
        this.killStreak = 0;
        this._resetCombo();

        this.player.health = this.player.maxHealth;
        this.player.x = 100;
        this.player.y = this.floorY - this.player.h;
        this.player.vy = 0;
        this.playerAttacks = [];

        this.specialCharge = 0;

        if (this.lives <= 0 && !this.puzzleUsed) {
            this._showHeartPuzzle();
        } else if (this.lives <= 0) {
            this._endGame();
        }
        this._updateUI();
    }

    async _showHeartPuzzle() {
        this.gameOver = true;
        try {
            const data = await API.getHeartPuzzle();
            document.getElementById('puzzleImage').src = data.question;
            document.getElementById('puzzleModal').classList.add('active');

            document.getElementById('submitPuzzle').onclick = () => {
                const ans = parseInt(document.getElementById('puzzleAnswer').value);
                if (ans === data.solution) {
                    this.lives      = 1;
                    this.puzzleUsed = true;
                    this.gameOver   = false;
                    document.getElementById('puzzleModal').classList.remove('active');
                    document.getElementById('puzzleAnswer').value = '';
                    this._updateUI();
                } else {
                    alert('Wrong answer! Game Over.');
                    document.getElementById('puzzleModal').classList.remove('active');
                    this._endGame();
                }
            };
        } catch (err) {
            console.error('Puzzle error:', err);
            this._endGame();
        }
    }

    async _endGame() {
        this.gameOver = true;
        if (this.score > this.hiScore) {
            localStorage.setItem('vhb_hiscore', this.score);
        }
        try { await API.saveScore(this.score); } catch (_) {}
        this._showGameOverStats();
        await this._fetchMeme();
    }

    _showGameOverStats() {
        const el = document.getElementById('memeOverlay');
        if (!el) return;
        const scoreEl = document.getElementById('memeScore');
        const roundEl = document.getElementById('memeRounds');
        const killEl  = document.getElementById('memeKills');
        if (scoreEl) scoreEl.textContent = this.score;
        if (roundEl) roundEl.textContent = this.round;
        if (killEl)  killEl.textContent  = this.totalKills;
        el.classList.add('active');
    }

   
    async _fetchMeme() {
        const imgEl   = document.getElementById('memeImg');
        const titleEl = document.getElementById('memeTitle');
        const loadEl  = document.getElementById('memeLoading');

        if (!imgEl || !titleEl) return;

        // Show loading state while request is in flight
        if (loadEl) loadEl.style.display = 'block';
        imgEl.style.display   = 'none';
        titleEl.textContent   = '';

        try {
            const response = await fetch('https://meme-api.com/gimme');
            if (!response.ok) throw new Error('Meme API returned ' + response.status);

            const data = await response.json();

            // Render meme image with zoom-in animation
            imgEl.src = data.url;
            imgEl.alt = data.title || 'Meme';
            imgEl.onload = () => {
                if (loadEl) loadEl.style.display = 'none';
                imgEl.style.display = 'block';
                imgEl.classList.add('meme-zoom-in');
            };
            imgEl.onerror = () => { throw new Error('Image failed to load'); };

            titleEl.textContent = data.title || '😄';

        } catch (err) {
            // Fallback message if API call fails
            console.error('Meme fetch failed:', err);
            if (loadEl) loadEl.style.display = 'none';
            titleEl.textContent = 'Game Over! Try again 😄';
            imgEl.style.display = 'none';
        }
    }

    

    update() {
        if (this.gameOver || this.paused) return;
        this.frameCount++;

        if (this.player.attackCooldown > 0) this.player.attackCooldown--;
        if (this.player.hitFlash       > 0) this.player.hitFlash--;
        if (this.enemy.hitFlash        > 0) this.enemy.hitFlash--;
        if (this.screenShake           > 0) this.screenShake--;

        ['speedBoost', 'damageBoost', 'shield'].forEach(b => {
            if (this.activeBuffs[b] > 0) this.activeBuffs[b]--;
        });

        if (this.comboTimer > 0) {
            this.comboTimer--;
            if (this.comboTimer === 0) this._resetCombo();
        }

        if (this.roundActive) {
            this.timerTick++;
            if (this.timerTick >= 60) {
                this.timerTick = 0;
                this.roundTimer--;
                const td = document.getElementById('timerDisplay');
                if (td) {
                    td.textContent = this.roundTimer;
                    if (this.roundTimer <= 10) td.classList.add('warning');
                    else                       td.classList.remove('warning');
                }
                if (this.roundTimer <= 0) {
                    this.score += 50;
                    this._nextRound();
                    return;
                }
            }
        }

        if (this.score >= 1000) this._unlock('centuryScore');

        const p    = this.player;
        const spd  = this.activeBuffs.speedBoost ? p.speed * 1.6 : p.speed;
        let moving = false;

        if (this.keys['ArrowLeft']  && p.x > 0) {
            p.x -= spd; p.facingRight = false; moving = true;
        }
        if (this.keys['ArrowRight'] && p.x < this.W * 0.6 - p.w) {
            p.x += spd; p.facingRight = true;  moving = true;
        }

        if (moving && p.onGround) {
            p.walkTick++;
            if (p.walkTick > 8) { p.walkTick = 0; p.walkFrame = (p.walkFrame + 1) % 4; }
        } else {
            p.walkFrame = 0;
        }

        p.vy += 0.6;
        p.y  += p.vy;
        if (p.y >= this.floorY - p.h) {
            p.y = this.floorY - p.h;
            if (p.vy > 2) this._spawnDust(p.x + p.w / 2, this.floorY, 5);
            p.vy = 0;
            p.onGround = true;
        }

        const e = this.enemy;
        e.speed = this._enemySpeed();

        if (e.health < 30 && !e.berserkMode) {
            e.berserkMode = true;
            this._showToast('😡', 'Enemy', 'BERSERK MODE!');
        }
        if (!e.berserkMode) {
            e.berserkMode = false;
        }

        const distToPlayer = Math.abs(p.x - e.x);
        if (distToPlayer > 200 && Math.random() < 0.005) {
            e.x -= e.speed * (e.berserkMode ? 3 : 1.5) * (e.x > p.x ? 1 : -1);
        }

        const targetY = p.y;
        if (e.y < targetY - 5)      e.y += e.speed;
        else if (e.y > targetY + 5) e.y -= e.speed;
        if (e.y >= this.floorY - e.h) e.y = this.floorY - e.h;

        e.walkTick++;
        if (e.walkTick > 10) { e.walkTick = 0; e.walkFrame = (e.walkFrame + 1) % 4; }

        this.enemyBerserkCharge = Math.min(100, this.enemyBerserkCharge + 0.15);
        if (this.enemyBerserkCharge >= 100) {
            e.berserkMode = true;
        }

        this._enemyFire();
        this._collectPowerUps();

        this.playerAttacks = this.playerAttacks.filter(a => {
            a.trail.push({ x: a.x + a.w / 2, y: a.y + a.h / 2 });
            if (a.trail.length > 8) a.trail.shift();
            a.x += a.vx;
            if (a.vy) a.y += a.vy;

            if (this._rectsOverlap(a, e)) {
                e.health  -= a.damage;
                e.hitFlash = 8;
                this.screenShake = a.special ? 12 : 5;
                this._spawnHit(e.x + e.w / 2, e.y + e.h / 2, a.special ? '#a78bfa' : '#ff6b35');
                this._registerHit(a.damage);

                if (e.health <= 0) {
                    e.health = 100;
                    e.berserkMode = false;
                    this.enemyBerserkCharge = 0;
                    this._spawnDeathBurst(e.x + e.w / 2, e.y + e.h / 2);
                    this._registerKill();
                    this._addXp(30 + this.round * 10);
                    this._trySpawnPowerUp(e.x + e.w / 2, e.y + e.h / 2);
                }

                this._updateUI();
                return false;
            }
            return a.x > -50 && a.x < this.W + 50 && a.y > -50 && a.y < this.H + 50;
        });

        this.enemyAttacks = this.enemyAttacks.filter(a => {
            a.trail.push({ x: a.x + a.w / 2, y: a.y + a.h / 2 });
            if (a.trail.length > 8) a.trail.shift();
            a.x += a.vx;
            if (a.vy) a.y += a.vy;

            if (this._rectsOverlap(a, p)) {
                if (this.activeBuffs.shield) {
                    this.activeBuffs.shield = 0;
                    this._spawnBurst(p.x + p.w / 2, p.y + p.h / 2, '#00ff88', 12);
                    this._floatText('BLOCKED!', p.x + p.w / 2, p.y - 20, '#00ff88');
                } else {
                    p.health  -= a.damage;
                    p.hitFlash = 10;
                    this.screenShake = 7;
                    this._spawnHit(p.x + p.w / 2, p.y + p.h / 2, '#ff2d55');
                    this._resetCombo();
                    this.specialCharge = Math.min(100, this.specialCharge + 8);
                    if (p.health <= 0) this._loseLife();
                }
                this._updateUI();
                return false;
            }
            return a.x > -50 && a.x < this.W + 50 && a.y > -50 && a.y < this.H + 50;
        });

        this.particles = this.particles.filter(pt => {
            pt.x += pt.vx; pt.y += pt.vy;
            pt.vy += 0.15;
            pt.life -= pt.decay;
            return pt.life > 0;
        });

        this.floatingTexts = this.floatingTexts.filter(ft => {
            ft.y   += ft.vy;
            ft.life -= 0.018;
            return ft.life > 0;
        });

        this.stars.forEach(s  => { s.x -= s.speed;  if (s.x < 0)       s.x = this.W; });
        this.clouds.forEach(c => { c.x -= c.speed;  if (c.x + c.w < 0) c.x = this.W + c.w; });
    }


    render() {
        const ctx = this.ctx;
        let sx = 0, sy = 0;
        if (this.screenShake > 0) {
            sx = (Math.random() - 0.5) * this.screenShake * 1.5;
            sy = (Math.random() - 0.5) * this.screenShake * 1.5;
        }
        ctx.save();
        ctx.translate(sx, sy);

        const sky = ctx.createLinearGradient(0, 0, 0, this.H);
        sky.addColorStop(0,   '#020212');
        sky.addColorStop(0.5, '#050520');
        sky.addColorStop(1,   '#0a0a30');
        ctx.fillStyle = sky;
        ctx.fillRect(0, 0, this.W, this.H);

        this.stars.forEach(s => {
            const twinkle = 0.5 + 0.5 * Math.sin(this.frameCount * 0.05 + s.x);
            ctx.globalAlpha = s.alpha * twinkle;
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
            ctx.fill();
        });
        ctx.globalAlpha = 1;

        this.clouds.forEach(c => {
            ctx.globalAlpha = c.alpha;
            ctx.fillStyle = '#8888ff';
            this._drawRoundRect(ctx, c.x, c.y, c.w, c.h, c.h / 2);
            ctx.fill();
        });
        ctx.globalAlpha = 1;

        this._drawMountains(ctx);
        this._drawFloor(ctx);

        ctx.strokeStyle = 'rgba(0,245,255,0.05)';
        ctx.lineWidth   = 1;
        ctx.setLineDash([6, 10]);
        ctx.beginPath();
        ctx.moveTo(this.W / 2, 0);
        ctx.lineTo(this.W / 2, this.floorY);
        ctx.stroke();
        ctx.setLineDash([]);

        this._renderParticles(ctx);
        this._renderAttacks(ctx, this.playerAttacks);
        this._renderAttacks(ctx, this.enemyAttacks);
        this._renderPowerUps(ctx);
        this._renderCharacter(ctx, this.player, false);
        this._renderCharacter(ctx, this.enemy, true);
        this._renderFloatingTexts(ctx);
        this._renderBuffIcons(ctx);

        ctx.restore();
    }


    _drawMountains(ctx) {
        ctx.fillStyle = 'rgba(20,20,60,0.7)';
        ctx.beginPath();
        ctx.moveTo(0, this.floorY - 60);
        [0,160, 80,80, 160,130, 260,60, 380,110, 500,50, 620,100, 740,70, 860,120, 860,this.floorY - 60]
            .reduce((_, v, i, a) => i % 2 === 0 ? ctx.lineTo(a[i], a[i + 1]) : null);
        ctx.closePath(); ctx.fill();

        ctx.fillStyle = 'rgba(30,30,80,0.6)';
        ctx.beginPath();
        ctx.moveTo(0, this.floorY - 20);
        [0,200, 100,120, 200,160, 320,100, 450,140, 600,90, 720,130, 860,100, 860,this.floorY - 20]
            .reduce((_, v, i, a) => i % 2 === 0 ? ctx.lineTo(a[i], a[i + 1]) : null);
        ctx.closePath(); ctx.fill();
    }

    _drawFloor(ctx) {
        const fg = ctx.createLinearGradient(0, this.floorY, 0, this.H);
        fg.addColorStop(0,   'rgba(0,40,80,0.9)');
        fg.addColorStop(0.3, 'rgba(0,20,50,1)');
        fg.addColorStop(1,   'rgba(0,5,20,1)');
        ctx.fillStyle = fg;
        ctx.fillRect(0, this.floorY, this.W, this.H - this.floorY);

        const glow = ctx.createLinearGradient(0, this.floorY - 3, 0, this.floorY + 3);
        glow.addColorStop(0, 'rgba(0,245,255,0)');
        glow.addColorStop(0.5, 'rgba(0,245,255,0.5)');
        glow.addColorStop(1, 'rgba(0,245,255,0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, this.floorY - 2, this.W, 4);

        ctx.strokeStyle = 'rgba(0,245,255,0.04)';
        ctx.lineWidth = 1;
        for (let x = 0; x < this.W; x += 40) {
            ctx.beginPath(); ctx.moveTo(x, this.floorY); ctx.lineTo(x, this.H); ctx.stroke();
        }
        for (let y = this.floorY; y < this.H; y += 20) {
            ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(this.W, y); ctx.stroke();
        }
    }

    _renderAttacks(ctx, attacks) {
        attacks.forEach(a => {
            if (a.trail.length > 1) {
                ctx.save();
                for (let i = 1; i < a.trail.length; i++) {
                    const alpha = (i / a.trail.length) * 0.5;
                    ctx.globalAlpha = alpha;
                    ctx.strokeStyle = a.color;
                    ctx.lineWidth   = (i / a.trail.length) * a.h * 0.8;
                    ctx.beginPath();
                    ctx.moveTo(a.trail[i - 1].x, a.trail[i - 1].y);
                    ctx.lineTo(a.trail[i].x,     a.trail[i].y);
                    ctx.stroke();
                }
                ctx.restore();
            }

            ctx.shadowColor = a.glowColor;
            ctx.shadowBlur  = 14;
            ctx.fillStyle   = a.color;
            const cy = a.y + a.h / 2;
            ctx.beginPath();
            ctx.ellipse(a.x + a.w / 2, cy, a.w / 2, a.h / 2, 0, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle   = '#ffffff';
            ctx.globalAlpha = 0.6;
            ctx.beginPath();
            ctx.ellipse(a.x + a.w / 2, cy - a.h * 0.1, a.w * 0.2, a.h * 0.2, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.globalAlpha = 1;
            ctx.shadowBlur  = 0;
        });
    }

    _renderParticles(ctx) {
        this.particles.forEach(pt => {
            ctx.globalAlpha = pt.life;
            ctx.fillStyle   = pt.color;
            ctx.shadowColor = pt.color;
            ctx.shadowBlur  = 6;
            ctx.beginPath();
            ctx.arc(pt.x, pt.y, pt.r * pt.life, 0, Math.PI * 2);
            ctx.fill();
        });
        ctx.globalAlpha = 1;
        ctx.shadowBlur  = 0;
    }

    _renderPowerUps(ctx) {
        const COLORS = { health: '#ff4466', speed: '#00f5ff', damage: '#ffd700', shield: '#00ff88' };
        const ICONS  = { health: '❤', speed: '⚡', damage: '💥', shield: '🛡' };

        this.powerUps.forEach(pu => {
            const bob = Math.sin(this.frameCount * 0.08 + pu.bobOffset) * 5;
            const yy  = pu.y + bob;
            const r   = pu.w / 2;
            const col = COLORS[pu.type];

           ctx.globalAlpha = pu.lifetime < 60 ? pu.lifetime / 60 : 1;

            ctx.shadowColor = col;
            ctx.shadowBlur  = 16;
            ctx.strokeStyle = col;
            ctx.lineWidth   = 2;
            ctx.beginPath();
            ctx.arc(pu.x, yy, r, 0, Math.PI * 2);
            ctx.stroke();

            ctx.fillStyle = col + '22';
            ctx.beginPath();
            ctx.arc(pu.x, yy, r, 0, Math.PI * 2);
            ctx.fill();

            ctx.shadowBlur = 0;
            ctx.globalAlpha = ctx.globalAlpha;
            ctx.font        = '14px serif';
            ctx.textAlign   = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(ICONS[pu.type], pu.x, yy);

            ctx.globalAlpha  = 1;
            ctx.textBaseline = 'alphabetic';
        });
    }

    _renderFloatingTexts(ctx) {
        this.floatingTexts.forEach(ft => {
            ctx.globalAlpha = ft.life;
            ctx.font        = 'bold 13px Orbitron, sans-serif';
            ctx.textAlign   = 'center';
            ctx.fillStyle   = ft.color;
            ctx.shadowColor = ft.color;
            ctx.shadowBlur  = 10;
            ctx.fillText(ft.text, ft.x, ft.y);
        });
        ctx.globalAlpha  = 1;
        ctx.shadowBlur   = 0;
        ctx.textBaseline = 'alphabetic';
    }

    _renderBuffIcons(ctx) {
       const p      = this.player;
        const cx     = p.x + p.w / 2;
        const topY   = p.y - 12;
        const buffs  = [];

        if (this.activeBuffs.speedBoost  > 0) buffs.push({ icon: '⚡', col: '#00f5ff' });
        if (this.activeBuffs.damageBoost > 0) buffs.push({ icon: '🔥', col: '#ffd700' });
        if (this.activeBuffs.shield      > 0) buffs.push({ icon: '🛡', col: '#00ff88' });

        buffs.forEach((b, i) => {
            ctx.font      = '12px serif';
            ctx.textAlign = 'center';
            ctx.globalAlpha = 0.9;
            ctx.fillText(b.icon, cx + (i - (buffs.length - 1) / 2) * 16, topY);
        });
        ctx.globalAlpha  = 1;
        ctx.textBaseline = 'alphabetic';
    }


    _renderCharacter(ctx, c, isEnemy) {
        const cx       = c.x + c.w / 2;
        const topY     = c.y;
        const botY     = c.y + c.h;
        const baseColor   = isEnemy ? (c.berserkMode ? '#8b0000' : '#c0392b') : '#2980b9';
        const accentColor = isEnemy ? (c.berserkMode ? '#ff4400' : '#ff6b6b') : (this.activeBuffs.damageBoost ? '#ffd700' : '#00f5ff');
        const skinColor   = isEnemy ? '#c0a080' : '#f0c890';

        const flashAlpha = c.hitFlash > 0 ? (c.hitFlash / 10) * 0.7 : 0;

        if (!isEnemy && this.activeBuffs.shield > 0) {
            ctx.save();
            ctx.globalAlpha = 0.3 + 0.2 * Math.sin(this.frameCount * 0.2);
            ctx.strokeStyle = '#00ff88';
            ctx.lineWidth   = 3;
            ctx.shadowColor = '#00ff88';
            ctx.shadowBlur  = 20;
            ctx.beginPath();
            ctx.ellipse(cx, c.y + c.h / 2, c.w * 0.7, c.h * 0.6, 0, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        }

        if (isEnemy && c.berserkMode) {
            ctx.save();
            ctx.globalAlpha = 0.25 + 0.15 * Math.sin(this.frameCount * 0.3);
            ctx.strokeStyle = '#ff4400';
            ctx.lineWidth   = 2;
            ctx.shadowColor = '#ff4400';
            ctx.shadowBlur  = 25;
            ctx.beginPath();
            ctx.ellipse(cx, c.y + c.h / 2, c.w * 0.65, c.h * 0.55, 0, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        }

        if (!isEnemy && this.player.special) {
            ctx.shadowColor = '#a78bfa';
            ctx.shadowBlur  = 30;
        }

        ctx.save();
        if (!c.facingRight) {
            ctx.translate(c.x + c.w, 0);
            ctx.scale(-1, 1);
            ctx.translate(-c.x, 0);
        }

        const legSwing = Math.sin(this.frameCount * 0.18 + c.walkFrame) * (c.onGround ? 8 : 0);

        if (c.onGround) {
            ctx.globalAlpha = 0.3;
            ctx.fillStyle   = 'rgba(0,0,0,0.6)';
            ctx.beginPath();
            ctx.ellipse(cx, botY + 2, c.w * 0.45, 5, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.globalAlpha = 1;
        }

        const legColor = isEnemy ? '#8b1a1a' : '#1a3a6e';
        ctx.fillStyle = legColor;
        this._roundRect(ctx, cx - 13, botY - 22 + legSwing, 10, 22, 3);
        ctx.fillStyle = legColor;
        this._roundRect(ctx, cx + 3,  botY - 22 - legSwing, 10, 22, 3);

        ctx.fillStyle = isEnemy ? '#500' : '#123';
        this._roundRect(ctx, cx - 14, botY - 8 + legSwing, 12, 10, 2);
        this._roundRect(ctx, cx + 2,  botY - 8 - legSwing, 12, 10, 2);

        const torsoTop = topY + 22;
        const torsoH   = 26;
        ctx.fillStyle = baseColor;
        this._roundRect(ctx, cx - c.w * 0.38, torsoTop, c.w * 0.76, torsoH, 5);

        const armourGrad = ctx.createLinearGradient(cx, torsoTop, cx, torsoTop + torsoH);
        armourGrad.addColorStop(0, isEnemy ? (c.berserkMode ? '#cc2200' : '#cc4444') : '#3a8ac4');
        armourGrad.addColorStop(1, isEnemy ? (c.berserkMode ? '#660000' : '#882222') : '#1a5a8a');
        ctx.fillStyle = armourGrad;
        this._roundRect(ctx, cx - c.w * 0.28, torsoTop + 2, c.w * 0.56, torsoH - 4, 4);

        ctx.fillStyle   = accentColor;
        ctx.globalAlpha = 0.5;
        this._roundRect(ctx, cx - 3, torsoTop + 4, 6, torsoH - 8, 3);
        ctx.globalAlpha = 1;

        const armY    = torsoTop + 4;
        const armSwing = Math.sin(this.frameCount * 0.18) * 5;
        ctx.fillStyle = isEnemy ? '#993333' : '#1f6699';
        this._roundRect(ctx, cx + c.w * 0.3, armY + armSwing, 9, 20, 4);
        ctx.fillStyle = isEnemy ? '#bb4444' : '#2980b9';
        this._roundRect(ctx, cx - c.w * 0.39, armY - armSwing, 9, 22, 4);
        ctx.fillStyle = '#222';
        this._roundRect(ctx, cx - c.w * 0.4, armY + 16 - armSwing, 11, 8, 3);
        ctx.fillStyle = '#111';
        this._roundRect(ctx, cx - c.w * 0.42, armY + 14 - armSwing, 20, 7, 2);
        ctx.fillStyle   = accentColor;
        ctx.globalAlpha = 0.7;
        this._roundRect(ctx, cx - c.w * 0.54, armY + 15 - armSwing, 14, 5, 1);
        ctx.globalAlpha = 1;

        if (!isEnemy && this.player.attackCooldown > 0) {
            const pct = 1 - this.player.attackCooldown / 18;
            ctx.fillStyle = `rgba(0,245,255,${pct})`;
            ctx.beginPath();
            ctx.arc(cx - c.w * 0.54, armY + 17 - armSwing, 3, 0, Math.PI * 2 * pct);
            ctx.fill();
        }

        ctx.fillStyle = skinColor;
        this._roundRect(ctx, cx - 5, torsoTop - 6, 10, 10, 2);

        const headR = 13;
        const headY = topY + headR + 3;
        ctx.fillStyle = skinColor;
        ctx.beginPath();
        ctx.arc(cx, headY, headR, 0, Math.PI * 2);
        ctx.fill();

        const headGrad = ctx.createRadialGradient(cx - 3, headY - 4, 1, cx, headY, headR);
        headGrad.addColorStop(0, 'rgba(255,255,255,0.25)');
        headGrad.addColorStop(1, 'rgba(0,0,0,0.1)');
        ctx.fillStyle = headGrad;
        ctx.beginPath();
        ctx.arc(cx, headY, headR, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = isEnemy ? (c.berserkMode ? '#3b0000' : '#600') : '#123456';
        ctx.beginPath();
        ctx.arc(cx, headY - 1, headR, Math.PI, 0);
        ctx.fill();

        ctx.fillStyle   = accentColor;
        ctx.globalAlpha = 0.85;
        this._roundRect(ctx, cx - headR * 0.65, headY - 4, headR * 1.3, 6, 3);
        ctx.globalAlpha = 1;

        ctx.fillStyle = 'rgba(255,255,255,0.4)';
        this._roundRect(ctx, cx - headR * 0.4, headY - 3, headR * 0.6, 2, 1);

        ctx.fillStyle   = c.berserkMode ? '#ff2200' : accentColor;
        ctx.shadowColor = c.berserkMode ? '#ff2200' : accentColor;
        ctx.shadowBlur  = 8;
        ctx.beginPath();
        ctx.arc(cx + 4, headY - 1, 2.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.shadowBlur = 0;

        if (flashAlpha > 0) {
            ctx.globalAlpha = flashAlpha;
            ctx.fillStyle   = '#ffffff';
            this._roundRect(ctx, c.x, c.y, c.w, c.h, 4);
            ctx.globalAlpha = 1;
        }

        ctx.restore();
        ctx.shadowBlur = 0;
    }


    _roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.roundRect(x, y, w, h, r);
        ctx.fill();
    }

    _drawRoundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.roundRect(x, y, w, h, r);
    }

  

    _updateUI() {
        const ld = document.getElementById('livesDisplay');
        const ed = document.getElementById('enemyLivesDisplay');
        if (ld) ld.textContent = '❤️ '.repeat(Math.max(0, this.lives)).trim();
        if (ed) ed.textContent = '💀 '.repeat(Math.max(0, this.enemyLives)).trim();

        const sd = document.getElementById('scoreDisplay');
        if (sd) sd.textContent = this.score;

        const hsd = document.getElementById('hiScoreDisplay');
        if (hsd) hsd.textContent = Math.max(this.score, this.hiScore);

        const rd = document.getElementById('roundDisplay');
        if (rd) rd.textContent = this.round;

        const pl = document.getElementById('playerLevel');
        if (pl) pl.textContent = this.playerLevel;
        const el = document.getElementById('enemyLevel');
        if (el) el.textContent = this.enemyLevel;

        const pBar = document.getElementById('playerHealthBar');
        const eBar = document.getElementById('enemyHealthBar');
        if (pBar) pBar.style.width = Math.max(0, this.player.health) + '%';
        if (eBar) eBar.style.width = Math.max(0, this.enemy.health)  + '%';

        const xpBar = document.getElementById('playerXpBar');
        if (xpBar) xpBar.style.width = (this.playerXp / this.playerXpNeeded * 100) + '%';

        const spBar = document.getElementById('specialBar');
        if (spBar) {
            spBar.style.width = this.specialCharge + '%';
            spBar.classList.toggle('full', this.specialCharge >= 100);
        }

        const ebBar = document.getElementById('enemySpecialBar');
        if (ebBar) ebBar.style.width = this.enemyBerserkCharge + '%';
    }



    gameLoop() {
        this.update();
        this.render();
        requestAnimationFrame(() => this.gameLoop());
    }

    start() {
        this.gameLoop();
    }
}


document.addEventListener('DOMContentLoaded', () => {
    const game = new VectorGame();
    window._gameInstance = game; // Expose instance so the meme overlay buttons can reach it
    game.start();
});