document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.querySelector('input[type="date"]');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
    }

    const editDateInput = document.getElementById('editDate');
    if (editDateInput) {
        const today = new Date().toISOString().split('T')[0];
        editDateInput.min = today;
    }

    const modal = document.getElementById('editModal');
    const closeBtn = document.querySelector('.close');
    const cancelBtn = document.getElementById('cancelEdit');
    const editForm = document.getElementById('editForm');
    let currentEditId = null;


    // Use event delegation to prevent duplicate listeners
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-btn')) {
            e.preventDefault();

            const appointmentId = e.target.dataset.id;
            const row = e.target.closest('tr');

            if (confirm('Möchten Sie diesen Termin wirklich löschen?')) {
                fetch(`/appointments/delete/${appointmentId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        row.remove();
                    } else {
                        alert('Fehler beim Löschen des Termins');
                    }
                })
                .catch(error => {
                    alert('Fehler beim Löschen des Termins');
                });
            }
        }
    });

    document.querySelectorAll('.edit-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();

            const appointmentId = this.dataset.id;
            const row = this.closest('tr');

            // Get current values from the row
            const date = row.cells[0].textContent.trim();
            const description = row.cells[1].textContent.trim();
            const reminderText = row.cells[2].textContent.trim();

            const reminderValue = {
                '1 Woche': '1w',
                '2 Wochen': '2w',
                '2 Tage': '2d'
            }[reminderText] || '';

            const currentYear = new Date().getFullYear();
            const [day, month] = date.split('.');
            const formattedDate = `${currentYear}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;


            document.getElementById('editDate').value = formattedDate;
            document.getElementById('editDescription').value = description;
            document.getElementById('editReminderTime').value = reminderValue;

            currentEditId = appointmentId;
            modal.style.display = 'block';
        });
    });


    function closeModal() {
        modal.style.display = 'none';
        currentEditId = null;
    }

    closeBtn.onclick = closeModal;
    cancelBtn.onclick = closeModal;

    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }

    // Handle form submission
    editForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(editForm);

        fetch(`/appointments/edit/${currentEditId}`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (response.ok) {
                closeModal();
                location.reload();
            } else {
                alert('Fehler beim Speichern des Termins');
            }
        })
        .catch(error => {
            alert('Fehler beim Speichern des Termins');
        });
    });
});