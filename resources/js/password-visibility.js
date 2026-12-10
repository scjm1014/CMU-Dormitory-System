for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const fieldLabel = input.labels[0].textContent.trim();

    button.hidden = false;
    button.setAttribute('aria-label', `Show ${fieldLabel.toLowerCase()}`);

    button.addEventListener('click', () => {
        const showPassword = input.type === 'password';
        const action = showPassword ? 'Hide' : 'Show';

        input.type = showPassword ? 'text' : 'password';
        button.textContent = action;
        button.setAttribute('aria-label', `${action} ${fieldLabel.toLowerCase()}`);
    });
}
