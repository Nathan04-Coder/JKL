// Show/hide add admin form
document.addEventListener('DOMContentLoaded', function() {
    // Add admin form functionality
    document.getElementById('showAddFormBtn').addEventListener('click', function() {
        document.getElementById('addAdminForm').style.display = 'block';
    });
    
    document.getElementById('cancelAddBtn').addEventListener('click', function() {
        document.getElementById('addAdminForm').style.display = 'none';
    });
    
    // Edit admin modal functionality
    const modal = document.getElementById('editAdminModal');
    const closeButtons = document.getElementsByClassName('close');
    const closeModalButtons = document.getElementsByClassName('close-modal');
    
    // Close modal when clicking X
    for (let i = 0; i < closeButtons.length; i++) {
        closeButtons[i].addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }
    
    // Close modal when clicking Cancel button
    for (let i = 0; i < closeModalButtons.length; i++) {
        closeModalButtons[i].addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }
    
    // Close modal when clicking outside of it
    window.addEventListener('click', function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
});

// Function to open edit modal with admin data
function editAdmin(adminId, adminName, adminEmail) {
    document.getElementById('edit_admin_id').value = adminId;
    document.getElementById('edit_name').value = adminName;
    document.getElementById('edit_email').value = adminEmail;
    document.getElementById('edit_password').value = ''; // Clear password field
    
    document.getElementById('editAdminModal').style.display = 'block';
}