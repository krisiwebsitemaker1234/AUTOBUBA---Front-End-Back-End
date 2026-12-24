<?php
session_start();
require_once 'includes/config.php'; 
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Check if user is logged in
requireAuth();

// ADMIN ACCESS CONTROL - Only allow admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to a different page or show access denied
    header("Location: access-denied.php");
    exit();
}

$user = currentUser();
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_event'])) {
        // Add new event
        $title = $_POST['title'];
        $event_type = $_POST['event_type'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $notes = $_POST['notes'];
        $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
        $vehicle_id = !empty($_POST['vehicle_id']) ? $_POST['vehicle_id'] : null;
        $user_id = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("INSERT INTO calendar_events 
                (title, event_type, start_time, end_time, notes, customer_id, vehicle_id, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $title, $event_type, $start_time, $end_time, 
                $notes, $customer_id, $vehicle_id, $user_id
            ]);
            
            $success_message = "Event added successfully!";
        } catch (PDOException $e) {
            $error_message = "Error adding event: " . $e->getMessage();
        }
    } 
    elseif (isset($_POST['update_event'])) {
        // Update existing event
        $event_id = intval($_POST['event_id']);
        $title = $_POST['title'];
        $event_type = $_POST['event_type'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $notes = $_POST['notes'];
        $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
        $vehicle_id = !empty($_POST['vehicle_id']) ? $_POST['vehicle_id'] : null;
        
        try {
            $stmt = $pdo->prepare("UPDATE calendar_events SET
                title = ?,
                event_type = ?,
                start_time = ?,
                end_time = ?,
                notes = ?,
                customer_id = ?,
                vehicle_id = ?
                WHERE id = ? AND user_id = ?");
            $stmt->execute([
                $title, $event_type, $start_time, $end_time, 
                $notes, $customer_id, $vehicle_id,
                $event_id, $_SESSION['user_id']
            ]);
            
            $success_message = "Event updated successfully!";
        } catch (PDOException $e) {
            $error_message = "Error updating event: " . $e->getMessage();
        }
    }
    elseif (isset($_POST['delete_event'])) {
        // Delete event
        $event_id = intval($_POST['event_id']);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM calendar_events WHERE id = ? AND user_id = ?");
            $stmt->execute([$event_id, $_SESSION['user_id']]);
            
            $success_message = "Event deleted successfully!";
        } catch (PDOException $e) {
            $error_message = "Error deleting event: " . $e->getMessage();
        }
    }
}

// Fetch events for calendar
$events = $pdo->query("SELECT * FROM calendar_events")->fetchAll(PDO::FETCH_ASSOC);

// Fetch upcoming events (next 7 days)
$upcomingEvents = $pdo->query("
    SELECT e.*, c.name as customer_name, CONCAT(v.make, ' ', v.model) as vehicle_name 
    FROM calendar_events e
    LEFT JOIN customers c ON e.customer_id = c.id
    LEFT JOIN vehicles v ON e.vehicle_id = v.id
    WHERE start_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
    ORDER BY start_time ASC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers and vehicles for dropdowns
$customers = $pdo->query("SELECT id, name FROM customers")->fetchAll();
$vehicles = $pdo->query("SELECT id, CONCAT(make, ' ', model) AS name FROM vehicles")->fetchAll();

// Get event counts by type
$eventCounts = $pdo->query("
    SELECT event_type, COUNT(*) as count 
    FROM calendar_events 
    GROUP BY event_type
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Current month and year
$currentMonth = date('F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Calendar';
    $page_css = 'calendar';
    $extra_css = ['https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css'];
    include 'includes/head.php';
    ?>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <?php include 'includes/topnav.php'; ?>

            <!-- Calendar Content -->
            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h1><i class="fas fa-calendar"></i>Calendar</h1>
                        <p>Manage your schedule and appointments</p>
                    </div>
                    <div class="page-actions">
                        <a href="all_events.php" class="btn btn-outline-primary"><i class="fas fa-list me-2"></i>View All Events</a>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#eventModal" onclick="resetEventForm()"><i class="fas fa-plus me-2"></i>Add Event</button>
                    </div>
                </div>
                
                <!-- Success/Error Messages -->
                <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?= $success_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="stats-icon">
                                            <i class="fas fa-car-side fa-fw"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">Test Drives</div>
                                        <div class="h3 mb-0"><?= $eventCounts['test_drive'] ?? 0 ?></div>
                                        <div class="small text-muted">Scheduled appointments</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card border-0 shadow stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="stats-icon">
                                            <i class="fas fa-wrench fa-fw"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">Service Appointments</div>
                                        <div class="h3 mb-0"><?= $eventCounts['service'] ?? 0 ?></div>
                                        <div class="small text-muted">Maintenance & repairs</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card border-0 shadow stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="stats-icon">
                                            <i class="fas fa-phone fa-fw"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">Follow-ups</div>
                                        <div class="h3 mb-0"><?= $eventCounts['follow_up'] ?? 0 ?></div>
                                        <div class="small text-muted">Customer follow-ups</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Events (Horizontal Layout) -->
                <?php if (!empty($upcomingEvents)): ?>
                <div class="card border-0 shadow mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i> Upcoming Events</h5>
                        <a href="all_events.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-3">
                        <div class="upcoming-events-horizontal">
                            <?php foreach ($upcomingEvents as $event): ?>
                                <div class="upcoming-event-card <?= $event['event_type'] ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="event-title"><?= sanitize($event['title']) ?></div>
                                        <span class="event-badge badge-<?= $event['event_type'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $event['event_type'])) ?>
                                        </span>
                                    </div>
                                    <div class="event-time mb-2">
                                        <i class="far fa-clock me-1"></i>
                                        <?= date('M j, g:i a', strtotime($event['start_time'])) ?>
                                    </div>
                                    <?php if (!empty($event['customer_name'])): ?>
                                        <div class="small">
                                            <i class="fas fa-user me-1 text-muted"></i>
                                            <?= sanitize($event['customer_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($event['vehicle_name'])): ?>
                                        <div class="small">
                                            <i class="fas fa-car me-1 text-muted"></i>
                                            <?= sanitize($event['vehicle_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Full Width Calendar -->
                <div class="card border-0 shadow mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-calendar me-2"></i> Calendar</h5>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary" id="todayBtn">Today</button>
                            <button class="btn btn-sm btn-outline-primary" id="monthViewBtn">Month</button>
                            <button class="btn btn-sm btn-outline-primary" id="weekViewBtn">Week</button>
                            <button class="btn btn-sm btn-outline-primary" id="dayViewBtn">Day</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="calendar-container">
                            <div id="calendar"></div>
                        </div>
                    </div>
                    <div class="calendar-legend">
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #000000;"></span>
                            <span>Test Drive</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #dc3545;"></span>
                            <span>Service</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #6b7280;"></span>
                            <span>Follow Up</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Modal (Add/Edit) -->
    <div class="modal fade" id="eventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="event_id" id="event_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">
                            <i class="fas fa-calendar-plus me-2"></i>Add Event
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Title *</label>
                            <input type="text" name="title" id="event_title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Event Type *</label>
                            <select name="event_type" id="event_type" class="form-select" required>
                                <option value="test_drive">Test Drive</option>
                                <option value="service">Service</option>
                                <option value="follow_up">Follow Up</option>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label>Start Time *</label>
                                <input type="datetime-local" name="start_time" id="start_time" class="form-control" required>
                            </div>
                            <div class="col">
                                <label>End Time *</label>
                                <input type="datetime-local" name="end_time" id="end_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Customer</label>
                            <select name="customer_id" id="customer_id" class="form-select">
                                <option value="">Select Customer</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Vehicle</label>
                            <select name="vehicle_id" id="vehicle_id" class="form-select">
                                <option value="">Select Vehicle</option>
                                <?php foreach ($vehicles as $v): ?>
                                    <option value="<?= $v['id'] ?>"><?= sanitize($v['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Notes</label>
                            <textarea name="notes" id="event_notes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_event" id="addEventBtn" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save Event
                        </button>
                        <button type="submit" name="update_event" id="updateEventBtn" class="btn btn-success d-none">
                            <i class="fas fa-save me-1"></i> Update Event
                        </button>
                        <button type="submit" name="delete_event" id="deleteEventBtn" class="btn btn-danger d-none">
                            <i class="fas fa-trash me-1"></i> Delete Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Event Details Modal -->
    <div class="modal fade" id="eventDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventDetailsTitle">Event Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="eventDetailsContent">
                    <!-- Dynamic content inserted here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="editEventBtn">
                        <i class="fas fa-edit me-1"></i> Edit Event
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <?php include 'includes/scripts.php'; ?>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    
    <!-- Initialize Calendar -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize calendar
        const calendarEl = document.getElementById('calendar');
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: ''
            },
            height: '100%',
            contentHeight: 'auto', // This helps prevent scrollbars
            dayMaxEventRows: 3, // Limit number of events per day to prevent overcrowding
            eventTimeFormat: { // Customize the time format
                hour: 'numeric',
                minute: '2-digit',
                meridiem: 'short'
            },
            slotLabelFormat: { // Format for time slots in week/day view
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            },
            dayHeaderFormat: { // Format for day headers
                weekday: 'short',
                month: 'short',
                day: 'numeric'
            },
            views: {
                dayGridMonth: {
                    dayHeaderFormat: { weekday: 'short' }
                },
                timeGridWeek: {
                    dayHeaderFormat: { weekday: 'short', month: 'short', day: 'numeric' }
                },
                timeGridDay: {
                    dayHeaderFormat: { weekday: 'long', month: 'long', day: 'numeric' }
                }
            },
            events: <?= json_encode(array_map(function($event) {
                return [
                    'id' => $event['id'],
                    'title' => $event['title'],
                    'start' => $event['start_time'],
                    'end' => $event['end_time'],
                    'extendedProps' => [
                        'type' => $event['event_type'],
                        'notes' => $event['notes'],
                        'customer_id' => $event['customer_id'],
                        'vehicle_id' => $event['vehicle_id']
                    ]
                ];
            }, $events)) ?>,
            eventClassNames: function(arg) {
                return ['event-' + arg.event.extendedProps.type];
            },
            eventClick: function(info) {
                const event = info.event;
                const props = event.extendedProps;
                const start = event.start ? formatDateTime(event.start) : '';
                const end = event.end ? formatDateTime(event.end) : '';

                // Get customer and vehicle data from PHP
                const customers = <?= json_encode(array_column($customers, 'name', 'id')) ?>;
                const vehicles = <?= json_encode(array_column($vehicles, 'name', 'id')) ?>;

                // Build modal content
                const detailsHtml = `
                    <div class="event-header mb-4">
                        <h4>${event.title}</h4>
                        <span class="badge ${props.type === 'test_drive' ? 'bg-dark' : 
                                            props.type === 'service' ? 'bg-danger' : 'bg-secondary'}">
                            ${props.type.replace('_', ' ').toUpperCase()}
                        </span>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="fw-bold">Start Time</label>
                                <p><i class="far fa-calendar-alt me-2"></i> ${start}</p>
                            </div>
                            ${event.end ? `
                            <div class="mb-3">
                                <label class="fw-bold">End Time</label>
                                <p><i class="far fa-clock me-2"></i> ${end}</p>
                            </div>` : ''}
                        </div>
                        <div class="col-md-6">
                            ${props.customer_id ? `
                            <div class="mb-3">
                                <label class="fw-bold">Customer</label>
                                <p><i class="fas fa-user me-2"></i> ${customers[props.customer_id] || 'No customer'}</p>
                            </div>` : ''}
                            ${props.vehicle_id ? `
                            <div class="mb-3">
                                <label class="fw-bold">Vehicle</label>
                                <p><i class="fas fa-car me-2"></i> ${vehicles[props.vehicle_id] || 'No vehicle'}</p>
                            </div>` : ''}
                        </div>
                    </div>
                    ${props.notes ? `
                    <div class="mb-3">
                        <label class="fw-bold">Notes</label>
                        <div class="p-3 bg-light rounded">${props.notes}</div>
                    </div>` : ''}
                `;

                // Update and show modal
                document.getElementById('eventDetailsTitle').textContent = 'Event Details: ' + event.title;
                document.getElementById('eventDetailsContent').innerHTML = detailsHtml;
                
                // Store event ID for edit button
                document.getElementById('editEventBtn').setAttribute('data-event-id', event.id);
                
                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('eventDetailsModal'));
                modal.show();
                
                info.jsEvent.preventDefault();
            },
            dateClick: function(info) {
                // Handle new event creation
                resetEventForm();
                
                // Set default times (09:00-10:00)
                const clickedDate = new Date(info.date);
                const startDate = new Date(clickedDate);
                startDate.setHours(9, 0, 0);
                
                const endDate = new Date(clickedDate);
                endDate.setHours(10, 0, 0);
                
                document.getElementById('start_time').value = formatDateTimeForInput(startDate);
                document.getElementById('end_time').value = formatDateTimeForInput(endDate);
                
                new bootstrap.Modal(document.getElementById('eventModal')).show();
            }
        });

        calendar.render();

        // View buttons
        document.getElementById('todayBtn').addEventListener('click', function() {
            calendar.today();
        });
        
        document.getElementById('monthViewBtn').addEventListener('click', function() {
            calendar.changeView('dayGridMonth');
        });
        
        document.getElementById('weekViewBtn').addEventListener('click', function() {
            calendar.changeView('timeGridWeek');
        });
        
        document.getElementById('dayViewBtn').addEventListener('click', function() {
            calendar.changeView('timeGridDay');
        });
        
        // Edit event button
        document.getElementById('editEventBtn').addEventListener('click', function() {
            const eventId = this.getAttribute('data-event-id');
            if (!eventId) return;
            
            // Find the event in the calendar
            const event = calendar.getEventById(eventId);
            if (!event) return;
            
            // Populate the form with event data
            document.getElementById('event_id').value = eventId;
            document.getElementById('event_title').value = event.title;
            document.getElementById('event_type').value = event.extendedProps.type;
            document.getElementById('start_time').value = formatDateTimeForInput(event.start);
            document.getElementById('end_time').value = formatDateTimeForInput(event.end || event.start);
            document.getElementById('customer_id').value = event.extendedProps.customer_id || '';
            document.getElementById('vehicle_id').value = event.extendedProps.vehicle_id || '';
            document.getElementById('event_notes').value = event.extendedProps.notes || '';
            
            // Update modal title and buttons
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Event';
            document.getElementById('addEventBtn').classList.add('d-none');
            document.getElementById('updateEventBtn').classList.remove('d-none');
            document.getElementById('deleteEventBtn').classList.remove('d-none');
            
            // Close details modal and show edit modal
            bootstrap.Modal.getInstance(document.getElementById('eventDetailsModal')).hide();
            new bootstrap.Modal(document.getElementById('eventModal')).show();
        });

        // Helper function for datetime formatting for display
        function formatDateTime(date) {
            const options = { 
                weekday: 'short', 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            return date.toLocaleDateString('en-US', options);
        }
        
        // Helper function for datetime formatting for input fields
        function formatDateTimeForInput(date) {
            if (!date) return '';
            
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            
            return `${year}-${month}-${day}T${hours}:${minutes}`;
        }
        
        // Reset event form for adding new events
        window.resetEventForm = function() {
            document.getElementById('event_id').value = '';
            document.getElementById('event_title').value = '';
            document.getElementById('event_type').value = 'test_drive';
            document.getElementById('start_time').value = '';
            document.getElementById('end_time').value = '';
            document.getElementById('customer_id').value = '';
            document.getElementById('vehicle_id').value = '';
            document.getElementById('event_notes').value = '';
            
            // Update modal title and buttons
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Add Event';
            document.getElementById('addEventBtn').classList.remove('d-none');
            document.getElementById('updateEventBtn').classList.add('d-none');
            document.getElementById('deleteEventBtn').classList.add('d-none');
        }
        
        // Handle window resize
        window.addEventListener('resize', function() {
            calendar.updateSize();
        });

        // Fix for scrollbar issues
        setTimeout(function() {
            calendar.updateSize();
        }, 200);
    });
    </script>
</body>
</html>