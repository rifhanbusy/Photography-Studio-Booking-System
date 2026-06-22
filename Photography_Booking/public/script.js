document.addEventListener("DOMContentLoaded", function() {

    // --- 1. Password Matching Validation ---
    // Look for either a 'new_password' (Profile) or 'password' (Register) input
    const passwordInput = document.querySelector('input[name="new_password"], input[name="password"]');
    const confirmInput = document.querySelector('input[name="confirm_password"]');

    if (passwordInput && confirmInput) {
        
        // Real-time visual feedback while typing
        confirmInput.addEventListener('input', function() {
            if (confirmInput.value === '') {
                confirmInput.style.border = '1px solid #ccc';
                confirmInput.style.backgroundColor = '#fff';
            } else if (passwordInput.value !== confirmInput.value) {
                confirmInput.style.border = '2px solid red';
                confirmInput.style.backgroundColor = '#fff3f3';
            } else {
                confirmInput.style.border = '2px solid green';
                confirmInput.style.backgroundColor = '#f3fff3';
            }
        });

        // Prevent form submission if passwords mismatch
        const form = confirmInput.closest('form'); // Automatically finds the parent form
        if (form) {
            form.addEventListener('submit', function(e) {
                if (passwordInput.value !== confirmInput.value) {
                    e.preventDefault(); // Stops the page from reloading/sending to PHP
                    alert("Your passwords do not match. Please fix them before submitting.");
                    confirmInput.focus(); // Puts the cursor back in the box
                }
            });
        }
    }

    // --- 2. Prevent Past Dates on Admin Schedule Form ---
    const dateInput = document.querySelector('input[name="available_date"]');
    if (dateInput) {
        const today = new Date();
        const dd = String(today.getDate()).padStart(2, '0');
        const mm = String(today.getMonth() + 1).padStart(2, '0'); // January is 0
        const yyyy = today.getFullYear();

        const formattedToday = yyyy + '-' + mm + '-' + dd;
        
        // Block out past dates in the calendar picker
        dateInput.setAttribute('min', formattedToday);
    }
});