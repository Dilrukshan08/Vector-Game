
const API = {
    async getHeartPuzzle() {
        try {
            const response = await fetch('../php/heart_api.php');
            if (!response.ok) throw new Error('Failed to fetch puzzle');
            return await response.json();
        } catch (error) {
            console.error('Heart API Error:', error);
            throw error;
        }
    },

    async saveScore(score) {
        try {
            const response = await fetch('../php/save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ score })
            });
            if (!response.ok) throw new Error('Failed to save score');
            return await response.json();
        } catch (error) {
            console.error('Save Score Error:', error);
            throw error;
        }
    }
};
