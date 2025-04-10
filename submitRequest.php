<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

if (!isset($_SESSION['user']['userID'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit(json_encode(['success' => false, 'message' => 'Login required']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("HTTP/1.1 405 Method Not Allowed");
    exit(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

// Get and sanitize input
$type = $_POST['type'] ?? '';
$message = trim($_POST['message'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$category = $_POST['category'] ?? '';

// Validation
if (!in_array($type, ['support', 'feedback'])) {
    exit(json_encode(['success' => false, 'message' => 'Invalid request type']));
}

if (empty($message)) {
    exit(json_encode(['success' => false, 'message' => 'Message cannot be empty']));
}

if ($type === 'support' && empty($subject)) {
    exit(json_encode(['success' => false, 'message' => 'Subject is required for support']));
}

try {
    $stmt = $con->prepare("INSERT INTO UserRequests 
                         (userID, type, subject, category, message) 
                         VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "issss",
        $_SESSION['user']['userID'],
        $type,
        $subject,
        $category,
        $message
    );

    if ($stmt->execute()) {
        // Send email notification
        $to = "nicholsonbanks@gmail.com";
        $email_subject = "New $type Submission from HoopHub";
        $email_message = "
            <h2>New " . ucfirst($type) . " Submission</h2>
            <p><strong>User ID:</strong> " . $_SESSION['user']['userID'] . "</p>
            <p><strong>Type:</strong> " . ucfirst($type) . "</p>
            <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
            <p><strong>Category:</strong> " . htmlspecialchars($category) . "</p>
            <p><strong>Message:</strong></p>
            <div style='padding:10px;background:#f5f5f5;border-radius:5px;'>
                " . nl2br(htmlspecialchars($message)) . "
            </div>
            <p><small>Received at: " . date('Y-m-d H:i:s') . "</small></p>
        ";

        $headers = "From: HoopHub <noreply@hoophub.com>\r\n";
        $headers .= "Reply-To: noreply@hoophub.com\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        // Send email
        $mail_sent = mail($to, $email_subject, $email_message, $headers);

        if ($mail_sent) {
            echo json_encode([
                'success' => true,
                'message' => ucfirst($type) . ' submitted successfully'
            ]);
        } else {
            error_log("Failed to send email notification for $type submission");
            echo json_encode([
                'success' => true,
                'message' => ucfirst($type) . ' submitted (email notification failed)'
            ]);
        }
    } else {
        throw new Exception("Database execution failed");
    }
} catch (Exception $e) {
    error_log("Support/Feedback submission error: " . $e->getMessage());
    header("HTTP/1.1 500 Internal Server Error");
    echo json_encode([
        'success' => false,
        'message' => 'Submission failed. Please try again.'
    ]);
}
