<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$listing_id = isset($_GET['listing_id']) && (int)$_GET['listing_id'] > 0 ? (int)$_GET['listing_id'] : null;
$receiver_id = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : 0;

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $message_text = mysqli_real_escape_string($conn, $_POST['message_text']);
    $send_to = (int)$_POST['receiver_id'];
    $send_listing = isset($_POST['listing_id']) && (int)$_POST['listing_id'] > 0 ? (int)$_POST['listing_id'] : 'NULL';

    if(!empty($message_text)) {
        mysqli_query($conn, "INSERT INTO ttm_messages (sender_id, receiver_id, listing_id, message_text) 
                             VALUES ($user_id, $send_to, $send_listing, '$message_text')");
    }

    $redirect_listing = $send_listing != 'NULL' ? $send_listing : 0;
    header("Location: messages.php?listing_id=$redirect_listing&receiver_id=$send_to");
    exit();
}

$conversations_sql = "SELECT 
                        CASE WHEN m.sender_id = $user_id THEN m.receiver_id ELSE m.sender_id END as other_user_id,
                        m.listing_id,
                        m.message_text,
                        m.created_at,
                        m.is_read,
                        m.sender_id,
                        u.full_name,
                        u.profile_picture,
                        l.title as listing_title
                      FROM ttm_messages m
                      JOIN ttm_users u ON u.user_id = CASE WHEN m.sender_id = $user_id THEN m.receiver_id ELSE m.sender_id END
                      LEFT JOIN ttm_listings l ON l.listing_id = m.listing_id
                      WHERE m.sender_id = $user_id OR m.receiver_id = $user_id
                      GROUP BY other_user_id, m.listing_id
                      ORDER BY m.created_at DESC";
$conversations = mysqli_query($conn, $conversations_sql);

if($receiver_id) {
    if($listing_id && $listing_id > 0) {
    $listing_condition = "AND listing_id = $listing_id";
} else {
    $listing_condition = "AND (listing_id IS NULL OR listing_id = 0)";
}

    mysqli_query($conn, "UPDATE ttm_messages SET is_read = 1 
                         WHERE receiver_id = $user_id 
                         AND sender_id = $receiver_id 
                         $listing_condition");

    $messages_sql = "SELECT m.*, u.full_name, u.profile_picture
                     FROM ttm_messages m
                     JOIN ttm_users u ON u.user_id = m.sender_id
                     WHERE ((m.sender_id = $user_id AND m.receiver_id = $receiver_id)
                     OR (m.sender_id = $receiver_id AND m.receiver_id = $user_id))";

    if($listing_id && $listing_id > 0) {
        $messages_sql .= " AND m.listing_id = $listing_id";
    } else {
        $messages_sql .= " AND (m.listing_id IS NULL OR m.listing_id = 0)";
    }

    $messages_sql .= " ORDER BY m.created_at ASC";
    $messages = mysqli_query($conn, $messages_sql);

    $receiver = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name, profile_picture FROM ttm_users WHERE user_id = $receiver_id"));

    if($listing_id && $listing_id > 0) {
        $listing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT title FROM ttm_listings WHERE listing_id = $listing_id"));
    }
}

$unread_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_messages WHERE receiver_id = $user_id AND is_read = 0"))['total'];
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Messages <?php if($unread_count > 0): ?><span class="badge bg-danger"><?php echo $unread_count; ?></span><?php endif; ?></h2>
        <p style="color: rgba(255,255,255,0.8);">Your conversations with buyers and sellers</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-0 messages-container">
            <div class="col-lg-4 conversations-list">
                <div class="p-3 border-bottom">
                    <strong>Conversations</strong>
                    <?php if($unread_count > 0): ?>
                    <span class="badge bg-danger ms-2"><?php echo $unread_count; ?> unread</span>
                    <?php endif; ?>
                </div>
                <?php if(mysqli_num_rows($conversations) > 0): ?>
                    <?php while($conv = mysqli_fetch_assoc($conversations)): ?>
                    <?php $is_unread = ($conv['sender_id'] != $user_id && $conv['is_read'] == 0); ?>
                    <?php $conv_listing_id = $conv['listing_id'] ? $conv['listing_id'] : 0; ?>
                    <a href="messages.php?listing_id=<?php echo $conv_listing_id; ?>&receiver_id=<?php echo $conv['other_user_id']; ?>" class="text-decoration-none">
                        <div class="conversation-item p-3 border-bottom <?php echo ($listing_id == $conv['listing_id'] && $receiver_id == $conv['other_user_id']) ? 'active' : ''; ?> <?php echo $is_unread ? 'unread-conv' : ''; ?>">
                            <div class="d-flex align-items-center">
                                <?php if($conv['profile_picture']): ?>
                                <img src="/images/<?php echo $conv['profile_picture']; ?>" class="rounded-circle me-3" style="width:40px;height:40px;object-fit:cover;" alt="Profile">
                                <?php else: ?>
                                <i class="fas fa-user-circle fa-2x me-3 text-primary"></i>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <strong class="text-dark"><?php echo $conv['full_name']; ?></strong>
                                        <small class="text-muted"><?php echo date('d M', strtotime($conv['created_at'])); ?></small>
                                    </div>
                                    <?php if($conv['listing_title']): ?>
                                    <small class="d-block text-muted">Re: <?php echo $conv['listing_title']; ?></small>
                                    <?php else: ?>
                                    <small class="d-block text-muted">Direct message</small>
                                    <?php endif; ?>
                                    <div class="d-flex align-items-center">
                                        <p class="mb-0 text-truncate small text-muted flex-grow-1"><?php echo $conv['message_text']; ?></p>
                                        <?php if($conv['sender_id'] == $user_id): ?>
                                            <?php if($conv['is_read']): ?>
                                            <span class="ms-1" style="color:#4fc3f7;font-size:12px;">✓✓</span>
                                            <?php else: ?>
                                            <span class="ms-1" style="color:#9e9e9e;font-size:12px;">✓✓</span>
                                            <?php endif; ?>
                                        <?php elseif($is_unread): ?>
                                            <span class="badge bg-danger ms-1" style="font-size:10px;">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-comments fa-2x mb-2"></i>
                        <p>No conversations yet</p>
                        <a href="users-search.php" class="btn btn-primary btn-sm">Find Users</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-8 chat-window">
                <?php if($receiver_id && isset($receiver)): ?>
                    <div class="chat-header p-3 border-bottom d-flex align-items-center">
                        <?php if($receiver['profile_picture']): ?>
                        <img src="/images/<?php echo $receiver['profile_picture']; ?>" class="rounded-circle me-3" style="width:45px;height:45px;object-fit:cover;" alt="Profile">
                        <?php else: ?>
                        <i class="fas fa-user-circle fa-2x me-3 text-primary"></i>
                        <?php endif; ?>
                        <div>
                            <strong><?php echo $receiver['full_name']; ?></strong>
                            <?php if($listing_id && isset($listing)): ?>
                            <p class="mb-0 text-muted small">Re: <?php echo $listing['title']; ?></p>
                            <?php else: ?>
                            <p class="mb-0 text-muted small">Direct message</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="chat-messages p-4" id="chatMessages">
                        <?php if(mysqli_num_rows($messages) > 0): ?>
                            <?php while($msg = mysqli_fetch_assoc($messages)): ?>
                            <?php if($msg['sender_id'] == $user_id): ?>
                            <div class="message-sent mb-3">
                                <div class="message-bubble sent">
                                    <p class="mb-0"><?php echo $msg['message_text']; ?></p>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                                    <?php if($msg['is_read']): ?>
                                    <span style="color:#4fc3f7;">✓✓</span>
                                    <?php else: ?>
                                    <span style="color:#9e9e9e;">✓✓</span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php else: ?>
                            <div class="message-received mb-3">
                                <div class="d-flex align-items-end">
                                    <?php if($msg['profile_picture']): ?>
                                    <img src="/images/<?php echo $msg['profile_picture']; ?>" class="rounded-circle me-2" style="width:30px;height:30px;object-fit:cover;" alt="Profile">
                                    <?php else: ?>
                                    <i class="fas fa-user-circle me-2 text-secondary"></i>
                                    <?php endif; ?>
                                    <div>
                                        <div class="message-bubble received">
                                            <p class="mb-0"><?php echo $msg['message_text']; ?></p>
                                        </div>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($msg['created_at'])); ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No messages yet. Say hello!</p>
                        <?php endif; ?>
                    </div>

                    <div class="chat-input p-3 border-top">
                        <form method="POST" action="">
                            <input type="hidden" name="receiver_id" value="<?php echo $receiver_id; ?>">
                            <input type="hidden" name="listing_id" value="<?php echo $listing_id ? $listing_id : 0; ?>">
                            <div class="input-group">
                                <input type="text" name="message_text" class="form-control" placeholder="Type a message..." required>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send</button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                        <div class="text-center p-4">
                            <i class="fas fa-comments fa-3x mb-3"></i>
                            <p>Select a conversation or find a user to message</p>
                            <a href="users-search.php" class="btn btn-primary btn-sm">Find Users</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>