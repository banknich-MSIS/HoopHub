<?php
header('Content-Type: application/json');
session_start();

// Enable detailed error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection with error details
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    $errorDetails = [
        'success' => false,
        'message' => 'Database connection failed',
        'debug' => [
            'error' => mysqli_connect_error(),
            'errno' => mysqli_connect_errno()
        ]
    ];
    echo json_encode($errorDetails);
    exit();
}

// Session validation with debug info
if (!isset($_SESSION['user']['userID'])) {
    $errorDetails = [
        'success' => false,
        'message' => 'Authentication required',
        'debug' => [
            'session_status' => session_status(),
            'session_data' => $_SESSION
        ]
    ];
    echo json_encode($errorDetails);
    exit();
}

// Input validation with debug info
$myID = (int)$_SESSION['user']['userID'];
$friendID = isset($_POST['friendID']) ? (int)$_POST['friendID'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

$debugInfo = [
    'received_data' => $_POST,
    'processed_values' => [
        'myID' => $myID,
        'friendID' => $friendID,
        'action' => $action
    ]
];

// Validate action
$validActions = ['accept', 'remove', 'decline'];
if (!in_array($action, $validActions)) {
    $debugInfo['validation_failed'] = 'Invalid action specified';
    echo json_encode([
        'success' => false,
        'message' => 'Invalid action specified',
        'debug' => $debugInfo
    ]);
    exit();
}

// Action-specific processing
try {
    if ($action === 'accept') {
        // Check for pending request where current user is recipient
        $query = "SELECT * FROM Friendship 
                 WHERE ((userID1 = $friendID AND userID2 = $myID)
                 OR (userID1 = $myID AND userID2 = $friendID))
                 AND status = 'pending'";

        $result = mysqli_query($con, $query);
        $debugInfo['query_executed'] = $query;
        $debugInfo['query_result_count'] = mysqli_num_rows($result);

        if (mysqli_num_rows($result) > 0) {
            $update = mysqli_query($con, "UPDATE Friendship SET status = 'accepted' 
                      WHERE (userID1 = $friendID AND userID2 = $myID) 
                      OR (userID1 = $myID AND userID2 = $friendID)");

            $debugInfo['update_result'] = $update;
            $debugInfo['affected_rows'] = mysqli_affected_rows($con);

            if ($update) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Friend request accepted',
                    'debug' => $debugInfo // Optional: include debug in success
                ]);
            } else {
                throw new Exception('Update failed: ' . mysqli_error($con));
            }
        } else {
            throw new Exception('No pending friend request found between these users');
        }
    } else { // remove or decline
        // Check if any friendship exists
        $query = "SELECT * FROM Friendship 
                 WHERE (userID1 = $myID AND userID2 = $friendID) 
                 OR (userID1 = $friendID AND userID2 = $myID)";

        $result = mysqli_query($con, $query);
        $debugInfo['query_executed'] = $query;
        $debugInfo['query_result_count'] = mysqli_num_rows($result);

        if (mysqli_num_rows($result) > 0) {
            $delete = mysqli_query($con, "DELETE FROM Friendship 
                      WHERE (userID1 = $myID AND userID2 = $friendID) 
                      OR (userID1 = $friendID AND userID2 = $myID)");

            $debugInfo['delete_result'] = $delete;
            $debugInfo['affected_rows'] = mysqli_affected_rows($con);

            if ($delete) {
                $message = $action === 'remove' ? 'Friend removed' : 'Request declined';
                echo json_encode([
                    'success' => true,
                    'message' => $message,
                    'debug' => $debugInfo // Optional: include debug in success
                ]);
            } else {
                throw new Exception('Deletion failed: ' . mysqli_error($con));
            }
        } else {
            throw new Exception('No friendship record found between these users');
        }
    }
} catch (Exception $e) {
    $debugInfo['error'] = $e->getMessage();
    echo json_encode([
        'success' => false,
        'message' => 'Action failed: ' . $e->getMessage(),
        'debug' => $debugInfo
    ]);
}

mysqli_close($con);
exit();
