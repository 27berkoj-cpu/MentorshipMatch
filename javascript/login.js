// Initialize login and sign-up behavior after the page has finished loading.
document.addEventListener('DOMContentLoaded', () => {
    // Elements that control the shared flip state between both forms.
    const flipCheckboxes = document.querySelectorAll('.sync-checkbox');
    const roles = document.querySelectorAll('input[name="role"]');
    let isSignUp = false;

    // Keep both role cards on the same side of the login/sign-up card.
    const syncFlipState = () => {
        flipCheckboxes.forEach(checkbox => {
            checkbox.checked = isSignUp;
        });
    };

    // Keep each form/card checkbox synchronized with the selected mode.
    flipCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', () => {
            isSignUp = checkbox.checked;
            syncFlipState();
        });
    });

    // Selecting a role should also refresh the synchronized flip state.
    roles.forEach(role => {
        role.addEventListener('change', syncFlipState);
    });

    // Toggle password visibility and keep the control's accessibility state in sync.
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

    // Read the requested role, mode, and error from the page URL.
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

    // Restore a valid role selection supplied in the URL.
    if (role === 'mentor' || role === 'student' || role === 'admin') { // Check if the role is valid
        document.getElementById(role).checked = true;
    }

    // Open the sign-up side when the URL requests sign-up mode.
    if (mode === 'signup') {
        isSignUp = true;
        syncFlipState();
    }

    // Display a matching error message, then hide it and remove the error parameter.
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
