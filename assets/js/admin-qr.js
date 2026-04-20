(() => {
    const root = document.querySelector('[data-admin-qr]');
    if (!root) {
        return;
    }

    const linkInput = root.querySelector('[data-static-qr-link]');
    const copyButton = root.querySelector('[data-copy-static-link]');
    const feedback = root.querySelector('[data-copy-feedback]');

    function setFeedback(message, isError = false) {
        if (!(feedback instanceof HTMLElement)) {
            return;
        }

        feedback.textContent = message;
        feedback.classList.toggle('text-danger', isError);
        feedback.classList.toggle('text-success', !isError && message !== '');
    }

    async function copyLink() {
        if (!(linkInput instanceof HTMLInputElement)) {
            return;
        }

        const text = linkInput.value.trim();
        if (text === '') {
            setFeedback('QR link is empty.', true);
            return;
        }

        try {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                await navigator.clipboard.writeText(text);
            } else {
                linkInput.focus();
                linkInput.select();
                document.execCommand('copy');
                linkInput.setSelectionRange(text.length, text.length);
            }

            setFeedback('Static link copied.');
        } catch {
            setFeedback('Unable to copy link. Please copy manually.', true);
        }
    }

    if (copyButton instanceof HTMLButtonElement) {
        copyButton.addEventListener('click', () => {
            void copyLink();
        });
    }
})();
