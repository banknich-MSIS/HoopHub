<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

$recipient_id = (int)$_GET['recipient_id'];
$user_id = $_SESSION['user']['userID'] ?? 0;

if ($user_id > 0 && $recipient_id > 0) {
    $stmt = $con->prepare("
        SELECT m.*, u.userName, u.profilePicture 
        FROM Messages m
        JOIN User u ON u.userID = m.sender_id
        WHERE (sender_id = ? AND receiver_id = ?) 
           OR (sender_id = ? AND receiver_id = ?)
        ORDER BY timestamp ASC
    ");
    $stmt->bind_param("iiii", $user_id, $recipient_id, $recipient_id, $user_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (empty($messages)) {
        echo '<div class="no-messages">Start a new conversation!</div>';
    }

    foreach ($messages as $msg) {
        $is_sender = $msg['sender_id'] == $user_id;
        $profilePic = $msg['profilePicture'] ?? 'Images/Icons/blackpfp.svg';
?>
        <div class="message <?= $is_sender ? 'sent' : 'received' ?>">
            <?php if (!$is_sender): ?>
                <img src="<?= htmlspecialchars($profilePic) ?>" width="30" style="border-radius:50%;margin-right:8px;">
            <?php endif; ?>
            <div><?= htmlspecialchars($msg['message_text']) ?></div>
            <small style="display:block;text-align:<?= $is_sender ? 'right' : 'left' ?>;margin-top:5px;opacity:0.7;">
                <?= date('h:i A', strtotime($msg['timestamp'])) ?>
            </small>
        </div>
<?php
    }
} else {
    echo '<div class="no-messages">Unable to load messages</div>';
}
?>