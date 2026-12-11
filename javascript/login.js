document.addEventListener('DOMContentLoaded', () => {
    const flipCheckboxes = document.querySelectorAll('.sync-checkbox');
    const roles = document.querySelectorAll('input[name="role"]');
    let isSignUp = false;

    // Keep both role cards on the same side of the login/sign-up card.
    const syncFlipState = () => {
        flipCheckboxes.forEach(checkbox => {
            checkbox.checked = isSignUp;
        });
    };

    flipCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', () => {
            isSignUp = checkbox.checked;
            syncFlipState();
        });
    });

    roles.forEach(role => {
        role.addEventListener('change', syncFlipState);
    });

    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', () => {
            const passwordInput = button.previousElementSibling;
            const isHidden = passwordInput.type === 'password';

            passwordInput.type = isHidden ? 'text' : 'password';
            button.textContent = isHidden ? 'Hide' : 'Show';
            button.setAttribute('aria-pressed', String(isHidden));
            button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    });

    const params = new URLSearchParams(window.location.search);
    const role = params.get('role');
    const mode = params.get('mode');
    const errorMessages = { //Error message for their respective expected errors
        invalid_request: 'Please choose a valid account type and try again.',
        invalid_email: 'Enter a valid email address.',
        invalid_signup: 'Complete all required fields and choose a valid email and password.',
        invalid_career: 'Please enter your current career',
        email_exists: 'An account with that email already exists.',
        account_error: 'We could not process your account. Please try again.',
        invalid_credentials: 'The email or password is incorrect.',
        invalid_role: 'Please select a role to login' //unlike this error will be utilized but it is a good precaution
    };

    if (role === 'mentor' || role === 'student' || role === 'admin') { // Check if the role is valid
        document.getElementById(role).checked = true;
    }
    if (mode === 'signup') {
        isSignUp = true;
        syncFlipState();
    }
    const errorMessage = errorMessages[params.get('error')];
    if (errorMessage) {
        const message = document.getElementById('auth-message');
        if (message) {
            message.textContent = errorMessage;
            message.hidden = false;
            window.setTimeout(() => {
                message.hidden = true;
            }, 8000);
        }
        params.delete('error');
        const query = params.toString();
        window.history.replaceState(
            null,
            '',
            `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`
        );
    }
});
