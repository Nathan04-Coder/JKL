function openModal(orderId, name, email, description) {
    const order = ordersData.find(o => o.ord_id == orderId);
    if (order) {
        document.getElementById("modalPackageName").textContent = order.pkg_name;
        document.getElementById("modalAppointmentDesc").textContent = description;
        document.getElementById("modalNotes").textContent = order.ord_notes;
        document.getElementById('viewOrderModal').style.display = 'block';
    }
}

function deleteOrder(orderId) {
    document.getElementById('deleteOrderModal').style.display = 'block';
    document.getElementById('delete_order_id').value = orderId;
    document.getElementById('delete_order_id_display').textContent = orderId;
}

document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.addEventListener('click', () => {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    });
});

window.onclick = function(event) {
    if (event.target.className === 'modal') {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }
};