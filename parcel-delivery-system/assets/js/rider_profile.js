/**
 * Rider > Profile page: submits the profile form via AJAX so the
 * rider isn't kicked back to a full page reload after saving.
 */

const profileForm = document.getElementById('profileForm');

if (profileForm) {
    profileForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(profileForm);
        formData.append('csrf_token', CSRF_TOKEN);

        const btn = document.getElementById('profileSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Saving...';

        const result = await apiPostForm(APP_BASE_URL + '/api/update_profile.php', formData);

        btn.disabled = false;
        btn.textContent = 'Save Changes';

        if (result.success) {
            showToast(result.message, 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(result.message || 'Failed to update profile.', 'error');
        }
    });
}
