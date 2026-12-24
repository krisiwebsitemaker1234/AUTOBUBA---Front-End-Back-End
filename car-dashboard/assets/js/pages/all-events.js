function deleteEvent(eventId) {
    if (confirm('Are you sure you want to delete this event?')) {
        fetch('all_events.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'delete_event=1&event_id=' + eventId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting event: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting event');
        });
    }
}

// Auto-submit form on filter change (optional)
document.querySelectorAll('select[name="status"], select[name="type"]').forEach(select => {
    select.addEventListener('change', function() {
        this.form.submit();
    });
});
