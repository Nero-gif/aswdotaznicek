document.addEventListener('DOMContentLoaded', () => {
    // 1. Počítadlo znaků u textových polí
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

    // 2. Zobrazování textového pole u možností „Jiné (uveďte)“
    const otherTriggers = document.querySelectorAll('[data-other-trigger]');
    otherTriggers.forEach((trigger) => {
        const targetId = trigger.getAttribute('data-other-trigger');
        const targetInput = targetId ? document.getElementById(targetId) : null;
        if (!targetInput) {
            return;
        }

        const groupName = trigger.getAttribute('name');
        const syncOtherInput = (shouldFocus = false) => {
            const isChecked = trigger.checked;
            targetInput.hidden = !isChecked;
            targetInput.disabled = !isChecked;
            if (isChecked && shouldFocus) {
                targetInput.focus();
            }
        };

        if (trigger.type === 'radio' && groupName) {
            document.querySelectorAll(`input[type="radio"][name="${CSS.escape(groupName)}"]`).forEach((radio) => {
                radio.addEventListener('change', () => syncOtherInput(radio === trigger));
            });
        } else {
            trigger.addEventListener('change', () => syncOtherInput(true));
        }

        syncOtherInput(false);
    });

    // 3. Omezení maximálního počtu zaškrtnutých možností u checkbox skupin
    const limitedGroups = document.querySelectorAll('[data-max-selections]');
    limitedGroups.forEach((group) => {
        const max = parseInt(group.getAttribute('data-max-selections') || '0', 10);
        if (!max) {
            return;
        }

        const checkboxes = Array.from(group.querySelectorAll('input[type="checkbox"]'));
        const card = group.closest('.question-card');
        const hint = card ? card.querySelector('.selection-hint') : null;
        const countEl = hint ? hint.querySelector('.selection-count') : null;

        const updateSelectionState = () => {
            const checkedCount = checkboxes.filter((cb) => cb.checked).length;
            if (countEl) {
                countEl.textContent = String(checkedCount);
            }
            if (hint) {
                hint.classList.toggle('is-limit', checkedCount >= max);
            }

            checkboxes.forEach((cb) => {
                if (!cb.checked) {
                    cb.disabled = checkedCount >= max;
                } else {
                    cb.disabled = false;
                }
            });
        };

        checkboxes.forEach((cb) => {
            cb.addEventListener('change', updateSelectionState);
        });
        updateSelectionState();
    });

    // 4. Podmíněné přeskočení otázek č. 5 a 6 při volbě „Ne“ v otázce č. 4
    const skippableCards = document.querySelectorAll('[data-skip-question]');
    if (skippableCards.length > 0) {
        const updateSkippedQuestions = () => {
            skippableCards.forEach((card) => {
                const sourceName = card.getAttribute('data-skip-question');
                const expectedVal = card.getAttribute('data-skip-equals');
                if (!sourceName || expectedVal === null) {
                    return;
                }

                const selected = document.querySelector(`input[name="${CSS.escape(sourceName)}"]:checked`);
                const shouldSkip = selected !== null && selected.value === expectedVal;

                card.classList.toggle('is-skipped', shouldSkip);
                const notice = card.querySelector('.skip-notice');
                const body = card.querySelector('.question-body');
                if (notice) {
                    notice.hidden = !shouldSkip;
                }
                if (body) {
                    body.hidden = shouldSkip;
                    body.disabled = shouldSkip;
                }
            });
        };

        const watchedNames = new Set(
            Array.from(skippableCards).map((c) => c.getAttribute('data-skip-question')).filter(Boolean)
        );
        watchedNames.forEach((name) => {
            document.querySelectorAll(`input[name="${CSS.escape(name)}"]`).forEach((input) => {
                input.addEventListener('change', updateSkippedQuestions);
            });
        });
        updateSkippedQuestions();
    }

    // 5. Po odeslání s chybou plynule posune na první chybnou otázku
    const firstError = document.querySelector('.question-card.has-error');
    if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
