function toggleMobileMenu() {
    const nav = document.getElementById('navLinks');
    const icon = document.querySelector('.mobile-toggle i');
    nav.classList.toggle('open');
    icon.className = nav.classList.contains('open') ? 'fas fa-times' : 'fas fa-bars';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.remove(), 300);
    }
}

function validateRegistration(event) {
    const name = document.getElementById('name')?.value.trim();
    const email = document.getElementById('email')?.value.trim();
    const phone = document.getElementById('phone')?.value.trim();
    
    let errors = [];
    
    if (name && name.length < 3) {
        errors.push('Name must be at least 3 characters');
    }
    
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push('Invalid email format');
    }
    
    if (phone && !/^[\+0-9\s\-\(\)]{10,}$/.test(phone)) {
        errors.push('Invalid phone number');
    }
    
    if (errors.length > 0) {
        alert(errors.join('\n'));
        return false;
    }
    return true;
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});

// Close modals with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.classList.remove('active');
        });
    }
});