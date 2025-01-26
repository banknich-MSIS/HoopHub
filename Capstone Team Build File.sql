-- Capstone Team Build File

CREATE TABLE User (
    userID int PRIMARY KEY,
    userTypeID int,
    userName varchar(30),
    userPassword varchar(255),
    email varchar(45),
    firstName varchar(25),
    middleName varchar(25),
    lastName varchar(25),
    phoneNumber varchar(20),
    addressID int,
    dateOfBirth date,
    userBio TEXT,  -- Text is long and can accommodate many characters
    accountCreatedDate date,
    profilePicture varchar(255),  -- Will be a full URL text, no URL data type.
    FOREIGN KEY (userTypeID) REFERENCES UserType(userTypeID),
    FOREIGN KEY (addressID) REFERENCES Address(addressID)
);

CREATE TABLE UserType (
    userTypeID int PRIMARY KEY,
    typeName varchar(25)
);

CREATE TABLE Address (
    addressID int PRIMARY KEY,
    addressType ENUM('Court', 'Home'), -- Changed to ENUM for addressType
    state varchar(50),
    zip varchar(10),
    city varchar(50),
    street varchar(50)
);

CREATE TABLE Location (
    locationID int PRIMARY KEY,
    addressID int,
    accessible ENUM('Private', 'Public'), -- Changed to ENUM for accessible
    latitude decimal(9,6),
    longitude decimal(9,6),
    FOREIGN KEY (addressID) REFERENCES Address(addressID)
);

CREATE TABLE HoursOfOperation (
    hoursID int PRIMARY KEY,
    locationID int,
    dayOfWeek ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), -- Changed to ENUM for dayOfWeek
    openTime time,
    closeTime time,
    period int,
    FOREIGN KEY (locationID) REFERENCES Location(locationID)
);

CREATE TABLE Event (
    eventID int PRIMARY KEY,
    eventName varchar(50),  -- Whatever the user wishes to name the event
    eventDate date,
    eventType ENUM('Game', 'Practice', 'Tournament'), -- Changed to ENUM for eventType
    eventDescription TEXT
);

CREATE TABLE Friendship (
    friendshipID int PRIMARY KEY,
    status ENUM('accepted', 'declined', 'pending') NOT NULL, -- Changed to ENUM for status
    creationDate date
);

CREATE TABLE Team (
    teamID int PRIMARY KEY,
    teamName varchar(50) NOT NULL,
    createdAt date,
    updatedAt date
);

CREATE TABLE Members (
    userID int NOT NULL,
    teamID int NOT NULL,
    role varchar(25) NOT NULL,
    joinedAt date,
    FOREIGN KEY (userID) REFERENCES User(userID),
    FOREIGN KEY (teamID) REFERENCES Team(teamID),
    PRIMARY KEY (userID, teamID) -- Added PRIMARY KEY for composite key
);

CREATE TABLE Court (
    courtID INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    locationID INT,
    surfaceType VARCHAR(50),
    indoorOutdoor ENUM('indoor', 'outdoor'), -- Changed to ENUM for indoorOutdoor
    rimSize ENUM('standard', 'non-standard'), -- Changed to ENUM for rimSize
    courtSize ENUM('full', 'half', 'other'), -- Changed to ENUM for courtSize
    lightingAvailable ENUM('none', 'some', 'full'), -- Changed to ENUM for lightingAvailable
    courtCondition VARCHAR(20),
    courtDescription TEXT,
    ratingAverage DECIMAL(3, 2),
    totalReviews INT,
    FOREIGN KEY (locationID) REFERENCES Location(locationID)
);

CREATE TABLE FavoriteCourt (
    favoriteCourtID int PRIMARY KEY AUTO_INCREMENT, -- Added PRIMARY KEY
    added timestamp, 
    courtID int,
    FOREIGN KEY (courtID) REFERENCES Court(courtID)
);

CREATE TABLE GameInvite (
    inviteID int PRIMARY KEY AUTO_INCREMENT,
    senderID int,
    receiverID int,
    sent timestamp,
    status ENUM('accepted', 'declined', 'pending'), -- Changed to ENUM for status
    note TEXT,
    FOREIGN KEY (senderID) REFERENCES User(userID),
    FOREIGN KEY (receiverID) REFERENCES User(userID)
);

CREATE TABLE GameStat (
    gameID int PRIMARY KEY AUTO_INCREMENT,
    date date,
    gameType ENUM('1v1', '2v2', '3v3', '4v4', '5v5', '21', 'king of the court', 'pig', 'horse', 'other'), -- Added new game types
    createdAt timestamp,
    updatedAt timestamp
);

CREATE TABLE PlayerStat (
    playerStatID int PRIMARY KEY AUTO_INCREMENT,
    gameID int,
    userID int,
    points int,
    rebounds int,
    assists int,
    steals int,
    blocks int,
    turnovers int,
    minutesPlayed int,
    FOREIGN KEY (gameID) REFERENCES GameStat(gameID),
    FOREIGN KEY (userID) REFERENCES User(userID)
);

CREATE TABLE Review (
    reviewID int PRIMARY KEY AUTO_INCREMENT,
    courtID int,
    userID int,
    description TEXT,
    rating DECIMAL(2, 1),
    time timestamp,
    FOREIGN KEY (courtID) REFERENCES Court(courtID),
    FOREIGN KEY (userID) REFERENCES User(userID)
);

CREATE TABLE Notification (
    notificationID int PRIMARY KEY AUTO_INCREMENT,
    userID int,
    type ENUM('friend request', 'game invite', 'other'), -- Changed to ENUM for type
    content TEXT,
    sent timestamp,
    FOREIGN KEY (userID) REFERENCES User(userID)
);


BEGIN TRANSACTION;

INSERT INTO UserType (userTypeID, typeName) VALUES (1, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (2, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (3, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (4, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (5, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (6, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (7, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (8, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (9, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (10, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (11, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (12, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (13, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (14, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (15, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (16, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (17, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (18, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (19, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (20, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (21, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (22, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (23, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (24, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (25, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (26, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (27, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (28, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (29, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (30, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (31, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (32, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (33, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (34, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (35, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (36, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (37, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (38, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (39, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (40, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (41, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (42, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (43, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (44, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (45, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (46, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (47, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (48, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (49, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (50, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (51, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (52, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (53, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (54, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (55, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (56, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (57, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (58, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (59, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (60, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (61, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (62, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (63, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (64, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (65, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (66, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (67, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (68, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (69, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (70, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (71, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (72, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (73, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (74, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (75, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (76, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (77, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (78, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (79, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (80, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (81, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (82, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (83, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (84, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (85, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (86, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (87, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (88, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (89, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (90, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (91, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (92, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (93, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (94, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (95, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (96, 'Member');
INSERT INTO UserType (userTypeID, typeName) VALUES (97, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (98, 'Trainer');
INSERT INTO UserType (userTypeID, typeName) VALUES (99, 'Admin');
INSERT INTO UserType (userTypeID, typeName) VALUES (100, 'Member');


INSERT INTO Address (addressID, addressType, state, zip, city, street) VALUES 
(1, 'Court', 'California', '90210', 'Beverly Hills', '123 Sunset Blvd'),
(2, 'Home', 'New York', '10001', 'New York', '456 Broadway Ave'),
(3, 'Court', 'Texas', '73301', 'Austin', '789 Lone Star Dr'),
(4, 'Court', 'Florida', '33101', 'Miami', '101 Ocean Dr'),
(5, 'Home', 'Illinois', '60601', 'Chicago', '102 Michigan Ave'),
(6, 'Court', 'California', '94102', 'San Francisco', '303 Golden Gate St'),
(7, 'Court', 'Nevada', '89109', 'Las Vegas', '404 Vegas Strip'),
(8, 'Home', 'Arizona', '85001', 'Phoenix', '505 Desert Blvd'),
(9, 'Court', 'Ohio', '44101', 'Cleveland', '606 Rock and Roll Dr'),
(10, 'Court', 'Georgia', '30301', 'Atlanta', '707 Peachtree St'),
(11, 'Home', 'North Carolina', '27501', 'Apex', '808 Sweetwater Ln'),
(12, 'Court', 'Washington', '98101', 'Seattle', '909 Pike St'),
(13, 'Court', 'Massachusetts', '02108', 'Boston', '101 Beacon Hill Rd'),
(14, 'Home', 'Pennsylvania', '19101', 'Philadelphia', '202 Liberty Ln'),
(15, 'Court', 'Michigan', '48201', 'Detroit', '303 Motor City Blvd'),
(16, 'Court', 'Tennessee', '37201', 'Nashville', '404 Music Row'),
(17, 'Home', 'Colorado', '80201', 'Denver', '505 Rocky Mountain St'),
(18, 'Court', 'Oregon', '97201', 'Portland', '606 Rose City Rd'),
(19, 'Court', 'Indiana', '46201', 'Indianapolis', '707 Circle Center Ave'),
(20, 'Home', 'Wisconsin', '53701', 'Madison', '808 Badger Dr'),
(21, 'Court', 'Minnesota', '55401', 'Minneapolis', '909 Twin City Rd'),
(22, 'Home', 'Missouri', '63101', 'St. Louis', '101 Gateway Blvd'),
(23, 'Court', 'Kansas', '67201', 'Wichita', '202 Sunflower Ln'),
(24, 'Home', 'Nevada', '89501', 'Reno', '303 Silver State St'),
(25, 'Court', 'Alabama', '35201', 'Birmingham', '404 Iron City Blvd'),
(26, 'Court', 'Virginia', '23218', 'Richmond', '505 Monument Ave'),
(27, 'Home', 'South Carolina', '29401', 'Charleston', '606 Rainbow Row'),
(28, 'Court', 'Kentucky', '40201', 'Louisville', '707 Derby City Rd'),
(29, 'Court', 'Texas', '77001', 'Houston', '808 Space City Blvd'),
(30, 'Home', 'Utah', '84101', 'Salt Lake City', '909 Temple Square'),
(31, 'Court', 'California', '92101', 'San Diego', '101 Gaslamp St'),
(32, 'Home', 'Florida', '32801', 'Orlando', '202 Disney Dr'),
(33, 'Court', 'New York', '14604', 'Rochester', '303 Kodak Ln'),
(34, 'Home', 'Ohio', '45201', 'Cincinnati', '404 Queen City Blvd'),
(35, 'Court', 'Georgia', '31401', 'Savannah', '505 River St'),
(36, 'Court', 'Louisiana', '70112', 'New Orleans', '606 Bourbon St'),
(37, 'Home', 'Mississippi', '39201', 'Jackson', '707 Magnolia Blvd'),
(38, 'Court', 'Arkansas', '72201', 'Little Rock', '808 Natural State Dr'),
(39, 'Court', 'Oklahoma', '73101', 'Oklahoma City', '909 Bricktown St'),
(40, 'Home', 'New Mexico', '87501', 'Santa Fe', '101 Canyon Rd'),
(41, 'Court', 'Arizona', '85701', 'Tucson', '202 Cactus Blvd'),
(42, 'Home', 'Hawaii', '96801', 'Honolulu', '303 Paradise Ln'),
(43, 'Court', 'Alaska', '99501', 'Anchorage', '404 Last Frontier Rd'),
(44, 'Home', 'Montana', '59101', 'Billings', '505 Big Sky Blvd'),
(45, 'Court', 'Wyoming', '82001', 'Cheyenne', '606 Cowboy Dr'),
(46, 'Home', 'Idaho', '83701', 'Boise', '707 Potato Ln'),
(47, 'Court', 'North Dakota', '58102', 'Fargo', '808 Prairie Ave'),
(48, 'Court', 'South Dakota', '57101', 'Sioux Falls', '909 Falls Park Blvd'),
(49, 'Home', 'Nebraska', '68101', 'Omaha', '101 Cornhusker Dr'),
(50, 'Court', 'Iowa', '50301', 'Des Moines', '202 Hawkeye Blvd'),
(51, 'Court', 'Texas', '75201', 'Dallas', '303 Big D Blvd'),
(52, 'Home', 'Nevada', '89030', 'Henderson', '404 Green Valley Pkwy'),
(53, 'Court', 'Florida', '34101', 'Naples', '505 Gulf Coast Dr'),
(54, 'Court', 'Oregon', '97401', 'Eugene', '606 Emerald St'),
(55, 'Home', 'Kansas', '66601', 'Topeka', '707 Capital Blvd'),
(56, 'Court', 'Indiana', '46801', 'Fort Wayne', '808 Summit City Rd'),
(57, 'Home', 'Illinois', '62701', 'Springfield', '909 Lincoln Ave'),
(58, 'Court', 'Texas', '79901', 'El Paso', '101 Sun City Blvd'),
(59, 'Court', 'Georgia', '31901', 'Columbus', '202 Chattahoochee Dr'),
(60, 'Home', 'Alabama', '36801', 'Auburn', '303 Tiger Blvd');
(61, 'Court', 'Kentucky', '40501', 'Lexington', '404 Bluegrass Rd'),
(62, 'Home', 'Colorado', '80901', 'Colorado Springs', '505 Pikes Peak Ln'),
(63, 'Court', 'Missouri', '64101', 'Kansas City', '606 BBQ Blvd'),
(64, 'Court', 'Virginia', '22003', 'Annandale', '707 Historic Blvd'),
(65, 'Home', 'Utah', '84401', 'Ogden', '808 Wasatch Ave'),
(66, 'Court', 'Nevada', '89406', 'Fallon', '909 High Desert Rd'),
(67, 'Court', 'Arizona', '85201', 'Mesa', '101 Valley of the Sun Blvd'),
(68, 'Home', 'New Mexico', '88001', 'Las Cruces', '202 White Sands Ln'),
(69, 'Court', 'California', '95814', 'Sacramento', '303 Capitol Rd'),
(70, 'Home', 'Texas', '76101', 'Fort Worth', '404 Cowtown Blvd'),
(71, 'Court', 'Florida', '32901', 'Melbourne', '505 Space Coast Dr'),
(72, 'Court', 'Ohio', '43601', 'Toledo', '606 Glass City Rd'),
(73, 'Home', 'Indiana', '47401', 'Bloomington', '707 Hoosier Ln'),
(74, 'Court', 'Tennessee', '37901', 'Knoxville', '808 Rocky Top Blvd'),
(75, 'Court', 'Louisiana', '70401', 'Hammond', '909 Bayou Dr'),
(76, 'Home', 'North Carolina', '27601', 'Raleigh', '101 Capital City Rd'),
(77, 'Court', 'South Carolina', '29601', 'Greenville', '202 Upstate Blvd'),
(78, 'Home', 'Georgia', '31024', 'Eatonton', '303 Lake Oconee Dr'),
(79, 'Court', 'Mississippi', '38701', 'Greenville', '404 Delta Rd'),
(80, 'Home', 'Alabama', '36601', 'Mobile', '505 Azalea City Rd'),
(81, 'Court', 'Kentucky', '42301', 'Owensboro', '606 Bourbon Blvd'),
(82, 'Court', 'Arkansas', '72601', 'Harrison', '707 Ozark Ln'),
(83, 'Home', 'Oklahoma', '74001', 'Broken Arrow', '808 Red River Rd'),
(84, 'Court', 'Montana', '59001', 'Absarokee', '909 Mountain View Blvd'),
(85, 'Home', 'North Dakota', '58501', 'Bismarck', '101 Prairie Star Ln'),
(86, 'Court', 'South Dakota', '57701', 'Rapid City', '202 Black Hills Dr'),
(87, 'Home', 'Idaho', '83401', 'Idaho Falls', '303 Snake River Blvd'),
(88, 'Court', 'Wyoming', '82801', 'Sheridan', '404 Big Horn Rd'),
(89, 'Home', 'Nebraska', '68102', 'Lincoln', '505 Cornhusker Blvd'),
(90, 'Court', 'Iowa', '52001', 'Dubuque', '606 Bluffs Blvd'),
(91, 'Home', 'Minnesota', '56301', 'St. Cloud', '707 Granite City Rd'),
(92, 'Court', 'Wisconsin', '54701', 'Eau Claire', '808 Clearwater Rd'),
(93, 'Court', 'Michigan', '49701', 'Mackinaw City', '909 Bridge Rd'),
(94, 'Home', 'Illinois', '61801', 'Urbana', '101 Illini Blvd'),
(95, 'Court', 'Indiana', '46301', 'Valparaiso', '202 Dunes Rd'),
(96, 'Home', 'Ohio', '43201', 'Columbus', '303 Buckeye Blvd'),
(97, 'Court', 'Pennsylvania', '15201', 'Pittsburgh', '404 Steel City Ln'),
(98, 'Home', 'New York', '12201', 'Albany', '505 Empire State Blvd'),
(99, 'Court', 'New Jersey', '08601', 'Trenton', '606 Garden State Dr'),
(100, 'Home', 'Connecticut', '06501', 'New Haven', '707 Elm City Blvd');

INSERT INTO Event (eventID, eventName, eventDate, eventType, eventDescription) VALUES
(1, 'Summer Basketball Game', '2025-06-15', 'Game', 'Friendly summer game'),
(2, 'Weekly Practice', '2025-01-30', 'Practice', 'Regular practice session'),
(3, 'Annual Tournament', '2025-04-22', 'Tournament', 'Annual charity tournament'),
(4, 'Night Game Special', '2025-03-12', 'Game', 'Late-night competitive game'),
(5, 'Holiday Basketball Tournament', '2025-12-25', 'Tournament', 'Christmas basketball tournament'),
(6, 'Outdoor Scrimmage', '2025-05-01', 'Game', 'Scrimmage at the park'),
(7, 'Pre-Season Practice', '2025-08-10', 'Practice', 'First practice before the season starts'),
(8, 'Spring Showcase', '2025-04-05', 'Game', 'Spring showcase game'),
(9, 'End of Year Tournament', '2025-06-18', 'Tournament', 'End of year basketball tournament'),
(10, 'High School Game Night', '2025-02-15', 'Game', 'Game with local high school teams'),
(11, 'All-Star Game', '2025-07-20', 'Game', 'Special all-star basketball game'),
(12, 'Summer Basketball Skills Camp', '2025-06-07', 'Practice', 'Skills camp for summer training'),
(13, 'Youth League Tournament', '2025-09-25', 'Tournament', 'Youth basketball league tournament'),
(14, 'Morning Practice', '2025-01-27', 'Practice', 'Early morning practice session'),
(15, 'Team Training', '2025-10-01', 'Practice', 'Training for team strategies'),
(16, 'City Championship', '2025-05-22', 'Tournament', 'City-wide basketball championship'),
(17, 'Inter-Squad Game', '2025-03-28', 'Game', 'Friendly game between team members'),
(18, 'Holiday Practice', '2025-12-05', 'Practice', 'Holiday-themed practice session'),
(19, 'Spring Invitational', '2025-04-28', 'Tournament', 'Spring invitation basketball event'),
(20, 'Open Court Session', '2025-02-07', 'Game', 'Open court game for all skill levels'),
(21, 'Fundraiser Tournament', '2025-07-10', 'Tournament', 'Tournament to raise funds for charity'),
(22, 'Night League Game', '2025-03-30', 'Game', 'Evening game for local league'),
(23, 'Winter Practice', '2025-12-12', 'Practice', 'Indoor practice during winter season'),
(24, 'Battle of the Rivals', '2025-05-15', 'Game', 'Rivalry game against a local team'),
(25, 'Team Meet-Up', '2025-04-15', 'Practice', 'Team meeting and strategy practice'),
(26, 'Weekend Tournament', '2025-06-21', 'Tournament', 'Weekend basketball tournament'),
(27, 'Challenge Game', '2025-02-11', 'Game', 'Challenge game against top team'),
(28, 'Skills Development Camp', '2025-08-18', 'Practice', 'Camp for improving basketball skills'),
(29, 'Annual Spring Classic', '2025-04-10', 'Tournament', 'Annual spring basketball classic'),
(30, 'Basketball Carnival', '2025-10-10', 'Tournament', 'Carnival-themed basketball tournament'),
(31, 'Winter Skills Practice', '2025-01-15', 'Practice', 'Winter training for players'),
(32, 'Charity All-Star Game', '2025-12-01', 'Game', 'Special all-star game for charity'),
(33, 'Regional Finals', '2025-05-30', 'Tournament', 'Regional finals for local teams'),
(34, 'Early Morning Scrimmage', '2025-02-25', 'Game', 'Early morning team scrimmage'),
(35, 'Summer Training Camp', '2025-07-05', 'Practice', 'Training camp for summer basketball season'),
(36, 'Neighborhood Game', '2025-06-10', 'Game', 'Friendly neighborhood basketball game'),
(37, 'Holiday Game Night', '2025-11-20', 'Game', 'Game to celebrate the holiday season'),
(38, 'Mid-Season Scrimmage', '2025-03-05', 'Game', 'Scrimmage during the mid-season break'),
(39, 'End of Season Tournament', '2025-06-30', 'Tournament', 'Tournament to end the season'),
(40, 'Pre-Game Warm-Up', '2025-04-20', 'Practice', 'Team warm-up before the game'),
(41, 'International Tournament', '2025-09-10', 'Tournament', 'International basketball tournament'),
(42, 'Team Bonding Game', '2025-02-18', 'Game', 'Game to build team chemistry'),
(43, 'Christmas Scrimmage', '2025-12-24', 'Game', 'Friendly Christmas-themed scrimmage'),
(44, 'Basketball Skills Showcase', '2025-08-25', 'Game', 'Showcase of basketball skills'),
(45, 'League Finals', '2025-05-17', 'Tournament', 'Finals for the local league'),
(46, 'Outdoor Practice', '2025-07-30', 'Practice', 'Outdoor practice session'),
(47, 'Tournament of Champions', '2025-11-10', 'Tournament', 'Annual champions tournament'),
(48, 'Basketball Movie Night', '2025-09-05', 'Game', 'Basketball-themed movie night'),
(49, 'All-Team Practice', '2025-10-03', 'Practice', 'All-team practice session'),
(50, 'End of Summer Tournament', '2025-08-15', 'Tournament', 'Tournament marking the end of summer'),
(51, 'Training Day', '2025-01-12', 'Practice', 'Day focused on specific basketball drills'),
(52, 'Friendly Neighborhood Game', '2025-06-05', 'Game', 'Friendly game for all skill levels'),
(53, 'Holiday Skills Training', '2025-12-18', 'Practice', 'Holiday training for improving skills'),
(54, 'Summer Night Game', '2025-07-25', 'Game', 'Night game under the summer sky'),
(55, 'Basketball Championship', '2025-05-25', 'Tournament', 'Championship for local teams'),
(56, 'Weekend Training Camp', '2025-03-15', 'Practice', 'Weekend intensive training session'),
(57, 'Christmas Tournament', '2025-12-15', 'Tournament', 'Christmas-themed basketball tournament'),
(58, 'Fast Break Game', '2025-04-25', 'Game', 'High-paced friendly game'),
(59, 'Winter Scrimmage', '2025-01-20', 'Game', 'Winter scrimmage with local teams'),
(60, 'All-Star Challenge', '2025-07-12', 'Game', 'Challenge game for all-star players'),
(61, 'Spring Basketball Tournament', '2025-05-07', 'Tournament', 'Springtime basketball tournament'),
(62, 'Rivalry Practice', '2025-06-01', 'Practice', 'Practice session before the rivalry game'),
(63, 'Fundraiser Game', '2025-10-25', 'Game', 'Game organized for fundraising'),
(64, 'Community Practice', '2025-09-01', 'Practice', 'Open practice for the community'),
(65, 'Season Kick-Off Tournament', '2025-11-05', 'Tournament', 'Tournament to kick-off the season'),
(66, 'Local League Game', '2025-02-01', 'Game', 'Local league game against rival team'),
(67, 'Morning Skills Training', '2025-01-10', 'Practice', 'Skills training session in the morning'),
(68, 'Weekend Basketball Fest', '2025-08-22', 'Tournament', 'Weekend fest with basketball events'),
(69, 'Spring Training Camp', '2025-04-12', 'Practice', 'Training camp for the spring season'),
(70, 'High School Tournament', '2025-10-05', 'Tournament', 'High school tournament with local teams'),
(71, 'Team Strategy Practice', '2025-03-25', 'Practice', 'Practice for team strategy development'),
(72, 'Basketball Scrimmage Series', '2025-06-25', 'Game', 'Series of friendly scrimmages'),
(73, 'Charity Skills Tournament', '2025-07-15', 'Tournament', 'Skills competition for charity'),
(74, 'Pre-Game Strategy Meeting', '2025-05-10', 'Practice', 'Strategy meeting before the game'),
(75, 'End of Year Scrimmage', '2025-06-03', 'Game', 'Scrimmage marking the end of the year'),
(76, 'Winter Tournament', '2025-12-30', 'Tournament', 'Winter break basketball tournament'),
(77, 'Mid-Season Invitational', '2025-03-18', 'Tournament', 'Invitational tournament during mid-season'),
(78, 'Pre-Season Scrimmage', '2025-08-05', 'Game', 'Scrimmage before the season starts'),
(79, 'Local High School Scrimmage', '2025-02-28', 'Game', 'Scrimmage with local high school team'),
(80, 'Summer Basketball Camp', '2025-06-20', 'Practice', 'Camp focused on improving basketball skills'),
(81, 'Weekly Scrimmage', '2025-03-02', 'Game', 'Regular weekly scrimmage session'),
(82, 'Annual All-Star Tournament', '2025-04-28', 'Tournament', 'Annual all-star basketball tournament'),
(83, 'Community League Game', '2025-07-07', 'Game', 'Game for community league'),
(84, 'Spring League Scrimmage', '2025-05-08', 'Game', 'Scrimmage for the spring league'),
(85, 'Holiday Tournament', '2025-12-10', 'Tournament', 'Basketball tournament for the holidays'),
(86, 'Night Practice', '2025-01-30', 'Practice', 'Late night practice session'),
(87, 'Championship Game', '2025-05-23', 'Game', 'Game to determine the champion'),
(88, 'Outdoor Summer Tournament', '2025-07-21', 'Tournament', 'Outdoor tournament during the summer'),
(89, 'Team Skills Practice', '2025-02-20', 'Practice', 'Focused skills practice for team members'),
(90, 'Spring Scrimmage', '2025-04-07', 'Game', 'Springtime friendly scrimmage game'),
(91, 'Basketball Challenge', '2025-08-28', 'Game', 'Competitive basketball challenge'),
(92, 'Skills Showcase Tournament', '2025-09-12', 'Tournament', 'Showcase tournament for basketball skills'),
(93, 'Holiday Practice Camp', '2025-12-03', 'Practice', 'Camp to hone skills during the holidays'),
(94, 'Summer Practice Series', '2025-06-12', 'Practice', 'Series of summer training sessions'),
(95, 'Mid-Summer Basketball Tournament', '2025-07-15', 'Tournament', 'Mid-summer basketball competition'),
(96, 'Basketball Skills League', '2025-02-14', 'Game', 'League for basketball skills challenges'),
(97, 'End of Season Scrimmage', '2025-06-28', 'Game', 'Scrimmage marking the end of the season'),
(98, 'Training & Development Camp', '2025-03-10', 'Practice', 'Training camp for player development'),
(99, 'Spring Finals Tournament', '2025-04-30', 'Tournament', 'Finals tournament for the spring season'),
(100, 'Fall Practice Camp', '2025-09-20', 'Practice', 'Camp before the fall season starts');

INSERT INTO Friendship (friendshipID, status, creationDate) VALUES
(1, 'accepted', '2025-01-15'),
(2, 'pending', '2025-01-18'),
(3, 'declined', '2025-01-20'),
(4, 'accepted', '2025-01-22'),
(5, 'pending', '2025-01-23'),
(6, 'accepted', '2025-01-24'),
(7, 'declined', '2025-01-25'),
(8, 'accepted', '2025-01-26'),
(9, 'pending', '2025-01-27'),
(10, 'declined', '2025-01-28'),
(11, 'accepted', '2025-01-30'),
(12, 'pending', '2025-02-01'),
(13, 'declined', '2025-02-02'),
(14, 'accepted', '2025-02-03'),
(15, 'pending', '2025-02-04'),
(16, 'declined', '2025-02-05'),
(17, 'accepted', '2025-02-06'),
(18, 'pending', '2025-02-08'),
(19, 'declined', '2025-02-09'),
(20, 'accepted', '2025-02-10'),
(21, 'pending', '2025-02-12'),
(22, 'declined', '2025-02-13'),
(23, 'accepted', '2025-02-14'),
(24, 'pending', '2025-02-15'),
(25, 'declined', '2025-02-16'),
(26, 'accepted', '2025-02-17'),
(27, 'pending', '2025-02-19'),
(28, 'declined', '2025-02-20'),
(29, 'accepted', '2025-02-21'),
(30, 'pending', '2025-02-22'),
(31, 'declined', '2025-02-23'),
(32, 'accepted', '2025-02-24'),
(33, 'pending', '2025-02-26'),
(34, 'declined', '2025-02-27'),
(35, 'accepted', '2025-02-28'),
(36, 'pending', '2025-03-01'),
(37, 'declined', '2025-03-02'),
(38, 'accepted', '2025-03-03'),
(39, 'pending', '2025-03-05'),
(40, 'declined', '2025-03-06'),
(41, 'accepted', '2025-03-07'),
(42, 'pending', '2025-03-08'),
(43, 'declined', '2025-03-09'),
(44, 'accepted', '2025-03-10'),
(45, 'pending', '2025-03-12'),
(46, 'declined', '2025-03-13'),
(47, 'accepted', '2025-03-14'),
(48, 'pending', '2025-03-15'),
(49, 'declined', '2025-03-16'),
(50, 'accepted', '2025-03-17'),
(51, 'pending', '2025-03-19'),
(52, 'declined', '2025-03-20'),
(53, 'accepted', '2025-03-21'),
(54, 'pending', '2025-03-22'),
(55, 'declined', '2025-03-23'),
(56, 'accepted', '2025-03-24'),
(57, 'pending', '2025-03-26'),
(58, 'declined', '2025-03-27'),
(59, 'accepted', '2025-03-28'),
(60, 'pending', '2025-03-29'),
(61, 'declined', '2025-03-30'),
(62, 'accepted', '2025-04-01'),
(63, 'pending', '2025-04-02'),
(64, 'declined', '2025-04-03'),
(65, 'accepted', '2025-04-04'),
(66, 'pending', '2025-04-05'),
(67, 'declined', '2025-04-06'),
(68, 'accepted', '2025-04-07'),
(69, 'pending', '2025-04-08'),
(70, 'declined', '2025-04-09'),
(71, 'accepted', '2025-04-10'),
(72, 'pending', '2025-04-12'),
(73, 'declined', '2025-04-13'),
(74, 'accepted', '2025-04-14'),
(75, 'pending', '2025-04-15'),
(76, 'declined', '2025-04-16'),
(77, 'accepted', '2025-04-17'),
(78, 'pending', '2025-04-18'),
(79, 'declined', '2025-04-19'),
(80, 'accepted', '2025-04-20'),
(81, 'pending', '2025-04-21'),
(82, 'declined', '2025-04-22'),
(83, 'accepted', '2025-04-23'),
(84, 'pending', '2025-04-24'),
(85, 'declined', '2025-04-25'),
(86, 'accepted', '2025-04-26'),
(87, 'pending', '2025-04-27'),
(88, 'declined', '2025-04-28'),
(89, 'accepted', '2025-04-29'),
(90, 'pending', '2025-05-01'),
(91, 'declined', '2025-05-02'),
(92, 'accepted', '2025-05-03'),
(93, 'pending', '2025-05-04'),
(94, 'declined', '2025-05-05'),
(95, 'accepted', '2025-05-06'),
(96, 'pending', '2025-05-07'),
(97, 'declined', '2025-05-08'),
(98, 'accepted', '2025-05-09'),
(99, 'pending', '2025-05-10'),
(100, 'declined', '2025-05-11');

INSERT INTO Team (teamID, teamName, createdAt, updatedAt) VALUES
(1, 'Wildcats', '2025-01-10', '2025-01-10'),
(2, 'Bulls', '2025-01-12', '2025-01-12'),
(3, 'Lions', '2025-01-14', '2025-01-14'),
(4, 'Hawks', '2025-01-16', '2025-01-16'),
(5, 'Eagles', '2025-01-18', '2025-01-18'),
(6, 'Sharks', '2025-01-20', '2025-01-20'),
(7, 'Tigers', '2025-01-22', '2025-01-22'),
(8, 'Wolves', '2025-01-24', '2025-01-24'),
(9, 'Panthers', '2025-01-26', '2025-01-26'),
(10, 'Raptors', '2025-01-28', '2025-01-28'),
(11, 'Dragons', '2025-01-30', '2025-01-30'),
(12, 'Falcons', '2025-02-01', '2025-02-01'),
(13, 'Knights', '2025-02-03', '2025-02-03'),
(14, 'Bison', '2025-02-05', '2025-02-05'),
(15, 'Coyotes', '2025-02-07', '2025-02-07'),
(16, 'Rams', '2025-02-09', '2025-02-09'),
(17, 'Seahawks', '2025-02-11', '2025-02-11'),
(18, 'Vipers', '2025-02-13', '2025-02-13'),
(19, 'Bears', '2025-02-15', '2025-02-15'),
(20, 'Wolverines', '2025-02-17', '2025-02-17'),
(21, 'Cobras', '2025-02-19', '2025-02-19'),
(22, 'Warriors', '2025-02-21', '2025-02-21'),
(23, 'Stingrays', '2025-02-23', '2025-02-23'),
(24, 'Cheetahs', '2025-02-25', '2025-02-25'),
(25, 'Rhinos', '2025-02-27', '2025-02-27'),
(26, 'Titans', '2025-03-01', '2025-03-01'),
(27, 'Vikings', '2025-03-03', '2025-03-03'),
(28, 'Leopards', '2025-03-05', '2025-03-05'),
(29, 'Bulls', '2025-03-07', '2025-03-07'),
(30, 'Cavaliers', '2025-03-09', '2025-03-09'),
(31, 'Crusaders', '2025-03-11', '2025-03-11'),
(32, 'Warlocks', '2025-03-13', '2025-03-13'),
(33, 'Phoenix', '2025-03-15', '2025-03-15'),
(34, 'Grizzlies', '2025-03-17', '2025-03-17'),
(35, 'Thunder', '2025-03-19', '2025-03-19'),
(36, 'Stallions', '2025-03-21', '2025-03-21'),
(37, 'Mustangs', '2025-03-23', '2025-03-23'),
(38, 'Mavericks', '2025-03-25', '2025-03-25'),
(39, 'Rebels', '2025-03-27', '2025-03-27'),
(40, 'Pumas', '2025-03-29', '2025-03-29'),
(41, 'Pirates', '2025-03-31', '2025-03-31'),
(42, 'Tornadoes', '2025-04-02', '2025-04-02'),
(43, 'Hurricanes', '2025-04-04', '2025-04-04'),
(44, 'Lynx', '2025-04-06', '2025-04-06'),
(45, 'Cougars', '2025-04-08', '2025-04-08'),
(46, 'Pandas', '2025-04-10', '2025-04-10'),
(47, 'Gators', '2025-04-12', '2025-04-12'),
(48, 'Wolves', '2025-04-14', '2025-04-14'),
(49, 'Eagles', '2025-04-16', '2025-04-16'),
(50, 'Bisons', '2025-04-18', '2025-04-18'),
(51, 'Zebras', '2025-04-20', '2025-04-20'),
(52, 'Owls', '2025-04-22', '2025-04-22'),
(53, 'Tigers', '2025-04-24', '2025-04-24'),
(54, 'Gryphons', '2025-04-26', '2025-04-26'),
(55, 'Scorpions', '2025-04-28', '2025-04-28'),
(56, 'Sharks', '2025-04-30', '2025-04-30'),
(57, 'Chameleons', '2025-05-02', '2025-05-02'),
(58, 'Lions', '2025-05-04', '2025-05-04'),
(59, 'Wolverines', '2025-05-06', '2025-05-06'),
(60, 'Lynxes', '2025-05-08', '2025-05-08'),
(61, 'Foxes', '2025-05-10', '2025-05-10'),
(62, 'Falcons', '2025-05-12', '2025-05-12'),
(63, 'Dragons', '2025-05-14', '2025-05-14'),
(64, 'Sparrows', '2025-05-16', '2025-05-16'),
(65, 'Tigers', '2025-05-18', '2025-05-18'),
(66, 'Snakes', '2025-05-20', '2025-05-20'),
(67, 'Pumas', '2025-05-22', '2025-05-22'),
(68, 'Bears', '2025-05-24', '2025-05-24'),
(69, 'Sharks', '2025-05-26', '2025-05-26'),
(70, 'Cheetahs', '2025-05-28', '2025-05-28'),
(71, 'Rams', '2025-05-30', '2025-05-30'),
(72, 'Gryphons', '2025-06-01', '2025-06-01'),
(73, 'Vikings', '2025-06-03', '2025-06-03'),
(74, 'Raptors', '2025-06-05', '2025-06-05'),
(75, 'Lions', '2025-06-07', '2025-06-07'),
(76, 'Ocelots', '2025-06-09', '2025-06-09'),
(77, 'Bison', '2025-06-11', '2025-06-11'),
(78, 'Falcons', '2025-06-13', '2025-06-13'),
(79, 'Penguins', '2025-06-15', '2025-06-15'),
(80, 'Cougars', '2025-06-17', '2025-06-17'),
(81, 'Warhawks', '2025-06-19', '2025-06-19'),
(82, 'Panthers', '2025-06-21', '2025-06-21'),
(83, 'Titans', '2025-06-23', '2025-06-23'),
(84, 'Ravens', '2025-06-25', '2025-06-25'),
(85, 'Eagles', '2025-06-27', '2025-06-27'),
(86, 'Hawks', '2025-06-29', '2025-06-29'),
(87, 'Dragons', '2025-07-01', '2025-07-01'),
(88, 'Bears', '2025-07-03', '2025-07-03'),
(89, 'Vultures', '2025-07-05', '2025-07-05'),
(90, 'Jaguar', '2025-07-07', '2025-07-07'),
(91, 'Cheetahs', '2025-07-09', '2025-07-09'),
(92, 'Wolves', '2025-07-11', '2025-07-11'),
(93, 'Tigers', '2025-07-13', '2025-07-13'),
(94, 'Lynx', '2025-07-15', '2025-07-15'),
(95, 'Coyotes', '2025-07-17', '2025-07-17'),
(96, 'Bison', '2025-07-19', '2025-07-19'),
(97, 'Dragons', '2025-07-21', '2025-07-21'),
(98, 'Sharks', '2025-07-23', '2025-07-23'),
(99, 'Lions', '2025-07-25', '2025-07-25'),
(100, 'Phoenix', '2025-07-27', '2025-07-27');

INSERT INTO GameStat (date, gameType, createdAt, updatedAt) VALUES
('2025-01-10', '5v5', '2025-01-10 10:00:00', '2025-01-10 10:00:00'),
('2025-01-12', '1v1', '2025-01-12 11:00:00', '2025-01-12 11:00:00'),
('2025-01-14', '2v2', '2025-01-14 12:00:00', '2025-01-14 12:00:00'),
('2025-01-16', '3v3', '2025-01-16 13:00:00', '2025-01-16 13:00:00'),
('2025-01-18', '4v4', '2025-01-18 14:00:00', '2025-01-18 14:00:00'),
('2025-01-20', '5v5', '2025-01-20 15:00:00', '2025-01-20 15:00:00'),
('2025-01-22', 'king of the court', '2025-01-22 16:00:00', '2025-01-22 16:00:00'),
('2025-01-24', 'pig', '2025-01-24 17:00:00', '2025-01-24 17:00:00'),
('2025-01-26', '3v3', '2025-01-26 18:00:00', '2025-01-26 18:00:00'),
('2025-01-28', '2v2', '2025-01-28 19:00:00', '2025-01-28 19:00:00'),
('2025-01-30', '5v5', '2025-01-30 20:00:00', '2025-01-30 20:00:00'),
('2025-02-01', '21', '2025-02-01 21:00:00', '2025-02-01 21:00:00'),
('2025-02-03', 'other', '2025-02-03 22:00:00', '2025-02-03 22:00:00'),
('2025-02-05', 'king of the court', '2025-02-05 23:00:00', '2025-02-05 23:00:00'),
('2025-02-07', '3v3', '2025-02-07 09:00:00', '2025-02-07 09:00:00'),
('2025-02-09', '4v4', '2025-02-09 10:00:00', '2025-02-09 10:00:00'),
('2025-02-11', '1v1', '2025-02-11 11:00:00', '2025-02-11 11:00:00'),
('2025-02-13', '21', '2025-02-13 12:00:00', '2025-02-13 12:00:00'),
('2025-02-15', 'horse', '2025-02-15 13:00:00', '2025-02-15 13:00:00'),
('2025-02-17', '5v5', '2025-02-17 14:00:00', '2025-02-17 14:00:00'),
('2025-02-19', '2v2', '2025-02-19 15:00:00', '2025-02-19 15:00:00'),
('2025-02-21', 'pig', '2025-02-21 16:00:00', '2025-02-21 16:00:00'),
('2025-02-23', '3v3', '2025-02-23 17:00:00', '2025-02-23 17:00:00'),
('2025-02-25', '4v4', '2025-02-25 18:00:00', '2025-02-25 18:00:00'),
('2025-02-27', '1v1', '2025-02-27 19:00:00', '2025-02-27 19:00:00'),
('2025-03-01', 'king of the court', '2025-03-01 20:00:00', '2025-03-01 20:00:00'),
('2025-03-03', 'horse', '2025-03-03 21:00:00', '2025-03-03 21:00:00'),
('2025-03-05', '2v2', '2025-03-05 22:00:00', '2025-03-05 22:00:00'),
('2025-03-07', '5v5', '2025-03-07 23:00:00', '2025-03-07 23:00:00'),
('2025-03-09', '3v3', '2025-03-09 09:00:00', '2025-03-09 09:00:00'),
('2025-03-11', '4v4', '2025-03-11 10:00:00', '2025-03-11 10:00:00'),
('2025-03-13', '21', '2025-03-13 11:00:00', '2025-03-13 11:00:00'),
('2025-03-15', 'king of the court', '2025-03-15 12:00:00', '2025-03-15 12:00:00'),
('2025-03-17', 'pig', '2025-03-17 13:00:00', '2025-03-17 13:00:00'),
('2025-03-19', '2v2', '2025-03-19 14:00:00', '2025-03-19 14:00:00'),
('2025-03-21', '1v1', '2025-03-21 15:00:00', '2025-03-21 15:00:00'),
('2025-03-23', 'other', '2025-03-23 16:00:00', '2025-03-23 16:00:00'),
('2025-03-25', '3v3', '2025-03-25 17:00:00', '2025-03-25 17:00:00'),
('2025-03-27', 'king of the court', '2025-03-27 18:00:00', '2025-03-27 18:00:00'),
('2025-03-29', 'pig', '2025-03-29 19:00:00', '2025-03-29 19:00:00'),
('2025-03-31', '2v2', '2025-03-31 20:00:00', '2025-03-31 20:00:00'),
('2025-04-02', 'horse', '2025-04-02 21:00:00', '2025-04-02 21:00:00'),
('2025-04-04', '1v1', '2025-04-04 22:00:00', '2025-04-04 22:00:00'),
('2025-04-06', '5v5', '2025-04-06 23:00:00', '2025-04-06 23:00:00'),
('2025-04-08', '4v4', '2025-04-08 09:00:00', '2025-04-08 09:00:00'),
('2025-04-10', 'king of the court', '2025-04-10 10:00:00', '2025-04-10 10:00:00'),
('2025-04-12', '3v3', '2025-04-12 11:00:00', '2025-04-12 11:00:00'),
('2025-04-14', 'pig', '2025-04-14 12:00:00', '2025-04-14 12:00:00'),
('2025-04-16', '2v2', '2025-04-16 13:00:00', '2025-04-16 13:00:00'),
('2025-04-18', 'horse', '2025-04-18 14:00:00', '2025-04-18 14:00:00'),
('2025-04-20', '5v5', '2025-04-20 15:00:00', '2025-04-20 15:00:00'),
('2025-04-22', '3v3', '2025-04-22 16:00:00', '2025-04-22 16:00:00'),
('2025-04-24', '1v1', '2025-04-24 17:00:00', '2025-04-24 17:00:00'),
('2025-04-26', '4v4', '2025-04-26 18:00:00', '2025-04-26 18:00:00'),
('2025-04-28', '21', '2025-04-28 19:00:00', '2025-04-28 19:00:00'),
('2025-04-30', 'other', '2025-04-30 20:00:00', '2025-04-30 20:00:00'),
('2025-05-02', 'king of the court', '2025-05-02 21:00:00', '2025-05-02 21:00:00'),
('2025-05-04', '2v2', '2025-05-04 22:00:00', '2025-05-04 22:00:00'),
('2025-05-06', '5v5', '2025-05-06 23:00:00', '2025-05-06 23:00:00'),
('2025-05-08', '3v3', '2025-05-08 09:00:00', '2025-05-08 09:00:00'),
('2025-05-10', '1v1', '2025-05-10 10:00:00', '2025-05-10 10:00:00'),
('2025-05-12', 'pig', '2025-05-12 11:00:00', '2025-05-12 11:00:00'),
('2025-05-14', 'horse', '2025-05-14 12:00:00', '2025-05-14 12:00:00'),
('2025-05-16', '2v2', '2025-05-16 13:00:00', '2025-05-16 13:00:00'),
('2025-05-18', 'king of the court', '2025-05-18 14:00:00', '2025-05-18 14:00:00'),
('2025-05-20', '5v5', '2025-05-20 15:00:00', '2025-05-20 15:00:00'),
('2025-05-22', '4v4', '2025-05-22 16:00:00', '2025-05-22 16:00:00'),
('2025-05-24', '3v3', '2025-05-24 17:00:00', '2025-05-24 17:00:00'),
('2025-05-26', '21', '2025-05-26 18:00:00', '2025-05-26 18:00:00'),
('2025-05-28', '2v2', '2025-05-28 19:00:00', '2025-05-28 19:00:00'),
('2025-05-30', 'horse', '2025-05-30 20:00:00', '2025-05-30 20:00:00'),
('2025-06-01', 'pig', '2025-06-01 21:00:00', '2025-06-01 21:00:00'),
('2025-06-03', '1v1', '2025-06-03 22:00:00', '2025-06-03 22:00:00'),
('2025-06-05', 'king of the court', '2025-06-05 23:00:00', '2025-06-05 23:00:00'),
('2025-06-07', '3v3', '2025-06-07 09:00:00', '2025-06-07 09:00:00'),
('2025-06-09', '5v5', '2025-06-09 10:00:00', '2025-06-09 10:00:00'),
('2025-06-11', '2v2', '2025-06-11 11:00:00', '2025-06-11 11:00:00'),
('2025-06-13', 'pig', '2025-06-13 12:00:00', '2025-06-13 12:00:00'),
('2025-06-15', '4v4', '2025-06-15 13:00:00', '2025-06-15 13:00:00'),
('2025-06-17', '1v1', '2025-06-17 14:00:00', '2025-06-17 14:00:00'),
('2025-06-19', 'horse', '2025-06-19 15:00:00', '2025-06-19 15:00:00'),
('2025-06-21', 'king of the court', '2025-06-21 16:00:00', '2025-06-21 16:00:00'),
('2025-06-23', '5v5', '2025-06-23 17:00:00', '2025-06-23 17:00:00'),
('2025-06-25', '3v3', '2025-06-25 18:00:00', '2025-06-25 18:00:00'),
('2025-06-27', 'pig', '2025-06-27 19:00:00', '2025-06-27 19:00:00'),
('2025-06-29', '2v2', '2025-06-29 20:00:00', '2025-06-29 20:00:00'),
('2025-07-01', 'king of the court', '2025-07-01 21:00:00', '2025-07-01 21:00:00'),
('2025-07-03', '5v5', '2025-07-03 22:00:00', '2025-07-03 22:00:00'),
('2025-07-05', '1v1', '2025-07-05 23:00:00', '2025-07-05 23:00:00'),
('2025-07-07', 'other', '2025-07-07 09:00:00', '2025-07-07 09:00:00'),
('2025-07-09', '4v4', '2025-07-09 10:00:00', '2025-07-09 10:00:00'),
('2025-07-11', '3v3', '2025-07-11 11:00:00', '2025-07-11 11:00:00'),
('2025-07-13', 'king of the court', '2025-07-13 12:00:00', '2025-07-13 12:00:00'),
('2025-07-15', '5v5', '2025-07-15 13:00:00', '2025-07-15 13:00:00'),
('2025-07-17', '2v2', '2025-07-17 14:00:00', '2025-07-17 14:00:00');

INSERT INTO User (userID, userTypeID, userName, userPassword, email, firstName, middleName, lastName, phoneNumber, addressID, dateOfBirth, userBio, accountCreatedDate, profilePicture) VALUES
(1, 1, 'john_doe', 'hashed_password1', 'john.doe@example.com', 'John', 'A', 'Doe', '555-0101', 1, '1990-05-15', 'Basketball enthusiast, love to play 5v5 games', '2025-01-01', 'http://example.com/profile1.jpg'),
(2, 1, 'jane_smith', 'hashed_password2', 'jane.smith@example.com', 'Jane', 'B', 'Smith', '555-0102', 2, '1989-07-20', 'Avid runner, enjoys practicing and games', '2025-01-02', 'http://example.com/profile2.jpg'),
(3, 2, 'alex_morris', 'hashed_password3', 'alex.morris@example.com', 'Alex', 'C', 'Morris', '555-0103', 3, '1992-03-18', 'Team player and coach', '2025-01-03', 'http://example.com/profile3.jpg'),
(4, 2, 'samuel_wilson', 'hashed_password4', 'samuel.wilson@example.com', 'Samuel', 'D', 'Wilson', '555-0104', 4, '1991-11-22', 'Love sports, especially basketball', '2025-01-04', 'http://example.com/profile4.jpg'),
(5, 3, 'emma_brown', 'hashed_password5', 'emma.brown@example.com', 'Emma', 'E', 'Brown', '555-0105', 5, '1993-01-05', 'Fitness coach, loves teaching others', '2025-01-05', 'http://example.com/profile5.jpg'),
(6, 3, 'michael_james', 'hashed_password6', 'michael.james@example.com', 'Michael', 'F', 'James', '555-0106', 6, '1987-12-12', 'Former player, now trainer', '2025-01-06', 'http://example.com/profile6.jpg'),
(7, 1, 'olivia_martin', 'hashed_password7', 'olivia.martin@example.com', 'Olivia', 'G', 'Martin', '555-0107', 7, '1990-04-15', 'Basketball is my passion', '2025-01-07', 'http://example.com/profile7.jpg'),
(8, 2, 'daniel_taylor', 'hashed_password8', 'daniel.taylor@example.com', 'Daniel', 'H', 'Taylor', '555-0108', 8, '1992-08-23', 'Looking to improve and join games', '2025-01-08', 'http://example.com/profile8.jpg'),
(9, 3, 'sophia_johnson', 'hashed_password9', 'sophia.johnson@example.com', 'Sophia', 'I', 'Johnson', '555-0109', 9, '1988-06-10', 'Professional trainer, focused on game strategies', '2025-01-09', 'http://example.com/profile9.jpg'),
(10, 2, 'lucas_white', 'hashed_password10', 'lucas.white@example.com', 'Lucas', 'J', 'White', '555-0110', 10, '1994-09-12', 'Basketball fanatic, game player', '2025-01-10', 'http://example.com/profile10.jpg'),
(11, 3, 'madison_clark', 'hashed_password11', 'madison.clark@example.com', 'Madison', 'K', 'Clark', '555-0111', 11, '1995-02-27', 'Basketball coach, loves teamwork', '2025-01-11', 'http://example.com/profile11.jpg'),
(12, 1, 'jack_davis', 'hashed_password12', 'jack.davis@example.com', 'Jack', 'L', 'Davis', '555-0112', 12, '1986-10-01', 'Enjoys playing basketball with friends', '2025-01-12', 'http://example.com/profile12.jpg'),
(13, 2, 'ella_moore', 'hashed_password13', 'ella.moore@example.com', 'Ella', 'M', 'Moore', '555-0113', 13, '1990-02-14', 'Love practicing basketball skills', '2025-01-13', 'http://example.com/profile13.jpg'),
(14, 3, 'lily_walker', 'hashed_password14', 'lily.walker@example.com', 'Lily', 'N', 'Walker', '555-0114', 14, '1994-06-21', 'Basketball coach and former player', '2025-01-14', 'http://example.com/profile14.jpg'),
(15, 1, 'ethan_harris', 'hashed_password15', 'ethan.harris@example.com', 'Ethan', 'O', 'Harris', '555-0115', 15, '1989-12-30', 'Player and fan of basketball', '2025-01-15', 'http://example.com/profile15.jpg'),
(16, 2, 'chloe_roberts', 'hashed_password16', 'chloe.roberts@example.com', 'Chloe', 'P', 'Roberts', '555-0116', 16, '1992-03-01', 'Great team player, love playing 3v3', '2025-01-16', 'http://example.com/profile16.jpg'),
(17, 1, 'william_lee', 'hashed_password17', 'william.lee@example.com', 'William', 'Q', 'Lee', '555-0117', 17, '1993-05-25', 'I love to practice basketball daily', '2025-01-17', 'http://example.com/profile17.jpg'),
(18, 3, 'sofia_kim', 'hashed_password18', 'sofia.kim@example.com', 'Sofia', 'R', 'Kim', '555-0118', 18, '1985-01-29', 'Experienced trainer, excited to help players improve', '2025-01-18', 'http://example.com/profile18.jpg'),
(19, 1, 'mason_garcia', 'hashed_password19', 'mason.garcia@example.com', 'Mason', 'S', 'Garcia', '555-0119', 19, '1996-11-13', 'Love sports, especially basketball', '2025-01-19', 'http://example.com/profile19.jpg'),
(20, 2, 'charlotte_hernandez', 'hashed_password20', 'charlotte.hernandez@example.com', 'Charlotte', 'T', 'Hernandez', '555-0120', 20, '1991-09-08', 'Passionate about basketball, looking for new teammates', '2025-01-20', 'http://example.com/profile20.jpg');
(21, 1, 'logan_evans', 'hashed_password21', 'logan.evans@example.com', 'Logan', 'U', 'Evans', '555-0121', 21, '1992-04-10', 'Love playing pickup games', '2025-01-21', 'http://example.com/profile21.jpg'),
(22, 2, 'michael_torres', 'hashed_password22', 'michael.torres@example.com', 'Michael', 'V', 'Torres', '555-0122', 22, '1988-01-22', 'Basketball coach, former college player', '2025-01-22', 'http://example.com/profile22.jpg'),
(23, 3, 'zara_jackson', 'hashed_password23', 'zara.jackson@example.com', 'Zara', 'W', 'Jackson', '555-0123', 23, '1995-07-30', 'Experienced coach, focused on skill development', '2025-01-23', 'http://example.com/profile23.jpg'),
(24, 1, 'henry_wilson', 'hashed_password24', 'henry.wilson@example.com', 'Henry', 'X', 'Wilson', '555-0124', 24, '1994-02-11', 'Always ready for a game of 5v5', '2025-01-24', 'http://example.com/profile24.jpg'),
(25, 2, 'victoria_scott', 'hashed_password25', 'victoria.scott@example.com', 'Victoria', 'Y', 'Scott', '555-0125', 25, '1993-09-06', 'Basketball trainer, loves working with new players', '2025-01-25', 'http://example.com/profile25.jpg'),
(26, 1, 'matthew_martinez', 'hashed_password26', 'matthew.martinez@example.com', 'Matthew', 'Z', 'Martinez', '555-0126', 26, '1991-11-18', 'Casual player, loves basketball', '2025-01-26', 'http://example.com/profile26.jpg'),
(27, 2, 'mia_rodriguez', 'hashed_password27', 'mia.rodriguez@example.com', 'Mia', 'A', 'Rodriguez', '555-0127', 27, '1990-05-30', 'Love basketball, coaching and playing', '2025-01-27', 'http://example.com/profile27.jpg'),
(28, 3, 'andrew_carter', 'hashed_password28', 'andrew.carter@example.com', 'Andrew', 'B', 'Carter', '555-0128', 28, '1994-08-05', 'Professional coach and mentor', '2025-01-28', 'http://example.com/profile28.jpg'),
(29, 1, 'olivia_thompson', 'hashed_password29', 'olivia.thompson@example.com', 'Olivia', 'C', 'Thompson', '555-0129', 29, '1992-06-01', 'Love playing in competitive games', '2025-01-29', 'http://example.com/profile29.jpg'),
(30, 2, 'joshua_miller', 'hashed_password30', 'joshua.miller@example.com', 'Joshua', 'D', 'Miller', '555-0130', 30, '1993-10-18', 'College basketball player turned trainer', '2025-01-30', 'http://example.com/profile30.jpg'),
(31, 1, 'amanda_davis', 'hashed_password31', 'amanda.davis@example.com', 'Amanda', 'E', 'Davis', '555-0131', 31, '1995-04-12', 'Love playing basketball with my friends', '2025-01-31', 'http://example.com/profile31.jpg'),
(32, 2, 'kaitlyn_robinson', 'hashed_password32', 'kaitlyn.robinson@example.com', 'Kaitlyn', 'F', 'Robinson', '555-0132', 32, '1990-08-25', 'Basketball coach with a focus on training', '2025-02-01', 'http://example.com/profile32.jpg'),
(33, 3, 'jacob_martin', 'hashed_password33', 'jacob.martin@example.com', 'Jacob', 'G', 'Martin', '555-0133', 33, '1993-12-10', 'Basketball trainer and motivator', '2025-02-02', 'http://example.com/profile33.jpg'),
(34, 1, 'madeline_evans', 'hashed_password34', 'madeline.evans@example.com', 'Madeline', 'H', 'Evans', '555-0134', 34, '1994-09-18', 'Basketball fan and player', '2025-02-03', 'http://example.com/profile34.jpg'),
(35, 2, 'jacob_lee', 'hashed_password35', 'jacob.lee@example.com', 'Jacob', 'I', 'Lee', '555-0135', 35, '1992-04-02', 'Basketball coach with a focus on defense', '2025-02-04', 'http://example.com/profile35.jpg'),
(36, 3, 'zoe_kim', 'hashed_password36', 'zoe.kim@example.com', 'Zoe', 'J', 'Kim', '555-0136', 36, '1995-07-17', 'Trainer and mentor for young players', '2025-02-05', 'http://example.com/profile36.jpg'),
(37, 1, 'jackson_harris', 'hashed_password37', 'jackson.harris@example.com', 'Jackson', 'K', 'Harris', '555-0137', 37, '1990-03-03', 'Competitive player, love 1v1 games', '2025-02-06', 'http://example.com/profile37.jpg'),
(38, 2, 'isabella_garcia', 'hashed_password38', 'isabella.garcia@example.com', 'Isabella', 'L', 'Garcia', '555-0138', 38, '1991-12-20', 'Experienced coach, former college player', '2025-02-07', 'http://example.com/profile38.jpg'),
(39, 1, 'nathaniel_king', 'hashed_password39', 'nathaniel.king@example.com', 'Nathaniel', 'M', 'King', '555-0139', 39, '1993-11-28', 'Enjoys casual basketball with friends', '2025-02-08', 'http://example.com/profile39.jpg'),
(40, 2, 'samantha_adams', 'hashed_password40', 'samantha.adams@example.com', 'Samantha', 'N', 'Adams', '555-0140', 40, '1990-09-01', 'Basketball coach with a focus on teamwork', '2025-02-09', 'http://example.com/profile40.jpg'),
(41, 1, 'henry_lee', 'hashed_password41', 'henry.lee@example.com', 'Henry', 'O', 'Lee', '555-0141', 41, '1992-03-15', 'Loves outdoor games', '2025-02-10', 'http://example.com/profile41.jpg'),
(42, 2, 'olivia_wood', 'hashed_password42', 'olivia.wood@example.com', 'Olivia', 'P', 'Wood', '555-0142', 42, '1993-10-07', 'Professional basketball trainer', '2025-02-11', 'http://example.com/profile42.jpg'),
(43, 3, 'chris_owens', 'hashed_password43', 'chris.owens@example.com', 'Chris', 'Q', 'Owens', '555-0143', 43, '1991-02-13', 'Trainer with a passion for player development', '2025-02-12', 'http://example.com/profile43.jpg'),
(44, 1, 'aiden_clark', 'hashed_password44', 'aiden.clark@example.com', 'Aiden', 'R', 'Clark', '555-0144', 44, '1994-12-18', 'Love playing pickup games on weekends', '2025-02-13', 'http://example.com/profile44.jpg'),
(45, 2, 'ella_wright', 'hashed_password45', 'ella.wright@example.com', 'Ella', 'S', 'Wright', '555-0145', 45, '1990-01-02', 'Basketball coach with emphasis on fundamentals', '2025-02-14', 'http://example.com/profile45.jpg'),
(46, 1, 'luke_mitchell', 'hashed_password46', 'luke.mitchell@example.com', 'Luke', 'T', 'Mitchell', '555-0146', 46, '1992-07-29', 'Basketball is my hobby', '2025-02-15', 'http://example.com/profile46.jpg'),
(47, 2, 'lucy_hernandez', 'hashed_password47', 'lucy.hernandez@example.com', 'Lucy', 'U', 'Hernandez', '555-0147', 47, '1993-06-09', 'Basketball trainer, focused on building strong players', '2025-02-16', 'http://example.com/profile47.jpg'),
(48, 3, 'liam_gonzalez', 'hashed_password48', 'liam.gonzalez@example.com', 'Liam', 'V', 'Gonzalez', '555-0148', 48, '1991-05-20', 'Coach and mentor for youth basketball', '2025-02-17', 'http://example.com/profile48.jpg'),
(49, 1, 'mia_james', 'hashed_password49', 'mia.james@example.com', 'Mia', 'W', 'James', '555-0149', 49, '1994-04-16', 'Basketball is my passion', '2025-02-18', 'http://example.com/profile49.jpg'),
(50, 2, 'jack_morgan', 'hashed_password50', 'jack.morgan@example.com', 'Jack', 'X', 'Morgan', '555-0150', 50, '1990-05-05', 'Basketball trainer and coach', '2025-02-19', 'http://example.com/profile50.jpg');
(51, 3, 'charlotte_brown', 'hashed_password51', 'charlotte.brown@example.com', 'Charlotte', 'Y', 'Brown', '555-0151', 51, '1995-01-11', 'Basketball coach with a passion for teamwork', '2025-02-20', 'http://example.com/profile51.jpg'),
(52, 1, 'eli_smith', 'hashed_password52', 'eli.smith@example.com', 'Eli', 'Z', 'Smith', '555-0152', 52, '1993-07-19', 'Competitive basketball player', '2025-02-21', 'http://example.com/profile52.jpg'),
(53, 2, 'ava_martin', 'hashed_password53', 'ava.martin@example.com', 'Ava', 'A', 'Martin', '555-0153', 53, '1992-12-14', 'Basketball coach and former player', '2025-02-22', 'http://example.com/profile53.jpg'),
(54, 3, 'ethan_wilson', 'hashed_password54', 'ethan.wilson@example.com', 'Ethan', 'B', 'Wilson', '555-0154', 54, '1994-06-29', 'Basketball player, focusing on shooting', '2025-02-23', 'http://example.com/profile54.jpg'),
(55, 1, 'oliver_johnson', 'hashed_password55', 'oliver.johnson@example.com', 'Oliver', 'C', 'Johnson', '555-0155', 55, '1995-03-03', 'Casual player, enjoys 1v1 games', '2025-02-24', 'http://example.com/profile55.jpg'),
(56, 2, 'lily_white', 'hashed_password56', 'lily.white@example.com', 'Lily', 'D', 'White', '555-0156', 56, '1990-08-22', 'Trainer with an emphasis on fundamentals', '2025-02-25', 'http://example.com/profile56.jpg'),
(57, 3, 'leo_rodriguez', 'hashed_password57', 'leo.rodriguez@example.com', 'Leo', 'E', 'Rodriguez', '555-0157', 57, '1992-05-15', 'Basketball player, loves competitive games', '2025-02-26', 'http://example.com/profile57.jpg'),
(58, 1, 'emma_clark', 'hashed_password58', 'emma.clark@example.com', 'Emma', 'F', 'Clark', '555-0158', 58, '1993-01-04', 'Enjoys playing basketball in free time', '2025-02-27', 'http://example.com/profile58.jpg'),
(59, 2, 'noah_harris', 'hashed_password59', 'noah.harris@example.com', 'Noah', 'G', 'Harris', '555-0159', 59, '1991-09-21', 'Trainer and coach, enjoys improving players skills', '2025-02-28', 'http://example.com/profile59.jpg'),
(60, 3, 'isabelle_jones', 'hashed_password60', 'isabelle.jones@example.com', 'Isabelle', 'H', 'Jones', '555-0160', 60, '1990-02-17', 'Basketball player and coach, focused on strategy', '2025-03-01', 'http://example.com/profile60.jpg'),
(61, 1, 'lucas_perez', 'hashed_password61', 'lucas.perez@example.com', 'Lucas', 'I', 'Perez', '555-0161', 61, '1994-07-04', 'Love to play pick-up games', '2025-03-02', 'http://example.com/profile61.jpg'),
(62, 2, 'grace_miller', 'hashed_password62', 'grace.miller@example.com', 'Grace', 'J', 'Miller', '555-0162', 62, '1991-04-28', 'Basketball coach, passionate about teamwork', '2025-03-03', 'http://example.com/profile62.jpg'),
(63, 3, 'jackson_davis', 'hashed_password63', 'jackson.davis@example.com', 'Jackson', 'K', 'Davis', '555-0163', 63, '1993-11-23', 'Enthusiast of all things basketball', '2025-03-04', 'http://example.com/profile63.jpg'),
(64, 1, 'harper_baker', 'hashed_password64', 'harper.baker@example.com', 'Harper', 'L', 'Baker', '555-0164', 64, '1992-12-30', 'Casual player, loves 3v3 games', '2025-03-05', 'http://example.com/profile64.jpg'),
(65, 2, 'scarlett_martinez', 'hashed_password65', 'scarlett.martinez@example.com', 'Scarlett', 'M', 'Martinez', '555-0165', 65, '1994-01-18', 'Trainer and coach, loves competitive play', '2025-03-06', 'http://example.com/profile65.jpg'),
(66, 3, 'alexander_wright', 'hashed_password66', 'alexander.wright@example.com', 'Alexander', 'N', 'Wright', '555-0166', 66, '1993-10-11', 'Basketball player and coach, focused on defense', '2025-03-07', 'http://example.com/profile66.jpg'),
(67, 1, 'chloe_taylor', 'hashed_password67', 'chloe.taylor@example.com', 'Chloe', 'O', 'Taylor', '555-0167', 67, '1992-04-09', 'Basketball lover, good at 1v1 games', '2025-03-08', 'http://example.com/profile67.jpg'),
(68, 2, 'eliot_lewis', 'hashed_password68', 'eliot.lewis@example.com', 'Eliot', 'P', 'Lewis', '555-0168', 68, '1990-06-15', 'Trainer and coach, focusing on fundamentals', '2025-03-09', 'http://example.com/profile68.jpg'),
(69, 3, 'harold_smith', 'hashed_password69', 'harold.smith@example.com', 'Harold', 'Q', 'Smith', '555-0169', 69, '1991-03-29', 'Basketball enthusiast, loves competitive games', '2025-03-10', 'http://example.com/profile69.jpg'),
(70, 1, 'nora_king', 'hashed_password70', 'nora.king@example.com', 'Nora', 'R', 'King', '555-0170', 70, '1994-05-22', 'Competitive player, enjoys 3v3 games', '2025-03-11', 'http://example.com/profile70.jpg'),
(71, 2, 'logan_henderson', 'hashed_password71', 'logan.henderson@example.com', 'Logan', 'S', 'Henderson', '555-0171', 71, '1993-08-27', 'Trainer, focused on shooting mechanics', '2025-03-12', 'http://example.com/profile71.jpg'),
(72, 3, 'eva_wilson', 'hashed_password72', 'eva.wilson@example.com', 'Eva', 'T', 'Wilson', '555-0172', 72, '1992-09-14', 'Basketball player, loves defense', '2025-03-13', 'http://example.com/profile72.jpg'),
(73, 1, 'george_anderson', 'hashed_password73', 'george.anderson@example.com', 'George', 'U', 'Anderson', '555-0173', 73, '1990-07-19', 'Loves to play pick-up games with friends', '2025-03-14', 'http://example.com/profile73.jpg'),
(74, 2, 'abigail_moore', 'hashed_password74', 'abigail.moore@example.com', 'Abigail', 'V', 'Moore', '555-0174', 74, '1991-05-05', 'Coach and mentor, passionate about basketball', '2025-03-15', 'http://example.com/profile74.jpg'),
(75, 3, 'benjamin_jackson', 'hashed_password75', 'benjamin.jackson@example.com', 'Benjamin', 'W', 'Jackson', '555-0175', 75, '1994-12-03', 'Basketball coach, focused on team strategy', '2025-03-16', 'http://example.com/profile75.jpg'),
(76, 1, 'zoe_scott', 'hashed_password76', 'zoe.scott@example.com', 'Zoe', 'X', 'Scott', '555-0176', 76, '1992-02-11', 'Casual basketball player, enjoys tournaments', '2025-03-17', 'http://example.com/profile76.jpg'),
(77, 2, 'jake_brown', 'hashed_password77', 'jake.brown@example.com', 'Jake', 'Y', 'Brown', '555-0177', 77, '1990-04-26', 'Trainer, focused on improving players skills', '2025-03-18', 'http://example.com/profile77.jpg'),
(78, 3, 'mia_thompson', 'hashed_password78', 'mia.thompson@example.com', 'Mia', 'Z', 'Thompson', '555-0178', 78, '1993-11-18', 'Basketball player, focusing on offense', '2025-03-19', 'http://example.com/profile78.jpg'),
(79, 1, 'noah_evans', 'hashed_password79', 'noah.evans@example.com', 'Noah', 'A', 'Evans', '555-0179', 79, '1991-01-10', 'Loves playing 1v1 games with friends', '2025-03-20', 'http://example.com/profile79.jpg'),
(80, 2, 'grace_martinez', 'hashed_password80', 'grace.martinez@example.com', 'Grace', 'B', 'Martinez', '555-0180', 80, '1994-10-12', 'Trainer and coach, loves basketball drills', '2025-03-21', 'http://example.com/profile80.jpg');
(81, 3, 'lucas_lee', 'hashed_password81', 'lucas.lee@example.com', 'Lucas', 'C', 'Lee', '555-0181', 81, '1994-03-02', 'Basketball enthusiast, loves team play', '2025-03-22', 'http://example.com/profile81.jpg'),
(82, 1, 'emma_brown', 'hashed_password82', 'emma.brown@example.com', 'Emma', 'D', 'Brown', '555-0182', 82, '1993-06-17', 'Enjoys playing basketball casually', '2025-03-23', 'http://example.com/profile82.jpg'),
(83, 2, 'jackson_johnson', 'hashed_password83', 'jackson.johnson@example.com', 'Jackson', 'E', 'Johnson', '555-0183', 83, '1991-07-14', 'Trainer, loves to develop players skills', '2025-03-24', 'http://example.com/profile83.jpg'),
(84, 3, 'lucy_harris', 'hashed_password84', 'lucy.harris@example.com', 'Lucy', 'F', 'Harris', '555-0184', 84, '1994-10-01', 'Basketball player, passionate about fast breaks', '2025-03-25', 'http://example.com/profile84.jpg'),
(85, 1, 'ryan_white', 'hashed_password85', 'ryan.white@example.com', 'Ryan', 'G', 'White', '555-0185', 85, '1992-08-09', 'Casual basketball player', '2025-03-26', 'http://example.com/profile85.jpg'),
(86, 2, 'olivia_thompson', 'hashed_password86', 'olivia.thompson@example.com', 'Olivia', 'H', 'Thompson', '555-0186', 86, '1993-05-22', 'Basketball trainer, loves working with new players', '2025-03-27', 'http://example.com/profile86.jpg'),
(87, 3, 'alex_king', 'hashed_password87', 'alex.king@example.com', 'Alex', 'I', 'King', '555-0187', 87, '1994-11-04', 'Basketball player, loves pick-up games', '2025-03-28', 'http://example.com/profile87.jpg'),
(88, 1, 'sofia_miller', 'hashed_password88', 'sofia.miller@example.com', 'Sofia', 'J', 'Miller', '555-0188', 88, '1992-09-30', 'Enjoys basketball and working on shooting techniques', '2025-03-29', 'http://example.com/profile88.jpg'),
(89, 2, 'caleb_smith', 'hashed_password89', 'caleb.smith@example.com', 'Caleb', 'K', 'Smith', '555-0189', 89, '1991-12-19', 'Basketball coach, focused on mental toughness', '2025-03-30', 'http://example.com/profile89.jpg'),
(90, 3, 'amelia_baker', 'hashed_password90', 'amelia.baker@example.com', 'Amelia', 'L', 'Baker', '555-0190', 90, '1993-10-05', 'Basketball player, loves playing 1v1', '2025-03-31', 'http://example.com/profile90.jpg'),
(91, 1, 'joseph_sanders', 'hashed_password91', 'joseph.sanders@example.com', 'Joseph', 'M', 'Sanders', '555-0191', 91, '1994-12-14', 'Basketball fan, enjoys watching games', '2025-04-01', 'http://example.com/profile91.jpg'),
(92, 2, 'harry_wood', 'hashed_password92', 'harry.wood@example.com', 'Harry', 'N', 'Wood', '555-0192', 92, '1992-01-21', 'Basketball coach, focused on team dynamics', '2025-04-02', 'http://example.com/profile92.jpg'),
(93, 3, 'grace_james', 'hashed_password93', 'grace.james@example.com', 'Grace', 'O', 'James', '555-0193', 93, '1994-02-17', 'Basketball player, loves running plays', '2025-04-03', 'http://example.com/profile93.jpg'),
(94, 1, 'sebastian_king', 'hashed_password94', 'sebastian.king@example.com', 'Sebastian', 'P', 'King', '555-0194', 94, '1991-03-07', 'Competitive basketball player', '2025-04-04', 'http://example.com/profile94.jpg'),
(95, 2, 'victoria_adams', 'hashed_password95', 'victoria.adams@example.com', 'Victoria', 'Q', 'Adams', '555-0195', 95, '1993-04-26', 'Basketball coach, loves working with teams', '2025-04-05', 'http://example.com/profile95.jpg'),
(96, 3, 'louis_jones', 'hashed_password96', 'louis.jones@example.com', 'Louis', 'R', 'Jones', '555-0196', 96, '1992-05-03', 'Basketball player, loves playing offense', '2025-04-06', 'http://example.com/profile96.jpg'),
(97, 1, 'zoe_lee', 'hashed_password97', 'zoe.lee@example.com', 'Zoe', 'S', 'Lee', '555-0197', 97, '1991-06-10', 'Enjoys basketball and working on strategy', '2025-04-07', 'http://example.com/profile97.jpg'),
(98, 2, 'ian_carter', 'hashed_password98', 'ian.carter@example.com', 'Ian', 'T', 'Carter', '555-0198', 98, '1994-03-11', 'Trainer, loves helping players develop their game', '2025-04-08', 'http://example.com/profile98.jpg'),
(99, 3, 'julia_wilson', 'hashed_password99', 'julia.wilson@example.com', 'Julia', 'U', 'Wilson', '555-0199', 99, '1992-07-23', 'Basketball player, passionate about teamwork', '2025-04-09', 'http://example.com/profile99.jpg'),
(100, 1, 'michael_smith', 'hashed_password100', 'michael.smith@example.com', 'Michael', 'V', 'Smith', '555-0200', 100, '1994-09-14', 'Competitive basketball player', '2025-04-10', 'http://example.com/profile100.jpg');




insert into Location (locationID, addressID, accessible, latitude, longitude) values (1, 1, 'Public', 52.098941, 58.016502);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (2, 2, 'Public', -32.115991, 1.679699);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (3, 3, 'Public', -56.878522, -33.382222);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (4, 4, 'Private', 33.257345, -60.497422);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (5, 5, 'Public', -66.078722, -174.732866);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (6, 6, 'Private', 16.682285, -66.651323);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (7, 7, 'Private', 37.83909, 31.034153);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (8, 8, 'Private', 60.758141, -110.945477);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (9, 9, 'Private', 38.225508, -160.66359);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (10, 10, 'Public', -24.321127, -124.429612);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (11, 11, 'Private', -56.055915, -98.002327);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (12, 12, 'Public', -53.84651, -70.94565);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (13, 13, 'Private', 23.333373, -144.401729);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (14, 14, 'Public', -31.434121, -98.705561);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (15, 15, 'Private', 4.348863, 61.521894);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (16, 16, 'Public', 23.471122, -48.174214);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (17, 17, 'Public', 70.940422, -134.309423);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (18, 18, 'Public', -65.553172, -138.476212);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (19, 19, 'Private', 85.473932, 14.67579);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (20, 20, 'Private', 56.742301, -35.363812);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (21, 21, 'Private', -30.874937, 103.470542);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (22, 22, 'Public', -9.056554, -153.439138);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (23, 23, 'Private', 29.159533, -100.765523);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (24, 24, 'Public', -17.957451, 107.852667);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (25, 25, 'Public', 47.328807, -11.241454);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (26, 26, 'Private', -53.934128, 175.810596);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (27, 27, 'Private', 51.420348, 2.179976);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (28, 28, 'Private', 35.523226, 42.104689);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (29, 29, 'Private', 10.422526, 46.762845);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (30, 30, 'Private', -43.992032, 16.639214);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (31, 31, 'Private', -23.137061, 107.473056);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (32, 32, 'Public', -41.761508, 173.457691);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (33, 33, 'Private', -19.653259, -51.594921);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (34, 34, 'Private', -10.793226, -142.073398);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (35, 35, 'Private', 14.474907, 132.901864);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (36, 36, 'Public', -31.022501, -169.310031);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (37, 37, 'Private', -41.847893, -90.19809);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (38, 38, 'Public', 10.375111, 116.549488);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (39, 39, 'Public', -34.744608, 107.985856);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (40, 40, 'Public', -86.485916, -108.553677);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (41, 41, 'Private', -54.585892, 16.051124);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (42, 42, 'Private', 57.163174, 138.490302);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (43, 43, 'Private', -83.835377, -86.94952);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (44, 44, 'Public', -18.578504, -13.312693);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (45, 45, 'Private', 41.573916, -99.650466);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (46, 46, 'Public', 56.800384, 162.013666);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (47, 47, 'Public', -11.260863, -27.221693);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (48, 48, 'Public', -81.038492, -141.605667);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (49, 49, 'Private', -16.928373, 175.385076);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (50, 50, 'Public', 30.990128, -84.619855);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (51, 51, 'Private', 62.346301, 62.729888);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (52, 52, 'Public', 65.158107, 25.600931);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (53, 53, 'Private', -35.404886, -102.662367);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (54, 54, 'Public', -12.372755, -158.521464);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (55, 55, 'Private', -80.779657, -74.08126);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (56, 56, 'Public', -49.880969, 107.95498);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (57, 57, 'Public', 62.419083, -130.685655);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (58, 58, 'Public', 15.320459, 50.521596);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (59, 59, 'Private', 62.349276, -121.572414);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (60, 60, 'Private', 39.977928, 107.852516);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (61, 61, 'Public', -60.150669, 33.576119);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (62, 62, 'Public', -76.130477, -1.292514);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (63, 63, 'Public', 19.869038, 4.222036);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (64, 64, 'Public', 49.314883, -24.80337);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (65, 65, 'Public', 70.133587, -109.782057);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (66, 66, 'Public', 67.133404, -131.425604);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (67, 67, 'Private', -14.163675, 20.149018);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (68, 68, 'Public', 53.586887, 126.081452);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (69, 69, 'Private', -10.671662, 176.068878);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (70, 70, 'Public', 20.983184, 43.07038);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (71, 71, 'Public', 3.086561, 70.351831);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (72, 72, 'Public', 76.561159, -6.403309);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (73, 73, 'Public', -25.601119, -16.710303);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (74, 74, 'Private', 3.792542, 48.946013);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (75, 75, 'Public', 72.310457, -29.89829);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (76, 76, 'Private', -47.090688, -112.002832);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (77, 77, 'Private', 68.141744, 41.035595);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (78, 78, 'Public', -51.458023, -36.778087);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (79, 79, 'Public', 18.010103, -179.183395);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (80, 80, 'Private', -77.157269, 119.958374);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (81, 81, 'Public', 51.281559, -168.312051);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (82, 82, 'Private', 40.655607, 75.545741);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (83, 83, 'Private', 69.807986, 116.818149);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (84, 84, 'Public', 72.195495, -130.180698);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (85, 85, 'Private', -88.239985, 137.633266);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (86, 86, 'Public', -34.187764, -102.282429);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (87, 87, 'Private', -75.531624, -8.232775);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (88, 88, 'Private', -11.767564, 150.38531);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (89, 89, 'Private', -76.471076, -131.096951);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (90, 90, 'Private', -57.83912, 108.129009);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (91, 91, 'Private', -50.207069, -96.577422);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (92, 92, 'Public', -18.352984, -160.695359);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (93, 93, 'Public', -10.446205, 136.961846);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (94, 94, 'Public', -67.005795, 28.257711);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (95, 95, 'Public', -83.953748, 9.907189);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (96, 96, 'Public', -34.399401, 51.422931);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (97, 97, 'Public', -44.341919, -6.650845);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (98, 98, 'Public', 53.073108, -168.20288);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (99, 99, 'Public', 26.066152, 72.90111);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (100, 100, 'Private', -30.671487, 21.450923);
insert into Location (locationID, addressID, accessible, latitude, longitude) values (101, 101, 'Private', -42.93386, 126.96057);

INSERT INTO HoursOfOperation (hoursID, locationID, dayOfWeek, openTime, closeTime, period) VALUES
(1, 1, 'Monday', '08:00:00', '18:00:00', 1),
(2, 1, 'Tuesday', '08:00:00', '18:00:00', 1),
(3, 1, 'Wednesday', '08:00:00', '18:00:00', 1),
(4, 1, 'Thursday', '08:00:00', '18:00:00', 1),
(5, 1, 'Friday', '08:00:00', '18:00:00', 1),
(6, 1, 'Saturday', '10:00:00', '16:00:00', 1),
(7, 1, 'Sunday', '10:00:00', '16:00:00', 1),
(8, 2, 'Monday', '09:00:00', '20:00:00', 1),
(9, 2, 'Tuesday', '09:00:00', '20:00:00', 1),
(10, 2, 'Wednesday', '09:00:00', '20:00:00', 1),
(11, 2, 'Thursday', '09:00:00', '20:00:00', 1),
(12, 2, 'Friday', '09:00:00', '22:00:00', 1),
(13, 2, 'Saturday', '10:00:00', '22:00:00', 1),
(14, 2, 'Sunday', '10:00:00', '18:00:00', 1),
(15, 3, 'Monday', '07:00:00', '15:00:00', 1),
(16, 3, 'Tuesday', '07:00:00', '15:00:00', 1),
(17, 3, 'Wednesday', '07:00:00', '15:00:00', 1),
(18, 3, 'Thursday', '07:00:00', '15:00:00', 1),
(19, 3, 'Friday', '07:00:00', '15:00:00', 1),
(20, 3, 'Saturday', '08:00:00', '14:00:00', 1),
(21, 3, 'Sunday', '08:00:00', '14:00:00', 1),
(22, 4, 'Monday', '10:00:00', '20:00:00', 1),
(23, 4, 'Tuesday', '10:00:00', '20:00:00', 1),
(24, 4, 'Wednesday', '10:00:00', '20:00:00', 1),
(25, 4, 'Thursday', '10:00:00', '20:00:00', 1),
(26, 4, 'Friday', '10:00:00', '23:00:00', 1),
(27, 4, 'Saturday', '10:00:00', '23:00:00', 1),
(28, 4, 'Sunday', '12:00:00', '18:00:00', 1),
(29, 5, 'Monday', '08:30:00', '18:30:00', 1),
(30, 5, 'Tuesday', '08:30:00', '18:30:00', 1),
(31, 5, 'Wednesday', '08:30:00', '18:30:00', 1),
(32, 5, 'Thursday', '08:30:00', '18:30:00', 1),
(33, 5, 'Friday', '08:30:00', '20:30:00', 1),
(34, 5, 'Saturday', '09:30:00', '20:00:00', 1),
(35, 5, 'Sunday', '09:30:00', '18:00:00', 1),
(36, 6, 'Monday', '08:00:00', '17:00:00', 1),
(37, 6, 'Tuesday', '08:00:00', '17:00:00', 1),
(38, 6, 'Wednesday', '08:00:00', '17:00:00', 1),
(39, 6, 'Thursday', '08:00:00', '17:00:00', 1),
(40, 6, 'Friday', '08:00:00', '17:00:00', 1),
(41, 6, 'Saturday', '10:00:00', '16:00:00', 1),
(42, 6, 'Sunday', '10:00:00', '16:00:00', 1),
(43, 7, 'Monday', '07:00:00', '15:00:00', 1),
(44, 7, 'Tuesday', '07:00:00', '15:00:00', 1),
(45, 7, 'Wednesday', '07:00:00', '15:00:00', 1),
(46, 7, 'Thursday', '07:00:00', '15:00:00', 1),
(47, 7, 'Friday', '07:00:00', '15:00:00', 1),
(48, 7, 'Saturday', '08:00:00', '14:00:00', 1),
(49, 7, 'Sunday', '08:00:00', '14:00:00', 1),
(50, 8, 'Monday', '09:00:00', '21:00:00', 1),
(51, 8, 'Tuesday', '09:00:00', '21:00:00', 1),
(52, 8, 'Wednesday', '09:00:00', '21:00:00', 1),
(53, 8, 'Thursday', '09:00:00', '21:00:00', 1),
(54, 8, 'Friday', '09:00:00', '23:00:00', 1),
(55, 8, 'Saturday', '10:00:00', '23:00:00', 1),
(56, 8, 'Sunday', '12:00:00', '18:00:00', 1),
(57, 9, 'Monday', '08:30:00', '18:30:00', 1),
(58, 9, 'Tuesday', '08:30:00', '18:30:00', 1),
(59, 9, 'Wednesday', '08:30:00', '18:30:00', 1),
(60, 9, 'Thursday', '08:30:00', '18:30:00', 1),
(61, 9, 'Friday', '08:30:00', '20:30:00', 1),
(62, 9, 'Saturday', '09:30:00', '20:00:00', 1),
(63, 9, 'Sunday', '09:30:00', '18:00:00', 1),
(64, 10, 'Monday', '07:00:00', '15:00:00', 1),
(65, 10, 'Tuesday', '07:00:00', '15:00:00', 1),
(66, 10, 'Wednesday', '07:00:00', '15:00:00', 1),
(67, 10, 'Thursday', '07:00:00', '15:00:00', 1),
(68, 10, 'Friday', '07:00:00', '15:00:00', 1),
(69, 10, 'Saturday', '08:00:00', '14:00:00', 1),
(70, 10, 'Sunday', '08:00:00', '14:00:00', 1),
(71, 11, 'Monday', '08:00:00', '18:00:00', 1),
(72, 11, 'Tuesday', '08:00:00', '18:00:00', 1),
(73, 11, 'Wednesday', '08:00:00', '18:00:00', 1),
(74, 11, 'Thursday', '08:00:00', '18:00:00', 1),
(75, 11, 'Friday', '08:00:00', '20:00:00', 1),
(76, 11, 'Saturday', '09:00:00', '20:00:00', 1),
(77, 11, 'Sunday', '09:00:00', '18:00:00', 1),
(78, 12, 'Monday', '09:00:00', '21:00:00', 1),
(79, 12, 'Tuesday', '09:00:00', '21:00:00', 1),
(80, 12, 'Wednesday', '09:00:00', '21:00:00', 1),
(81, 12, 'Thursday', '09:00:00', '21:00:00', 1),
(82, 12, 'Friday', '09:00:00', '23:00:00', 1),
(83, 12, 'Saturday', '10:00:00', '23:00:00', 1),
(84, 12, 'Sunday', '12:00:00', '18:00:00', 1),
(85, 13, 'Monday', '08:30:00', '18:30:00', 1),
(86, 13, 'Tuesday', '08:30:00', '18:30:00', 1),
(87, 13, 'Wednesday', '08:30:00', '18:30:00', 1),
(88, 13, 'Thursday', '08:30:00', '18:30:00', 1),
(89, 13, 'Friday', '08:30:00', '20:30:00', 1),
(90, 13, 'Saturday', '09:30:00', '20:00:00', 1),
(91, 13, 'Sunday', '09:30:00', '18:00:00', 1),
(92, 14, 'Monday', '07:00:00', '15:00:00', 1),
(93, 14, 'Tuesday', '07:00:00', '15:00:00', 1),
(94, 14, 'Wednesday', '07:00:00', '15:00:00', 1),
(95, 14, 'Thursday', '07:00:00', '15:00:00', 1),
(96, 14, 'Friday', '07:00:00', '15:00:00', 1),
(97, 14, 'Saturday', '08:00:00', '14:00:00', 1),
(98, 14, 'Sunday', '08:00:00', '14:00:00', 1),
(99, 15, 'Monday', '09:00:00', '21:00:00', 1),
(100, 15, 'Tuesday', '09:00:00', '21:00:00', 1);


INSERT INTO Members (userID, teamID, role, joinedAt) VALUES
(1, 1, 'Captain', '2022-01-01'),
(2, 1, 'Player', '2022-02-10'),
(3, 1, 'Player', '2022-03-15'),
(4, 1, 'Player', '2022-04-20'),
(5, 2, 'Captain', '2022-01-05'),
(6, 2, 'Player', '2022-02-12'),
(7, 2, 'Player', '2022-03-18'),
(8, 2, 'Player', '2022-04-23'),
(9, 3, 'Captain', '2022-01-10'),
(10, 3, 'Player', '2022-02-15'),
(11, 3, 'Player', '2022-03-22'),
(12, 3, 'Player', '2022-04-27'),
(13, 4, 'Captain', '2022-01-12'),
(14, 4, 'Player', '2022-02-17'),
(15, 4, 'Player', '2022-03-25'),
(16, 4, 'Player', '2022-04-30'),
(17, 5, 'Captain', '2022-01-15'),
(18, 5, 'Player', '2022-02-20'),
(19, 5, 'Player', '2022-03-28'),
(20, 5, 'Player', '2022-05-02'),
(21, 6, 'Captain', '2022-01-18'),
(22, 6, 'Player', '2022-02-22'),
(23, 6, 'Player', '2022-03-30'),
(24, 6, 'Player', '2022-05-05'),
(25, 7, 'Captain', '2022-01-20'),
(26, 7, 'Player', '2022-02-24'),
(27, 7, 'Player', '2022-04-01'),
(28, 7, 'Player', '2022-05-08'),
(29, 8, 'Captain', '2022-01-23'),
(30, 8, 'Player', '2022-02-26'),
(31, 8, 'Player', '2022-03-02'),
(32, 8, 'Player', '2022-05-12'),
(33, 9, 'Captain', '2022-01-25'),
(34, 9, 'Player', '2022-02-28'),
(35, 9, 'Player', '2022-03-04'),
(36, 9, 'Player', '2022-05-15'),
(37, 10, 'Captain', '2022-01-28'),
(38, 10, 'Player', '2022-03-07'),
(39, 10, 'Player', '2022-03-09'),
(40, 10, 'Player', '2022-05-18'),
(41, 11, 'Captain', '2022-02-02'),
(42, 11, 'Player', '2022-03-12'),
(43, 11, 'Player', '2022-03-15'),
(44, 11, 'Player', '2022-05-21'),
(45, 12, 'Captain', '2022-02-05'),
(46, 12, 'Player', '2022-03-14'),
(47, 12, 'Player', '2022-03-17'),
(48, 12, 'Player', '2022-05-25'),
(49, 13, 'Captain', '2022-02-07'),
(50, 13, 'Player', '2022-03-19'),
(51, 13, 'Player', '2022-03-21'),
(52, 13, 'Player', '2022-05-28'),
(53, 14, 'Captain', '2022-02-10'),
(54, 14, 'Player', '2022-03-22'),
(55, 14, 'Player', '2022-03-24'),
(56, 14, 'Player', '2022-06-01'),
(57, 15, 'Captain', '2022-02-13'),
(58, 15, 'Player', '2022-03-25'),
(59, 15, 'Player', '2022-03-27'),
(60, 15, 'Player', '2022-06-04'),
(61, 16, 'Captain', '2022-02-15'),
(62, 16, 'Player', '2022-03-28'),
(63, 16, 'Player', '2022-04-02'),
(64, 16, 'Player', '2022-06-07'),
(65, 17, 'Captain', '2022-02-18'),
(66, 17, 'Player', '2022-03-30'),
(67, 17, 'Player', '2022-04-05'),
(68, 17, 'Player', '2022-06-10'),
(69, 18, 'Captain', '2022-02-20'),
(70, 18, 'Player', '2022-04-08'),
(71, 18, 'Player', '2022-04-10'),
(72, 18, 'Player', '2022-06-14'),
(73, 19, 'Captain', '2022-02-23'),
(74, 19, 'Player', '2022-04-12'),
(75, 19, 'Player', '2022-04-14'),
(76, 19, 'Player', '2022-06-17'),
(77, 20, 'Captain', '2022-02-25'),
(78, 20, 'Player', '2022-04-15'),
(79, 20, 'Player', '2022-04-17'),
(80, 20, 'Player', '2022-06-20'),
(81, 21, 'Captain', '2022-02-28'),
(82, 21, 'Player', '2022-04-18'),
(83, 21, 'Player', '2022-04-20'),
(84, 21, 'Player', '2022-06-24'),
(85, 22, 'Captain', '2022-03-02'),
(86, 22, 'Player', '2022-04-22'),
(87, 22, 'Player', '2022-04-24'),
(88, 22, 'Player', '2022-06-27'),
(89, 23, 'Captain', '2022-03-05'),
(90, 23, 'Player', '2022-04-26'),
(91, 23, 'Player', '2022-04-28'),
(92, 23, 'Player', '2022-06-30'),
(93, 24, 'Captain', '2022-03-08'),
(94, 24, 'Player', '2022-05-01'),
(95, 24, 'Player', '2022-05-03'),
(96, 24, 'Player', '2022-07-03'),
(97, 25, 'Captain', '2022-03-10'),
(98, 25, 'Player', '2022-05-05'),
(99, 25, 'Player', '2022-05-07'),
(100, 25, 'Player', '2022-07-06');

INSERT INTO Court (courtID, name, locationID, surfaceType, indoorOutdoor, rimSize, courtSize, lightingAvailable, courtCondition, courtDescription, ratingAverage, totalReviews) VALUES
(1, 'Main Street Park', 1, 'Concrete', 'outdoor', 'standard', 'full', 'full', 'Good', 'A spacious court with a full-size basketball court for all levels of play.', 4.5, 10),
(2, 'Monroe County Rec Center', 2, 'Wood', 'indoor', 'standard', 'full', 'some', 'Excellent', 'An indoor court with smooth wooden floors and a well-maintained environment.', 4.7, 15),
(3, 'Riverbend Basketball Park', 3, 'Asphalt', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Half court with no lighting, but good for a quick game.', 3.8, 8),
(4, 'Hilltop Gymnasium', 4, 'Rubber', 'indoor', 'non-standard', 'full', 'some', 'Good', 'Indoor court with rubber flooring, a bit slippery but good for casual play.', 4.2, 12),
(5, 'Sunset Basketball Court', 5, 'Concrete', 'outdoor', 'non-standard', 'full', 'full', 'Excellent', 'A beautiful outdoor court with standard rims and good lighting for evening games.', 4.8, 20),
(6, 'Lakeside Community Court', 6, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'Indoor court with wooden floors but not maintained well, half-court for small games.', 2.5, 5),
(7, 'Pine Valley Outdoor Court', 7, 'Asphalt', 'outdoor', 'standard', 'full', 'none', 'Fair', 'Outdoor court, no lights but a large full-court setup.', 3.0, 6),
(8, 'Golden Fields Arena', 8, 'Rubber', 'indoor', 'standard', 'full', 'full', 'Good', 'A large indoor court with rubber floors, lighting available for nighttime play.', 4.3, 14),
(9, 'Greenbelt Park Court', 9, 'Concrete', 'outdoor', 'standard', 'half', 'none', 'Fair', 'A half-court setup with no lighting, good for casual play during the day.', 3.6, 7),
(10, 'Springfield Sports Complex', 10, 'Wood', 'indoor', 'non-standard', 'full', 'some', 'Good', 'Indoor court with non-standard rims, good condition but limited lighting.', 4.0, 11),
(11, 'Parkside Recreation Center', 11, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Excellent', 'Large outdoor court with good lighting and a full-court setup.', 4.9, 18),
(12, 'Bayshore Playgrounds', 12, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'A small indoor half-court with minimal upkeep and no lighting.', 2.0, 3),
(13, 'Sunrise Community Court', 13, 'Concrete', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Half-court setup with some wear and tear, but still playable for casual games.', 3.2, 6),
(14, 'Woodland Rec Center', 14, 'Rubber', 'indoor', 'standard', 'full', 'full', 'Good', 'Indoor court with rubber flooring, suitable for competitive and casual play.', 4.4, 16),
(15, 'Eastside Sports Complex', 15, 'Asphalt', 'outdoor', 'non-standard', 'half', 'none', 'Fair', 'Outdoor half-court with minimal lighting but good for day games.', 3.3, 9),
(16, 'Mountain View Gymnasium', 16, 'Wood', 'indoor', 'standard', 'full', 'some', 'Excellent', 'A newly renovated indoor court with hardwood floors, great for competitive games.', 4.8, 22),
(17, 'West End Community Court', 17, 'Asphalt', 'outdoor', 'standard', 'full', 'full', 'Good', 'Outdoor court with lighting and a full-court setup for evening play.', 4.1, 13),
(18, 'City Park Court', 18, 'Rubber', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'A half-court indoor setup with non-standard rims and limited upkeep.', 2.7, 5),
(19, 'Broadway Athletic Center', 19, 'Concrete', 'outdoor', 'standard', 'full', 'full', 'Good', 'Large outdoor court with good lighting and a full-court setup.', 4.6, 12),
(20, 'Rock Creek Park Court', 20, 'Wood', 'indoor', 'standard', 'half', 'some', 'Fair', 'Indoor court with wooden flooring and half-court setup, not ideal for full games.', 3.5, 8),
(21, 'Forest Hills Recreation Center', 21, 'Asphalt', 'outdoor', 'non-standard', 'half', 'none', 'Fair', 'Outdoor half-court setup with no lighting, great for informal games.', 3.2, 6),
(22, 'Twin Rivers Basketball Court', 22, 'Rubber', 'indoor', 'standard', 'full', 'full', 'Good', 'Indoor court with rubber flooring, full-court setup, suitable for competitive play.', 4.0, 10),
(23, 'Oceanview Court', 23, 'Concrete', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Half-court setup, located near the beach, good for a quick pickup game.', 3.4, 7),
(24, 'Valley Forge Sports Complex', 24, 'Wood', 'indoor', 'standard', 'full', 'some', 'Good', 'Indoor court with well-maintained hardwood floors, great for training and casual play.', 4.3, 9),
(25, 'City Lights Court', 25, 'Asphalt', 'outdoor', 'non-standard', 'half', 'none', 'Fair', 'Outdoor court with a unique setup and no lighting, best for daytime games.', 3.1, 5),
(26, 'Maple Grove Rec Center', 26, 'Rubber', 'indoor', 'standard', 'full', 'some', 'Good', 'A well-maintained indoor court, great for both casual and competitive play.', 4.6, 17),
(27, 'Golden Gate Court', 27, 'Concrete', 'outdoor', 'standard', 'full', 'full', 'Excellent', 'Large full-court outdoor setup with great lighting for nighttime games.', 4.9, 20),
(28, 'Lakeside Fitness Center', 28, 'Wood', 'indoor', 'standard', 'half', 'none', 'Good', 'Indoor half-court setup, good for small groups or shooting practice.', 3.8, 8),
(29, 'Parkview Rec Court', 29, 'Asphalt', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor court with limited lighting and half-court setup, usable during the day.', 3.4, 6),
(30, 'Brookstone Court', 30, 'Rubber', 'indoor', 'non-standard', 'full', 'full', 'Good', 'An indoor court with rubber floors, full-court setup, good for competitive play.', 4.0, 10),
(31, 'Sunnybrook Recreation Center', 31, 'Concrete', 'outdoor', 'non-standard', 'half', 'none', 'Fair', 'Outdoor half-court setup with no lighting, ideal for quick casual games.', 3.1, 6),
(32, 'Northfield Gymnasium', 32, 'Wood', 'indoor', 'standard', 'full', 'some', 'Good', 'A large indoor court with well-maintained hardwood floors, suitable for larger groups.', 4.5, 12),
(33, 'Springwater Park Court', 33, 'Asphalt', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor court with no lighting, great for quick games during the day.', 3.0, 7),
(34, 'Downtown Fitness Center', 34, 'Rubber', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'Indoor court with rubber floors and a non-standard setup, not suitable for full games.', 2.8, 5),
(35, 'Sunnydale Court', 35, 'Concrete', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor court with standard rims and good lighting, perfect for evening games.', 4.2, 11),
(36, 'Hillcrest Park Court', 36, 'Wood', 'indoor', 'standard', 'half', 'some', 'Fair', 'Half-court indoor setup, ideal for small practice sessions.', 3.6, 9),
(37, 'Diamond Square Court', 37, 'Asphalt', 'outdoor', 'non-standard', 'full', 'none', 'Fair', 'Full-court outdoor setup, great for informal games during the day.', 3.3, 6),
(38, 'Redwood Sports Complex', 38, 'Rubber', 'indoor', 'non-standard', 'half', 'none', 'Good', 'Indoor half-court with rubber floors and a bit of wear, good for small games.', 4.1, 8),
(39, 'Meadowbrook Park Court', 39, 'Concrete', 'outdoor', 'standard', 'half', 'none', 'Good', 'Outdoor half-court setup with a great view of the surrounding park.', 4.0, 7),
(40, 'Silverwood Court', 40, 'Wood', 'indoor', 'non-standard', 'full', 'full', 'Good', 'A well-maintained indoor court with a full-court setup, ideal for all levels of play.', 4.4, 15),
(41, 'Twin Pines Rec Center', 41, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Full-court outdoor court with good lighting and a smooth surface.', 4.5, 16),
(42, 'Ocean Breeze Basketball Court', 42, 'Rubber', 'indoor', 'standard', 'half', 'none', 'Fair', 'Indoor half-court with rubber flooring, minimal lighting.', 3.2, 8),
(43, 'Westlake Courts', 43, 'Concrete', 'outdoor', 'non-standard', 'full', 'none', 'Fair', 'Outdoor court with no lighting, suitable for daytime games.', 3.4, 7),
(44, 'Country Hills Sports Complex', 44, 'Wood', 'indoor', 'standard', 'half', 'some', 'Good', 'Half-court indoor setup with good maintenance, ideal for practice sessions.', 3.7, 10),
(45, 'Pleasant View Rec Center', 45, 'Asphalt', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor court with a full-court setup, good for evening games when lit.', 4.1, 11),
(46, 'Sunset Ridge Court', 46, 'Rubber', 'indoor', 'non-standard', 'full', 'none', 'Fair', 'Indoor court with rubber floors, full-court setup but limited lighting.', 3.3, 9),
(47, 'Riverside Gym', 47, 'Concrete', 'outdoor', 'standard', 'half', 'none', 'Good', 'Outdoor half-court setup by the river, great for quick games.', 3.8, 7),
(48, 'Shady Grove Rec Center', 48, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Fair', 'Indoor court with some wear, half-court for small games or practice.', 3.2, 6),
(49, 'Northgate Sports Arena', 49, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'A large outdoor court with good lighting, perfect for full games.', 4.3, 10),
(50, 'Red Clay Court', 50, 'Rubber', 'indoor', 'non-standard', 'half', 'none', 'Fair', 'Indoor half-court with rubber flooring, ideal for low-key games.', 3.1, 8),
(51, 'Riverside Basketball Court', 51, 'Wood', 'outdoor', 'standard', 'full', 'some', 'Good', 'A popular court by the river, perfect for a sunny afternoon game.', 4.2, 12),
(52, 'Parkview Basketball Center', 52, 'Asphalt', 'indoor', 'non-standard', 'half', 'some', 'Fair', 'Indoor half-court setup with limited lighting and some surface wear.', 3.4, 10),
(53, 'Greenfield Sports Court', 53, 'Rubber', 'outdoor', 'standard', 'full', 'none', 'Good', 'Full-court outdoor court with rubber flooring, ideal for casual games.', 4.1, 9),
(54, 'Summit Court', 54, 'Wood', 'indoor', 'standard', 'half', 'none', 'Fair', 'Indoor half-court, well-maintained with minimal lighting, good for quick sessions.', 3.5, 8),
(55, 'Mountain Ridge Recreation Center', 55, 'Concrete', 'outdoor', 'non-standard', 'full', 'some', 'Good', 'A spacious outdoor court with a scenic view, great for competitive games.', 4.3, 13),
(56, 'Redwood Basketball Arena', 56, 'Asphalt', 'indoor', 'standard', 'full', 'none', 'Fair', 'Indoor full-court setup with some surface damage, suitable for casual play.', 3.7, 9),
(57, 'Sunset Valley Sports Complex', 57, 'Rubber', 'outdoor', 'standard', 'half', 'some', 'Good', 'Outdoor half-court setup with rubber flooring, ideal for evening games.', 4.0, 7),
(58, 'Cedar Grove Rec Center', 58, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'A small indoor half-court, poorly maintained and not recommended for competitive play.', 2.5, 5),
(59, 'Shady Creek Park Court', 59, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court with a shaded area, perfect for afternoon games.', 4.4, 14),
(60, 'Windy Ridge Court', 60, 'Rubber', 'indoor', 'standard', 'half', 'some', 'Fair', 'Indoor half-court with some surface wear, suitable for small practice sessions.', 3.3, 6),
(61, 'Lakeview Basketball Park', 61, 'Concrete', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor full-court with beautiful views of the lake, great for casual games.', 4.6, 11),
(62, 'Briarwood Sports Center', 62, 'Wood', 'indoor', 'non-standard', 'full', 'some', 'Good', 'Indoor full-court setup, well-maintained and perfect for both competitive and casual play.', 4.1, 10),
(63, 'Oak Hill Court', 63, 'Asphalt', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor half-court setup, great for quick games on a sunny day.', 3.5, 8),
(64, 'Eastwood Rec Center', 64, 'Rubber', 'indoor', 'standard', 'full', 'some', 'Good', 'Indoor full-court with rubber flooring, suitable for competitive play and practice.', 4.3, 12),
(65, 'Westfield Park Court', 65, 'Wood', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor half-court setup with wooden floors, great for low-key games.', 3.4, 7),
(66, 'Lakeshore Community Center', 66, 'Asphalt', 'indoor', 'non-standard', 'full', 'some', 'Good', 'Indoor full-court setup, good for practice and casual games.', 4.2, 9),
(67, 'Golden Hills Court', 67, 'Rubber', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Half-court setup with rubber flooring, best for informal play during the day.', 3.6, 8),
(68, 'Pinehurst Basketball Park', 68, 'Concrete', 'indoor', 'non-standard', 'full', 'none', 'Good', 'Indoor full-court setup with some wear, but still suitable for casual play.', 4.0, 10),
(69, 'Riverside Park Court', 69, 'Wood', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor half-court, good for quick games during the day.', 3.3, 6),
(70, 'Stonewall Gymnasium', 70, 'Asphalt', 'indoor', 'standard', 'full', 'some', 'Good', 'Indoor full-court with some wear, suitable for both practice and casual games.', 4.1, 8),
(71, 'Maple Ridge Rec Center', 71, 'Rubber', 'outdoor', 'non-standard', 'half', 'none', 'Fair', 'Outdoor half-court setup, perfect for informal play during the day.', 3.5, 7),
(72, 'Cypress Point Court', 72, 'Concrete', 'indoor', 'standard', 'full', 'some', 'Good', 'Indoor full-court setup with smooth flooring, great for competitive games.', 4.2, 9),
(73, 'Lakeside Park Court', 73, 'Wood', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Outdoor half-court setup, ideal for casual games with minimal lighting.', 3.4, 6),
(74, 'Summit Grove Rec Center', 74, 'Asphalt', 'indoor', 'non-standard', 'full', 'some', 'Good', 'Indoor full-court setup, well-maintained but with some minor surface issues.', 4.0, 10),
(75, 'Golden Crest Court', 75, 'Rubber', 'outdoor', 'standard', 'half', 'none', 'Fair', 'Half-court outdoor setup, suitable for casual play and quick games.', 3.2, 6),
(76, 'Redwood Hills Rec Center', 76, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Good', 'Indoor half-court with some wear but still usable for casual play.', 3.6, 8),
(77, 'Sunset Grove Park', 77, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup, perfect for a pickup game with a great view.', 4.5, 12),
(78, 'Mountain Ridge Rec Center', 78, 'Rubber', 'indoor', 'standard', 'half', 'none', 'Fair', 'Indoor half-court setup, minimal upkeep but good for small sessions.', 3.3, 6),
(79, 'Silverstone Gymnasium', 79, 'Concrete', 'outdoor', 'non-standard', 'full', 'some', 'Good', 'Outdoor full-court setup, a popular spot for casual basketball games.', 4.0, 7),
(80, 'Bayside Park Court', 80, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'Indoor half-court with heavy wear and no lighting, not ideal for play.', 2.7, 5),
(81, 'Riverbend Park Court', 81, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup with great scenery, perfect for competitive play.', 4.3, 9),
(82, 'Wildflower Rec Center', 82, 'Rubber', 'indoor', 'standard', 'half', 'none', 'Fair', 'Indoor half-court setup, minimal lighting and surface wear.', 3.4, 8),
(83, 'Sunrise Park Court', 83, 'Concrete', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor court with great lighting for evening play, perfect for group games.', 4.1, 10),
(84, 'Cedar Springs Rec Center', 84, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Poor', 'Small indoor half-court with no lighting, best for practice sessions.', 2.9, 6),
(85, 'Willow Springs Court', 85, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup, good for a pickup game on a sunny day.', 4.2, 8),
(86, 'Blue Ridge Gymnasium', 86, 'Rubber', 'indoor', 'standard', 'half', 'some', 'Good', 'Indoor half-court with rubber flooring, well-maintained and suitable for practice.', 4.0, 7),
(87, 'Crystal Lake Sports Court', 87, 'Concrete', 'outdoor', 'standard', 'half', 'some', 'Good', 'Outdoor half-court setup, perfect for a low-key game by the lake.', 3.8, 9),
(88, 'Pinewood Rec Center', 88, 'Wood', 'indoor', 'non-standard', 'full', 'none', 'Fair', 'Indoor full-court setup, a bit outdated but functional for casual play.', 3.6, 10),
(89, 'Grandview Basketball Arena', 89, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup, great for competitive games and tournaments.', 4.4, 11),
(90, 'Silver Pine Court', 90, 'Rubber', 'indoor', 'non-standard', 'half', 'none', 'Fair', 'Indoor half-court setup, limited lighting and surface wear, ideal for quick games.', 3.2, 6),
(91, 'Woodland Hills Rec Center', 91, 'Concrete', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup with great lighting and minimal surface wear.', 4.5, 10),
(92, 'Sunset Ridge Court', 92, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Good', 'Indoor half-court setup, suitable for small games and practice sessions.', 3.9, 8),
(93, 'Shady Grove Sports Complex', 93, 'Asphalt', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup, great for evening play and casual games.', 4.1, 9),
(94, 'Red Rock Park Court', 94, 'Rubber', 'indoor', 'standard', 'half', 'none', 'Fair', 'Indoor half-court, well-maintained but not ideal for high-level play.', 3.4, 6),
(95, 'Rocky Mountain Rec Center', 95, 'Concrete', 'outdoor', 'standard', 'full', 'some', 'Good', 'Outdoor full-court setup with amazing mountain views, great for a pickup game.', 4.2, 8),
(96, 'Golden Oak Court', 96, 'Wood', 'indoor', 'non-standard', 'half', 'none', 'Fair', 'Indoor half-court with wear and limited lighting, good for practice sessions.', 3.5, 7),
(97, 'Lakeside Rec Center', 97, 'Asphalt', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor full-court setup, perfect for casual games with great lake views.', 4.6, 12),
(98, 'Blue Mountain Court', 98, 'Rubber', 'indoor', 'standard', 'half', 'some', 'Fair', 'Indoor half-court with rubber flooring, suitable for short practice sessions.', 3.3, 6),
(99, 'Sunshine Park Court', 99, 'Concrete', 'outdoor', 'standard', 'full', 'none', 'Good', 'Outdoor full-court setup, great for casual games in the sun.', 4.4, 11);
(100, 'Evergreen Recreation Court', 100, 'Concrete', 'outdoor', 'non-standard', 'full', 'none', 'Fair', 'Outdoor full-court setup, great for pick-up games during the day.', 3.5, 6);

-- since favoriteCourtID is auto incremented it does not need to be included in insert statement
INSERT INTO FavoriteCourt (added, courtID) VALUES
('2025-01-01 10:00:00', 1),
('2025-01-02 10:10:00', 2),
('2025-01-03 11:20:00', 3),
('2025-01-04 12:30:00', 4),
('2025-01-05 13:40:00', 5),
('2025-01-06 14:50:00', 6),
('2025-01-07 15:00:00', 7),
('2025-01-08 16:10:00', 8),
('2025-01-09 17:20:00', 9),
('2025-01-10 18:30:00', 10),
('2025-01-11 19:40:00', 11),
('2025-01-12 20:50:00', 12),
('2025-01-13 21:00:00', 13),
('2025-01-14 22:10:00', 14),
('2025-01-15 23:20:00', 15),
('2025-01-16 00:30:00', 16),
('2025-01-17 01:40:00', 17),
('2025-01-18 02:50:00', 18),
('2025-01-19 03:00:00', 19),
('2025-01-20 04:10:00', 20),
('2025-01-21 05:20:00', 21),
('2025-01-22 06:30:00', 22),
('2025-01-23 07:40:00', 23),
('2025-01-24 08:50:00', 24),
('2025-01-25 09:00:00', 25),
('2025-01-26 10:10:00', 26),
('2025-01-27 11:20:00', 27),
('2025-01-28 12:30:00', 28),
('2025-01-29 13:40:00', 29),
('2025-01-30 14:50:00', 30),
('2025-01-31 15:00:00', 31),
('2025-02-01 16:10:00', 32),
('2025-02-02 17:20:00', 33),
('2025-02-03 18:30:00', 34),
('2025-02-04 19:40:00', 35),
('2025-02-05 20:50:00', 36),
('2025-02-06 21:00:00', 37),
('2025-02-07 22:10:00', 38),
('2025-02-08 23:20:00', 39),
('2025-02-09 00:30:00', 40),
('2025-02-10 01:40:00', 41),
('2025-02-11 02:50:00', 42),
('2025-02-12 03:00:00', 43),
('2025-02-13 04:10:00', 44),
('2025-02-14 05:20:00', 45),
('2025-02-15 06:30:00', 46),
('2025-02-16 07:40:00', 47),
('2025-02-17 08:50:00', 48),
('2025-02-18 09:00:00', 49),
('2025-02-19 10:10:00', 50),
('2025-02-20 11:20:00', 51),
('2025-02-21 12:30:00', 52),
('2025-02-22 13:40:00', 53),
('2025-02-23 14:50:00', 54),
('2025-02-24 15:00:00', 55),
('2025-02-25 16:10:00', 56),
('2025-02-26 17:20:00', 57),
('2025-02-27 18:30:00', 58),
('2025-02-28 19:40:00', 59),
('2025-03-01 20:50:00', 60),
('2025-03-02 21:00:00', 61),
('2025-03-03 22:10:00', 62),
('2025-03-04 23:20:00', 63),
('2025-03-05 00:30:00', 64),
('2025-03-06 01:40:00', 65),
('2025-03-07 02:50:00', 66),
('2025-03-08 03:00:00', 67),
('2025-03-09 04:10:00', 68),
('2025-03-10 05:20:00', 69),
('2025-03-11 06:30:00', 70),
('2025-03-12 07:40:00', 71),
('2025-03-13 08:50:00', 72),
('2025-03-14 09:00:00', 73),
('2025-03-15 10:10:00', 74),
('2025-03-16 11:20:00', 75),
('2025-03-17 12:30:00', 76),
('2025-03-18 13:40:00', 77),
('2025-03-19 14:50:00', 78),
('2025-03-20 15:00:00', 79),
('2025-03-21 16:10:00', 80),
('2025-03-22 17:20:00', 81),
('2025-03-23 18:30:00', 82),
('2025-03-24 19:40:00', 83),
('2025-03-25 20:50:00', 84),
('2025-03-26 21:00:00', 85),
('2025-03-27 22:10:00', 86),
('2025-03-28 23:20:00', 87),
('2025-03-29 00:30:00', 88),
('2025-03-30 01:40:00', 89),
('2025-03-31 02:50:00', 90),
('2025-04-01 03:00:00', 91),
('2025-04-02 04:10:00', 92),
('2025-04-03 05:20:00', 93),
('2025-04-04 06:30:00', 94),
('2025-04-05 07:40:00', 95),
('2025-04-06 08:50:00', 96),
('2025-04-07 09:00:00', 97),
('2025-04-08 10:10:00', 98),
('2025-04-09 11:20:00', 99),
('2025-04-10 12:30:00', 100);

COMMIT;