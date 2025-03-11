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

// Fetch events with pagination
$eventsQuery = "
    SELECT 
        e.eventID,
        e.eventName,
        e.eventDate,
        e.eventTime,
        e.eventType,
        e.eventDescription,
        l.locationID,
        l.accessType,
        l.latitude,
        l.longitude,
        a.addressID,
        a.addressType,
        a.state,
        a.zip,
        a.city,
        a.street,
        u.userID,
        u.userName,
        u.firstName,
        u.lastName,
        u.email,
        u.phoneNumber,
        er.registrationDate
    FROM 
        Event e
    JOIN 
        Location l ON e.locationID = l.locationID
    JOIN 
        Address a ON l.addressID = a.addressID
    LEFT JOIN 
        EventRegistration er ON e.eventID = er.eventID
    LEFT JOIN 
        User u ON er.userID = u.userID
    WHERE 
        e.eventDate >= CURDATE()
    ORDER BY
        e.eventDate ASC, e.eventTime ASC
";

// Apply filters if any are selected
if (!empty($eventType)) {
    $eventsQuery .= " WHERE e.eventType = '$eventType'";
}

// Add pagination
$eventsQuery .= " LIMIT $limit OFFSET $offset";

$eventsResult = mysqli_query($con, $eventsQuery);
$events = mysqli_fetch_all($eventsResult, MYSQLI_ASSOC);

// Output the events
foreach ($events as $event):
?>
    <div class="event-card-page" data-lat="<?php echo $event['latitude']; ?>" data-lng="<?php echo $event['longitude']; ?>">
        <div class="event-header">
            <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
            <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
        </div>
        <div class="event-details-page">
            <p><strong>Date:</strong> <?php echo htmlspecialchars(date("F jS, Y", strtotime($event['eventDate']))); ?></p>
            <p><strong>Time:</strong> <?php echo date("g:i A", strtotime($event['eventTime'])); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($event['street'] . ', ' . $event['city'] . ', ' . $event['state'] . ' ' . $event['zip']); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($event['eventDescription']); ?></p>
            <button class="rsvp-button-events-page">RSVP</button>
        </div>
    </div>
<?php endforeach; ?>

<!-- Load More Button -->
<?php if (count($events) >= $limit): ?>
    <button id="load-more-button" data-page="<?php echo $page + 1; ?>">Load More</button>
<?php endif; ?>