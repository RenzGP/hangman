// Keyboard support and entrance animations for the game screen.

document.addEventListener('DOMContentLoaded', () => {

    const keyboard = document.getElementById('keyboard');

    // Stagger the reveal animation on letter cells already shown (e.g. after a correct guess reloads the page).
    document.querySelectorAll('.letter-cell.revealed').forEach((cell, i) => {
        cell.querySelector('.letter-char').style.transitionDelay = `${i * 40}ms`;
    });

    if (!keyboard) return;

    document.addEventListener('keydown', (e) => {
        // Prevent spacebar scroll while the keyboard is active.
        if (e.key === ' ') {
            e.preventDefault();
            return;
        }

        const letter = e.key.toLowerCase();
        if (!/^[a-z]$/.test(letter)) return;

        const btn = keyboard.querySelector(`button[data-letter="${letter}"]`);
        if (!btn || btn.disabled) return;

        btn.style.transform = 'scale(0.9)';
        setTimeout(() => btn.style.transform = '', 120);
        btn.closest('form').submit();
    });

});