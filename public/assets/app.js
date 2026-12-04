document.addEventListener('DOMContentLoaded', () => {
    // Počítadlo znaků u textových polí
    const inputsWithCounter = document.querySelectorAll('[data-char-counter]');

    inputsWithCounter.forEach((field) => {
        const counterId = field.getAttribute('data-char-counter');
        const counterEl = counterId ? document.getElementById(counterId) : null;
        if (!counterEl) {
            return;
        }

        const maxLen = field.getAttribute('maxlength') || '';
        const updateCounter = () => {
            const len = field.value.length;
            counterEl.textContent = maxLen ? `${len} / ${maxLen}` : `${len}`;
        };

        field.addEventListener('input', updateCounter);
        updateCounter();
    });

    // Po odeslání s chybou plynule posune na první chybnou otázku
    const firstError = document.querySelector('.question-card.has-error');
    if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
