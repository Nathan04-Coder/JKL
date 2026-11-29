function openOrderModal(orderId, packageName, packageDesc, payMethod, notes) {
    document.getElementById('modalOrderId').textContent = orderId;
    document.getElementById('modalPackageName').textContent = packageName;
    document.getElementById('modalPackageDesc').textContent = packageDesc;
    document.getElementById('modalPayMethod').textContent = payMethod;
    document.getElementById('modalNotes').textContent = notes || 'No notes';
    document.getElementById('orderModal').style.display = 'block';
}

function openBookingModal() {
    document.getElementById('bookingModal').style.display = 'block';
}

document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.onclick = function() {
        this.closest('.modal').style.display = 'none';
    };
});

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
};