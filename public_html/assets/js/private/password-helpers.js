// Helper functions for password management
function checkPasswordMatch() {
    const newPassword = document.getElementById('newPassword')?.value || '';
    const confirmPassword = document.getElementById('confirmPassword')?.value || '';
    const messageDiv = document.getElementById('passwordMatchMessage');

    if (!messageDiv) return;

    if (confirmPassword.length === 0) {
        messageDiv.innerHTML = '';
        return;
    }

    if (newPassword === confirmPassword) {
        messageDiv.innerHTML = '<span class="text-green-600 flex items-center"><i class="fas fa-check mr-1"></i>Password cocok</span>';
    } else {
        messageDiv.innerHTML = '<span class="text-red-600 flex items-center"><i class="fas fa-times mr-1"></i>Password tidak cocok</span>';
    }
}

function checkPasswordStrength(password) {
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
    };

    // Update requirement indicators
    Object.keys(requirements).forEach(req => {
        const element = document.getElementById('req-' + req);
        if (!element) return;

        const icon = element.querySelector('i');
        if (!icon) return;

        if (requirements[req]) {
            icon.classList.remove('fa-times', 'text-red-500');
            icon.classList.add('fa-check', 'text-green-500');
        } else {
            icon.classList.remove('fa-check', 'text-green-500');
            icon.classList.add('fa-times', 'text-red-500');
        }
    });

    // Calculate strength
    const passedReqs = Object.values(requirements).filter(Boolean).length;
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');

    if (!strengthBar || !strengthText) return;

    let width, color, text;

    switch (passedReqs) {
        case 0:
        case 1:
            width = '20%';
            color = 'bg-red-500';
            text = 'Sangat Lemah';
            break;
        case 2:
            width = '40%';
            color = 'bg-orange-500';
            text = 'Lemah';
            break;
        case 3:
            width = '60%';
            color = 'bg-yellow-500';
            text = 'Sedang';
            break;
        case 4:
            width = '80%';
            color = 'bg-blue-500';
            text = 'Kuat';
            break;
        case 5:
            width = '100%';
            color = 'bg-green-500';
            text = 'Sangat Kuat';
            break;
        default:
            width = '0%';
            color = 'bg-gray-500';
            text = 'Lemah';
    }

    strengthBar.style.width = width;
    strengthBar.className = `h-2 rounded-full transition-all duration-300 ${color}`;
    strengthText.textContent = text;
}

function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(inputId + '-icon');

    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
