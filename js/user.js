document.addEventListener('DOMContentLoaded', function() {
    console.log('user.js loaded');
    
    // Function to show/hide the add admin form
    const addFormBtn = document.getElementById('showAddFormBtn');
    const addForm = document.getElementById('addAdminForm');
    const cancelAddBtn = document.getElementById('cancelAddBtn');
    
    if (addFormBtn && addForm && cancelAddBtn) {
        addForm.style.display = 'none';
        
        addFormBtn.addEventListener('click', function() {
            addForm.style.display = 'block';
        });
        
        cancelAddBtn.addEventListener('click', function() {
            addForm.style.display = 'none';
        });
    }
    
    // Tab functionality
    // Default to admin tab
    const adminTab = document.getElementById('admin-tab');
    const customerTab = document.getElementById('customer-tab');
    if (adminTab && customerTab) {
        adminTab.classList.add('active');
        customerTab.classList.remove('active');
    }

    // Close button functionality
    const closeButtons = document.getElementsByClassName('close');
    for (let i = 0; i < closeButtons.length; i++) {
        closeButtons[i].addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) modal.style.display = 'none';
        });
    }
    
    const closeModalButtons = document.getElementsByClassName('close-modal');
    for (let i = 0; i < closeModalButtons.length; i++) {
        closeModalButtons[i].addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) modal.style.display = 'none';
        });
    }
});

// Tab switching function
function openTab(tabId) {
    // Hide all tabs
    const tabContents = document.getElementsByClassName('tab-content');
    for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].classList.remove('active');
    }
    
    // Remove active class from all buttons
    const tabButtons = document.getElementsByClassName('tab-button');
    for (let i = 0; i < tabButtons.length; i++) {
        tabButtons[i].classList.remove('active');
    }
    
    // Show the selected tab
    const tab = document.getElementById(tabId);
    if (tab) tab.classList.add('active');
    
    // Add active class to clicked button
    if (event.currentTarget) event.currentTarget.classList.add('active');
}

// Admin edit modal functionality
function editAdmin(id, fname, lname, email, phone, address) {
    console.log('editAdmin called with:', { id, fname, lname, email, phone, address });
    
    const fields = {
        'edit_admin_id': id,
        'edit_fname': fname,
        'edit_lname': lname,
        'edit_email': email,
        'edit_phone': phone,
        'edit_address': address,
        'edit_password': ''
    };
    
    for (const [fieldId, value] of Object.entries(fields)) {
        const element = document.getElementById(fieldId);
        if (element) {
            element.value = value || '';
        } else {
            console.error(`Element with ID ${fieldId} not found`);
        }
    }
    
    const modal = document.getElementById('editAdminModal');
    if (modal) {
        modal.style.display = 'block';
    } else {
        console.error('Edit modal not found');
    }
}

// Close modals when clicking outside the modal
window.addEventListener('click', function(event) {
    const adminModal = document.getElementById('editAdminModal');
    
    if (event.target === adminModal) {
        adminModal.style.display = 'none';
    }
});