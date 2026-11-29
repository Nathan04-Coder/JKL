document.addEventListener('DOMContentLoaded', function() {
    // Modal functionality
    const modal = document.getElementById("appointmentModal");
    const closeBtn = document.querySelector(".close");
    
    // View buttons
    document.querySelectorAll('.btn-view').forEach(button => {
        button.addEventListener('click', function() {
            // Populate modal with data
            document.querySelector('.modal-body').innerHTML = `
                <div class="customer-info">
                    <label>Customer:</label>
                    <span>${this.dataset.name}</span>
                </div>
                <div class="customer-info">
                    <label>Email:</label>
                    <span>${this.dataset.email}</span>
                </div>
                <div class="customer-info">
                    <label>Phone:</label>
                    <span>${this.dataset.phone}</span>
                </div>
                <div class="customer-info">
                    <label>Address:</label>
                    <span>${this.dataset.address}</span>
                </div>
                <div class="customer-info">
                    <label>Description:</label>
                    <p>${this.dataset.desc}</p>
                </div>
            `;
            
            // Show modal
            modal.style.display = "block";
        });
    });
    
    // Close modal
    closeBtn.onclick = function() {
        modal.style.display = "none";
    };
    
    window.onclick = function(event) {
        if (event.target === modal) {
            modal.style.display = "none";
        }
    };

    // Status select visual feedback
    const statusSelects = document.querySelectorAll('.status-select');
    statusSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.style.backgroundColor = '#e9ecef';
            setTimeout(() => {
                this.style.backgroundColor = '';
            }, 300);
        });
    });

    // Button hover effects
    const actionButtons = document.querySelectorAll('.action-btn, .status-select');
    actionButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 2px 5px rgba(0,0,0,0.1)';
        });

        button.addEventListener('mouseleave', function() {
            this.style.transform = '';
            this.style.boxShadow = '';
        });
    });
});