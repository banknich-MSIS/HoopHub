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

COMMIT;