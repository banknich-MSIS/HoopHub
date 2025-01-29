<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - View Profile</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<header id="main-header">
    <nav>
        <ul>
            <li>
                <img src="Images/HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="courtSearch.php">Find Courts <span class="arrow"></span></a>
            </li>

            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Community <span class="arrow"></span></a>
                <ul class="dropdown-menu">
                    <li><a href="userSearch.php">User Search</a></li>
                    <li><a href="team.php">About Us</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
            </li>
            <li style="float: right;"><a href="login.php">Login</a></li>
        </ul>
    </nav>
</header>
    
<div class="profile-container" id="profile-container">
    <div class="profile-header">
        <div class="profile-image"></div>
        <div class="profile-info">
            <h2>Username</h2>
            <h3>Player</h3>
        </div>
        <div class="profile-actions">
            <button class="follow-btn">Follow</button>
            <button class="stats-btn">View Detailed Stats</button>
        </div>
    </div>
    <div class="profile-details">
        <div class="bio-section">
            <h2>Bio</h2>
            <p></p>
        </div>
        <div class="info-section">
            <p><strong>Location:</strong></p>
            <p><strong>Favorite Court:</strong></p>
            <p><strong>Skill Level:</strong></p>
            <p><strong>Favorite NBA Team:</strong></p>
            <p><strong>Years Experience:</strong></p>
        </div>
    </div>
</div>

</body>
</html>