<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = ['success' => false, 'message' => ''];

try {
    $userID = $_GET['userID'] ?? null;
    if (!$userID) {
        throw new Exception('User ID required');
    }

    $query = "
        SELECT 
            e.eventID, 
            e.eventName, 
            e.eventDate, 
            e.eventTime, 
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress
        FROM 
            Event e
        JOIN 
            Location l ON e.locationID = l.locationID
        JOIN 
            Address a ON l.addressID = a.addressID
        JOIN 
            EventRegistration er ON e.eventID = er.eventID
        WHERE 
            er.userID = ?
            AND e.eventDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 21 DAY)
        ORDER BY 
            e.eventDate ASC
    ";

    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();

    $response['success'] = true;
    $response['events'] = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
