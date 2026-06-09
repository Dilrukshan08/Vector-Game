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
    <title>Vector Heart Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/game.css">
</head>
<body>
    <div class="game-wrapper">

        <div class="game-header">
            <a href="dashboard.php" class="btn-back">← Dashboard</a>
            <div class="game-title">Vector Heart Battle</div>
            <div class="header-right">
                <div class="hiscore-box">BEST: <span id="hiScoreDisplay">0</span></div>
                <div class="score-box">Score: <span id="scoreDisplay">0</span></div>
            </div>
        </div>

        <div class="hud-bar">
            <div class="fighter-hud">
                <div class="fighter-top-row">
                    <span class="fighter-name">You</span>
                    <span class="level-badge">LVL <span id="playerLevel">1</span></span>
                </div>
                <div class="health-track">
                    <div class="health-fill player" id="playerHealthBar" style="width:100%"></div>
                </div>
                <div class="xp-track">
                    <div class="xp-fill" id="playerXpBar" style="width:0%"></div>
                </div>
                <div class="special-track">
                    <div class="special-fill" id="specialBar" style="width:0%"></div>
                    <span class="special-label">SPECIAL</span>
                </div>
                <div class="lives-row" id="livesDisplay">❤️ ❤️ ❤️</div>
            </div>

            <div class="center-hud">
                <div class="vs-badge">VS</div>
                <div class="round-badge">ROUND <span id="roundDisplay">1</span></div>
                <div class="timer-box" id="timerDisplay">60</div>
            </div>

            <div class="fighter-hud enemy">
                <div class="fighter-top-row">
                    <span class="level-badge enemy-lvl">LVL <span id="enemyLevel">1</span></span>
                    <span class="fighter-name">Enemy Bot</span>
                </div>
                <div class="health-track">
                    <div class="health-fill enemy" id="enemyHealthBar" style="width:100%"></div>
                </div>
                <div class="xp-track enemy-xp">
                    <div class="xp-fill enemy-xp-fill" id="enemyXpBar" style="width:0%"></div>
                </div>
                <div class="special-track">
                    <div class="special-fill enemy-special" id="enemySpecialBar" style="width:0%"></div>
                    <span class="special-label">BERSERK</span>
                </div>
                <div class="lives-row" id="enemyLivesDisplay">💀 💀 💀</div>
            </div>
        </div>

        <div id="comboDisplay" class="combo-display hidden">
            <span class="combo-count" id="comboCount">x2</span>
            <span class="combo-label">COMBO!</span>
        </div>

        <canvas id="gameCanvas" width="860" height="480"></canvas>

        <div class="controls-bar">
            <div class="key-hint"><span class="key">← →</span> Move</div>
            <div class="key-hint"><span class="key">↑ / W</span> Jump</div>
            <div class="key-hint"><span class="key">SPACE</span> Attack</div>
            <div class="key-hint"><span class="key">S</span> Special <span class="key-sub">(when charged)</span></div>
            <div class="key-hint"><span class="key">R</span> Restart</div>
        </div>

    </div>

    <div id="achievementToast" class="achievement-toast hidden">
        <div class="achievement-icon" id="toastIcon">🏆</div>
        <div class="achievement-text">
            <div class="achievement-title" id="toastTitle">Achievement!</div>
            <div class="achievement-sub" id="toastSub">First Blood</div>
        </div>
    </div>

    <div id="streakBanner" class="streak-banner hidden">
        <span id="streakText">DOUBLE KILL!</span>
    </div>

    <div id="roundAnnounce" class="round-announce hidden">
        <div class="round-announce-inner">
            <div class="round-announce-label">ROUND</div>
            <div class="round-announce-num" id="roundAnnounceNum">1</div>
            <div class="round-announce-sub" id="roundAnnounceSub">FIGHT!</div>
        </div>
    </div>

    <div id="puzzleModal" class="puzzle-overlay">
        <div class="puzzle-panel">
            <h2>⚡ Last Chance!</h2>
            <p>Solve the puzzle — earn an extra life</p>
            <img id="puzzleImage" src="" alt="Puzzle">
            <input type="number" id="puzzleAnswer" placeholder="? ? ?">
            <button id="submitPuzzle">Submit Answer</button>
        </div>
    </div>


    <div id="memeOverlay" class="meme-overlay">
        <div class="meme-panel">

            <div class="meme-header">
                <span class="meme-header-label">GAME OVER</span>
                <div class="meme-stats">
                    <span>Score: <strong id="memeScore">0</strong></span>
                    <span>Rounds: <strong id="memeRounds">0</strong></span>
                    <span>Kills: <strong id="memeKills">0</strong></span>
                </div>
            </div>

            <div id="memeLoading" class="meme-loading">
                <div class="meme-spinner"></div>
                <p>Loading meme...</p>
            </div>

            <img id="memeImg" src="" alt="Meme" style="display:none;">

            <p id="memeTitle" class="meme-title"></p>

            <div class="meme-actions">
                <button class="meme-btn meme-btn-secondary" id="memeReloadBtn">New Meme 🔄</button>
                <button class="meme-btn" id="memePlayAgainBtn">Play Again ▶</button>
            </div>

        </div>
    </div>

    <script src="../js/api.js"></script>
    <script src="../js/game.js"></script>

    <script>
        // Wire up the meme overlay buttons after the DOM is ready.
        // These are kept here (not in game.js) to maintain separation of concerns:
        // game.js owns game logic; this block owns page-level navigation.
        document.addEventListener('DOMContentLoaded', () => {

            // "Play Again" reloads the page to restart the game
            document.getElementById('memePlayAgainBtn').addEventListener('click', () => {
                window.location.reload();
            });

            // "New Meme" fetches another meme without restarting
            document.getElementById('memeReloadBtn').addEventListener('click', async () => {
                const imgEl = document.getElementById('memeImg');
                // Remove zoom class so the animation replays on the new image
                imgEl.classList.remove('meme-zoom-in');
                // Access the running game instance via the global reference set in game.js
                if (window._gameInstance) {
                    await window._gameInstance._fetchMeme();
                }
            });
        });
    </script>
</body>
</html>