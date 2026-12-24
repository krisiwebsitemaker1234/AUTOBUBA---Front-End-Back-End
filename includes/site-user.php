<?php
// The logged-in user and their notification counts, for the shared header.
// Returns [null, counts] when nobody is logged in.
function getSiteUser($conn) {
    $counts = ['bookings' => 0];
    if (!isset($_SESSION['user_id'])) {
        return [null, $counts];
    }

    $stmt = $conn->prepare("SELECT username, full_name, email, profile_image, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$user) {
        return [null, $counts];
    }

    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM test_drive_bookings WHERE user_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $counts['bookings'] = (int) $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    return [$user, $counts];
}
