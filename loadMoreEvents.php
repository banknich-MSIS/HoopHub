<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the current page number and event type from the query string
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$eventType = isset($_GET['event-type']) ? mysqli_real_escape_string($con, $_GET['event-type']) : '';
$limit = 10; // Number of events per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Fetch events with pagination - now using Court directly
$eventsQuery = "
    SELECT 
        e.eventID,
        e.eventName,
        e.eventDate,
        e.eventTime,
        e.eventType,
        e.eventDescription,
        e.status,
        c.courtID,
        c.name AS courtName,
        c.latitude,
        c.longitude,
        a.addressID,
        a.state,
        a.zip,
        a.city,
        a.street,
        u.userID,
        u.userName,
        u.firstName,
        u.lastName,
        (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
        e.maxParticipants
    FROM 
        Event e
    JOIN 
        Court c ON e.courtID = c.courtID
    JOIN 
        Address a ON c.addressID = a.addressID
    LEFT JOIN 
        User u ON e.createdByUserID = u.userID
    WHERE 
        e.eventDate >= CURDATE()
        AND e.status = 'Upcoming'
";

// Apply filters if any are selected
if (!empty($eventType)) {
    $eventsQuery .= " AND e.eventType = '$eventType'";
}

// Add pagination and ordering
$eventsQuery .= " ORDER BY e.eventDate ASC, e.eventTime ASC LIMIT $limit OFFSET $offset";

$eventsResult = mysqli_query($con, $eventsQuery);
if (!$eventsResult) {
    die("Query failed: " . mysqli_error($con));
}
$events = mysqli_fetch_all($eventsResult, MYSQLI_ASSOC);

// Output the events
foreach ($events as $event):
    // Format the full address
    $fullAddress = htmlspecialchars($event['street']) . ', ' .
        htmlspecialchars($event['city']) . ', ' .
        htmlspecialchars($event['state']) . ' ' .
        htmlspecialchars($event['zip']);
?>
    <div class="event-card-page" data-lat="<?php echo $event['latitude']; ?>" data-lng="<?php echo $event['longitude']; ?>">
        <div class="event-header">
            <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
            <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
        </div>
        <div class="event-details-page">
            <p><strong>Date:</strong> <?php echo htmlspecialchars(date("F jS, Y", strtotime($event['eventDate']))); ?></p>
            <p><strong>Time:</strong> <?php echo date("g:i A", strtotime($event['eventTime'])); ?></p>
            <p><strong>Court:</strong> <?php echo htmlspecialchars($event['courtName']); ?></p>
            <p><strong>Address:</strong> <?php echo $fullAddress; ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($event['eventDescription']); ?></p>
            <p><strong>Players:</strong> <?php echo $event['registeredCount']; ?><?php
                                                                                    if ($event['maxParticipants']) echo '/' . $event['maxParticipants'];
                                                                                    ?></p>
            <button class="details-button" data-event-id="<?php echo $event['eventID']; ?>">See Details</button>
        </div>
    </div>
<?php endforeach;

// Check if there are more events to load
$nextPageQuery = "
    SELECT COUNT(*) as total 
    FROM Event e
    WHERE e.eventDate >= CURDATE()
    AND e.status = 'Upcoming'
";

if (!empty($eventType)) {
    $nextPageQuery .= " AND e.eventType = '$eventType'";
}

$nextPageResult = mysqli_query($con, $nextPageQuery);
if (!$nextPageResult) {
    die("Query failed: " . mysqli_error($con));
}
$totalEvents = mysqli_fetch_assoc($nextPageResult)['total'];
$hasMoreEvents = ($totalEvents > ($page * $limit));

// Output load more button if there are more events
if ($hasMoreEvents): ?>
    <button id="load-more-button" data-page="<?php echo $page + 1; ?>">Load More</button>
<?php endif;

mysqli_close($con);
?>