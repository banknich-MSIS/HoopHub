<?php
session_start();
require_once 'db_connect.php';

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
}
?>