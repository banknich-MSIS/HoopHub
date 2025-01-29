-- Capstone Team Build File
-- Drop existing tables to avoid conflicts
DROP TABLE IF EXISTS User;
DROP TABLE IF EXISTS UserType;
DROP TABLE IF EXISTS Address;
DROP TABLE IF EXISTS Location;
DROP TABLE IF EXISTS HoursOfOperation;
DROP TABLE IF EXISTS Event;
DROP TABLE IF EXISTS Friendship;
DROP TABLE IF EXISTS Team;
DROP TABLE IF EXISTS Members;
DROP TABLE IF EXISTS Court;
DROP TABLE IF EXISTS FavoriteCourt;
DROP TABLE IF EXISTS GameInvite;
DROP TABLE IF EXISTS GameStat;
DROP TABLE IF EXISTS PlayerStat;
DROP TABLE IF EXISTS Review;
DROP TABLE IF EXISTS Notification;

-- Tables without FK's

CREATE TABLE UserType (
    userTypeID int PRIMARY KEY,
    typeName varchar(25)
);

CREATE TABLE Address (
    addressID int PRIMARY KEY,
    addressType ENUM('Court', 'Home'),
    state varchar(50),
    zip varchar(10),
    city varchar(50),
    street varchar(50)
);

-- Tables with FK's

-- Changed accesible name to avoid backticks.
CREATE TABLE Location (
    locationID INT PRIMARY KEY,
    addressID INT,
    accessType ENUM('Private', 'Public') NOT NULL,
    latitude DECIMAL(9,6),
    longitude DECIMAL(9,6),
    FOREIGN KEY (addressID) REFERENCES Address(addressID)
);

-- added FK, eventTime, & locationID
CREATE TABLE Event (
    eventID int PRIMARY KEY,
    eventName varchar(50),
    eventDate date,
    eventTime time,
    locationID int NOT NULL,
    eventType ENUM('Game', 'Practice', 'Tournament'),
    eventDescription TEXT,
    FOREIGN KEY (locationID) REFERENCES Location (LocationID)
);

CREATE TABLE HoursOfOperation (
    hoursID int PRIMARY KEY,
    locationID int,
    dayOfWeek ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
    openTime time,
    closeTime time,
    period int,
    FOREIGN KEY (locationID) REFERENCES Location(locationID)
);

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
    userBio TEXT,
    accountCreatedDate date,
    profilePicture varchar(255),
    FOREIGN KEY (userTypeID) REFERENCES UserType(userTypeID),
    FOREIGN KEY (addressID) REFERENCES Address(addressID)
);

-- added two FK's, user1 & user2, and unique key
CREATE TABLE Friendship (
    friendshipID int PRIMARY KEY AUTO_INCREMENT,
    userID1 int NOT NULL,
    userID2 int NOT NULL,
    status ENUM('accepted', 'declined', 'pending') NOT NULL,
    creationDate date,
    FOREIGN KEY (userID1) REFERENCES User(userID),
    FOREIGN KEY (userID2) REFERENCES User(userID),
    UNIQUE KEY unique_friendship (userID1, userID2)
);

CREATE TABLE Members (
    userID int NOT NULL,
    teamID int NOT NULL,
    role varchar(25) NOT NULL,
    joinedAt date,
    FOREIGN KEY (userID) REFERENCES User(userID),
    FOREIGN KEY (teamID) REFERENCES Team(teamID),
    PRIMARY KEY (userID, teamID)
);

CREATE TABLE Court (
    courtID INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    locationID INT,
    surfaceType VARCHAR(50),
    indoorOutdoor ENUM('indoor', 'outdoor'),
    rimSize ENUM('standard', 'non-standard'),
    courtSize ENUM('full', 'half', 'other'),
    lightingAvailable ENUM('none', 'some', 'full'),
    courtCondition VARCHAR(20),
    courtDescription TEXT,
    ratingAverage DECIMAL(3, 2),
    totalReviews INT,
    FOREIGN KEY (locationID) REFERENCES Location(locationID)
);

CREATE TABLE FavoriteCourt (
    favoriteCourtID int PRIMARY KEY AUTO_INCREMENT,
    added timestamp DEFAULT CURRENT_TIMESTAMP,
    courtID int,
    FOREIGN KEY (courtID) REFERENCES Court(courtID)
);

CREATE TABLE GameInvite (
    inviteID int PRIMARY KEY AUTO_INCREMENT,
    senderID int,
    receiverID int,
    sent timestamp,
    status ENUM('accepted', 'declined', 'pending'),
    note TEXT,
    FOREIGN KEY (senderID) REFERENCES User(userID),
    FOREIGN KEY (receiverID) REFERENCES User(userID)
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
    type ENUM('friend request', 'game invite', 'other'),
    content TEXT,
    sent timestamp,
    FOREIGN KEY (userID) REFERENCES User(userID)
);


-- added captainID and changed up date logic.
CREATE TABLE Team (
    teamID INT PRIMARY KEY AUTO_INCREMENT,
    teamName VARCHAR(100) NOT NULL,
    creationDate DATE,
    captainID INT,
    FOREIGN KEY (captainID) REFERENCES User(userID)
);

-- added Team1, Team2, Duration, FK's, and locationID
CREATE TABLE GameStat (
    gameID INT PRIMARY KEY AUTO_INCREMENT,
    date DATE,
    gameType ENUM('1v1', '2v2', '3v3', '4v4', '5v5', '21', 'king of the court', 'pig', 'horse', 'other'),
    createdAt TIMESTAMP,
    updatedAt TIMESTAMP,
    locationID INT,
    team1ID INT,
    team2ID INT,
    team1Score INT,
    team2Score INT,
    duration TIME,
    FOREIGN KEY (locationID) REFERENCES Location(locationID),
    FOREIGN KEY (team1ID) REFERENCES Team(teamID),
    FOREIGN KEY (team2ID) REFERENCES Team(teamID)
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
(30, 'Home', 'Utah', '84101', 'Salt Lake City', '909 Temple Square');
(31, 'Court', 'California', '90001', 'Los Angeles', '123 Hollywood Blvd'),
(32, 'Home', 'Texas', '75201', 'Dallas', '456 Park Ave'),
(33, 'Court', 'Florida', '33101', 'Miami', '789 Ocean Drive'),
(34, 'Home', 'New York', '10001', 'New York', '101 Fifth Ave'),
(35, 'Court', 'Illinois', '60601', 'Chicago', '123 State St');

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
(30, 'Basketball Carnival', '2025-10-10', 'Tournament', 'Carnival-themed basketball tournament');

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
(30, 'pending', '2025-02-22');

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
(30, 'Cavaliers', '2025-03-09', '2025-03-09');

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
('2025-04-06', '5v5', '2025-04-06 23:00:00', '2025-04-06 23:00:00');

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
(30, 2, 'joshua_miller', 'hashed_password30', 'joshua.miller@example.com', 'Joshua', 'D', 'Miller', '555-0130', 30, '1993-10-18', 'College basketball player turned trainer', '2025-01-30', 'http://example.com/profile30.jpg');

insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (1, 1, 'Public', 52.098941, 58.016502);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (2, 2, 'Public', -32.115991, 1.679699);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (3, 3, 'Public', -56.878522, -33.382222);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (4, 4, 'Private', 33.257345, -60.497422);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (5, 5, 'Public', -66.078722, -174.732866);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (6, 6, 'Private', 16.682285, -66.651323);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (7, 7, 'Private', 37.83909, 31.034153);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (8, 8, 'Private', 60.758141, -110.945477);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (9, 9, 'Private', 38.225508, -160.66359);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (10, 10, 'Public', -24.321127, -124.429612);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (11, 11, 'Private', -56.055915, -98.002327);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (12, 12, 'Public', -53.84651, -70.94565);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (13, 13, 'Private', 23.333373, -144.401729);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (14, 14, 'Public', -31.434121, -98.705561);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (15, 15, 'Private', 4.348863, 61.521894);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (16, 16, 'Public', 23.471122, -48.174214);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (17, 17, 'Public', 70.940422, -134.309423);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (18, 18, 'Public', -65.553172, -138.476212);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (19, 19, 'Private', 85.473932, 14.67579);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (20, 20, 'Private', 56.742301, -35.363812);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (21, 21, 'Private', -30.874937, 103.470542);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (22, 22, 'Public', -9.056554, -153.439138);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (23, 23, 'Private', 29.159533, -100.765523);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (24, 24, 'Public', -17.957451, 107.852667);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (25, 25, 'Public', 47.328807, -11.241454);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (26, 26, 'Private', -53.934128, 175.810596);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (27, 27, 'Private', 51.420348, 2.179976);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (28, 28, 'Private', 35.523226, 42.104689);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (29, 29, 'Private', 10.422526, 46.762845);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (30, 30, 'Private', -43.992032, 16.639214);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (31, 31, 'Private', -23.137061, 107.473056);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (32, 32, 'Public', -41.761508, 173.457691);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (33, 33, 'Private', -19.653259, -51.594921);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (34, 34, 'Private', -10.793226, -142.073398);
insert into Location (locationID, addressID, `accessible`, latitude, longitude) values (35, 35, 'Private', 14.474907, 132.901864);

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
(30, 5, 'Tuesday', '08:30:00', '18:30:00', 1);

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
(30, 8, 'Player', '2022-02-26');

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
(30, 'Brookstone Court', 30, 'Rubber', 'indoor', 'non-standard', 'full', 'full', 'Good', 'An indoor court with rubber floors, full-court setup, good for competitive play.', 4.0, 10);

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
('2025-01-30 14:50:00', 30);

INSERT INTO GameInvite (senderID, receiverID, sent, status, note) VALUES
(1, 2, '2025-01-01 08:00:00', 'accepted', 'Looking forward to playing!'),
(1, 3, '2025-01-01 08:05:00', 'pending', 'Are you available for a game?'),
(2, 1, '2025-01-01 09:00:00', 'declined', 'Sorry, I have other plans.'),
(2, 4, '2025-01-01 09:30:00', 'accepted', 'Sounds good, see you soon!'),
(3, 5, '2025-01-02 10:00:00', 'pending', 'Do you want to play this afternoon?'),
(4, 6, '2025-01-02 10:10:00', 'accepted', 'Let’s do it!'),
(5, 7, '2025-01-02 11:00:00', 'declined', 'Can’t make it today.'),
(6, 8, '2025-01-02 11:15:00', 'pending', 'How about tomorrow morning?'),
(7, 9, '2025-01-03 12:00:00', 'accepted', 'Yes, I’m in!'),
(8, 10, '2025-01-03 12:30:00', 'pending', 'Are you free this evening?'),
(9, 1, '2025-01-03 13:00:00', 'declined', 'Sorry, I have a prior commitment.'),
(10, 2, '2025-01-03 13:15:00', 'pending', 'Let’s play after lunch.'),
(1, 11, '2025-01-04 14:00:00', 'accepted', 'I’m ready to play!'),
(2, 12, '2025-01-04 14:30:00', 'declined', 'Not today, maybe next time.'),
(3, 13, '2025-01-04 15:00:00', 'pending', 'Are you available for a game this evening?'),
(4, 14, '2025-01-04 15:30:00', 'accepted', 'Sounds good!'),
(5, 15, '2025-01-04 16:00:00', 'pending', 'Can you make it tomorrow?'),
(6, 16, '2025-01-05 09:00:00', 'declined', 'I’m busy this weekend.'),
(7, 17, '2025-01-05 09:30:00', 'accepted', 'Let’s play at noon!'),
(8, 18, '2025-01-05 10:00:00', 'pending', 'Do you want to play after lunch?'),
(9, 19, '2025-01-05 10:30:00', 'accepted', 'Sure, I’m in!'),
(10, 20, '2025-01-05 11:00:00', 'pending', 'How about 3pm?'),
(11, 12, '2025-01-04 14:00:00', 'accepted', 'I’m ready to play!'),
(12, 13, '2025-01-04 14:30:00', 'declined', 'Not today, maybe next time.'),
(13, 14, '2025-01-04 15:00:00', 'pending', 'Are you available for a game this evening?'),
(14, 15, '2025-01-04 15:30:00', 'accepted', 'Sounds good!'),
(15, 16, '2025-01-04 16:00:00', 'pending', 'Can you make it tomorrow?'),
(16, 17, '2025-01-05 09:00:00', 'declined', 'I’m busy this weekend.'),
(17, 18, '2025-01-05 09:30:00', 'accepted', 'Let’s play at noon!'),
(18, 19, '2025-01-05 10:00:00', 'pending', 'Do you want to play after lunch?'),
(19, 20, '2025-01-05 10:30:00', 'accepted', 'Sure, I’m in!'),
(20, 21, '2025-01-05 11:00:00', 'pending', 'How about 3pm?'),
(21, 22, '2025-01-06 12:00:00', 'accepted', 'I’ll be there!'),
(22, 23, '2025-01-06 12:30:00', 'pending', 'Are you free later this week?'),
(23, 24, '2025-01-06 13:00:00', 'accepted', 'Let’s do it!'),
(24, 25, '2025-01-06 13:30:00', 'declined', 'Can’t make it, sorry!'),
(25, 26, '2025-01-06 14:00:00', 'pending', 'How about tomorrow afternoon?'),
(26, 27, '2025-01-06 14:30:00', 'accepted', 'That works for me!'),
(27, 28, '2025-01-06 15:00:00', 'pending', 'Let me know if you’re free to play this weekend.'),
(28, 29, '2025-01-06 15:30:00', 'accepted', 'Sounds great!'),
(29, 30, '2025-01-07 09:00:00', 'pending', 'Can you make it at noon tomorrow?'),
(30, 31, '2025-01-07 09:30:00', 'accepted', 'I’ll be ready!');

INSERT INTO PlayerStat (gameID, userID, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed) VALUES
(1, 1, 15, 5, 3, 2, 1, 1, 30),
(1, 2, 10, 6, 2, 1, 1, 2, 28),
(2, 3, 20, 8, 4, 3, 2, 1, 35),
(2, 4, 12, 4, 5, 1, 0, 3, 32),
(3, 5, 18, 7, 2, 2, 1, 4, 29),
(3, 6, 22, 9, 3, 3, 1, 1, 36),
(4, 7, 16, 5, 4, 1, 2, 2, 30),
(4, 8, 14, 3, 6, 2, 0, 1, 32),
(5, 9, 25, 10, 4, 4, 3, 1, 38),
(5, 10, 10, 4, 3, 1, 0, 2, 30),
(6, 11, 19, 6, 5, 2, 1, 3, 34),
(6, 12, 13, 7, 2, 2, 1, 4, 28),
(7, 13, 17, 5, 3, 3, 2, 1, 33),
(7, 14, 11, 4, 4, 1, 0, 2, 29),
(8, 15, 18, 9, 4, 2, 1, 3, 37),
(8, 16, 14, 5, 3, 2, 0, 1, 30),
(9, 17, 22, 8, 5, 4, 1, 1, 36),
(9, 18, 12, 6, 3, 1, 1, 2, 32),
(10, 19, 21, 7, 2, 3, 2, 1, 34),
(10, 20, 15, 4, 6, 2, 0, 1, 30),
(11, 21, 16, 6, 4, 3, 1, 2, 33),
(11, 22, 10, 5, 3, 1, 0, 2, 28),
(12, 23, 19, 8, 3, 3, 1, 4, 35),
(12, 24, 14, 5, 2, 2, 1, 3, 32),
(13, 25, 20, 7, 4, 3, 2, 1, 36),
(13, 26, 13, 3, 5, 1, 0, 2, 30),
(14, 27, 17, 6, 4, 2, 1, 1, 32),
(14, 28, 12, 4, 6, 1, 0, 3, 28),
(15, 29, 18, 9, 3, 3, 2, 2, 34),
(15, 30, 14, 5, 4, 1, 0, 1, 29),
(16, 31, 19, 8, 3, 4, 1, 2, 36),
(16, 32, 15, 6, 5, 2, 0, 3, 30),
(17, 33, 23, 10, 2, 3, 2, 1, 38),
(17, 34, 11, 4, 6, 1, 0, 2, 32),
(18, 35, 20, 7, 3, 2, 1, 2, 35),
(18, 36, 16, 5, 4, 1, 0, 3, 31),
(19, 37, 18, 9, 2, 3, 1, 2, 33),
(19, 38, 14, 6, 4, 2, 0, 1, 29),
(20, 39, 22, 10, 5, 3, 2, 3, 37),
(20, 40, 12, 4, 6, 1, 0, 2, 30),
(21, 41, 19, 8, 4, 3, 1, 2, 34),
(21, 42, 11, 3, 5, 2, 0, 1, 28),
(22, 43, 16, 7, 3, 2, 1, 1, 33),
(22, 44, 14, 5, 6, 1, 0, 2, 30),
(23, 45, 20, 8, 4, 3, 1, 1, 36),
(23, 46, 13, 6, 3, 1, 0, 3, 32),
(24, 47, 19, 9, 4, 3, 2, 2, 35),
(24, 48, 12, 4, 5, 1, 0, 2, 28),
(25, 49, 18, 7, 2, 3, 1, 1, 34),
(25, 50, 15, 5, 3, 2, 0, 3, 31),
(26, 51, 17, 6, 4, 2, 1, 2, 33),
(26, 52, 11, 3, 5, 1, 0, 1, 29),
(27, 53, 21, 9, 2, 3, 1, 1, 37),
(27, 54, 14, 5, 4, 2, 0, 2, 32),
(28, 55, 18, 7, 3, 2, 1, 3, 34),
(28, 56, 15, 6, 4, 1, 0, 2, 30),
(29, 57, 22, 10, 5, 3, 2, 3, 36),
(29, 58, 12, 4, 3, 1, 0, 1, 31),
(30, 59, 19, 8, 4, 3, 1, 2, 35);

INSERT INTO Review (courtID, userID, description, rating, time) VALUES
(1, 1, 'Great court, lots of space and good lighting!', 4.5, '2025-01-01 10:00:00'),
(1, 2, 'Nice court but can get crowded at peak hours.', 3.8, '2025-01-02 11:30:00'),
(2, 3, 'A bit worn out, needs some repairs.', 2.5, '2025-01-03 14:00:00'),
(2, 4, 'Love playing here! Friendly atmosphere and always someone to play with.', 5.0, '2025-01-04 16:00:00'),
(3, 5, 'Court is in good condition, but sometimes noisy with nearby traffic.', 3.2, '2025-01-05 17:30:00'),
(3, 6, 'Decent court but not well maintained.', 3.0, '2025-01-06 08:00:00'),
(4, 7, 'Very clean and well lit, best court in town.', 4.9, '2025-01-07 18:00:00'),
(4, 8, 'Overall good, but could use more seating for spectators.', 3.7, '2025-01-08 13:00:00'),
(5, 9, 'Perfect for morning games, lots of space.', 4.3, '2025-01-09 07:00:00'),
(5, 10, 'Not enough courts available during weekends.', 2.8, '2025-01-10 12:00:00'),
(6, 11, 'Love the hardwood floor, but lighting could be improved.', 3.6, '2025-01-11 19:00:00'),
(6, 12, 'Nice court, but the lines need repainting.', 3.3, '2025-01-12 15:00:00'),
(7, 13, 'Clean court with great amenities. Worth visiting.', 4.8, '2025-01-13 20:00:00'),
(7, 14, 'Decent, but they need to fix the nets.', 3.5, '2025-01-14 10:00:00'),
(8, 15, 'Good spot for pick-up games, but often overcrowded.', 3.9, '2025-01-15 11:00:00'),
(8, 16, 'Nice court but not enough parking.', 3.0, '2025-01-16 14:00:00'),
(9, 17, 'Nice courts but too many people play here, especially weekends.', 2.9, '2025-01-17 16:30:00'),
(9, 18, 'Great location but needs better air circulation inside.', 3.4, '2025-01-18 13:00:00'),
(10, 19, 'Amazing facility, very well maintained.', 5.0, '2025-01-19 10:00:00'),
(10, 20, 'A bit too expensive but otherwise good.', 3.6, '2025-01-20 12:00:00'),
(11, 21, 'Good court for beginner level, not too difficult.', 4.1, '2025-01-21 09:00:00'),
(11, 22, 'Nice environment but needs more court options.', 3.2, '2025-01-22 11:30:00'),
(12, 23, 'One of the best courts in the area, highly recommend.', 5.0, '2025-01-23 14:00:00'),
(12, 24, 'Good but could use some seating for spectators.', 3.7, '2025-01-24 16:00:00'),
(13, 25, 'Hard to find parking, but the court itself is nice.', 3.1, '2025-01-25 17:00:00'),
(13, 26, 'Great place to play but it can get too hot during summer.', 3.8, '2025-01-26 10:00:00'),
(14, 27, 'Very good location for casual play with friends.', 4.5, '2025-01-27 08:00:00'),
(14, 28, 'Court needs maintenance, some cracks in the flooring.', 2.6, '2025-01-28 12:30:00'),
(15, 29, 'The court is great, but the neighborhood is a bit unsafe.', 3.4, '2025-01-29 14:00:00'),
(15, 30, 'Great court, but overcrowded during evenings.', 3.9, '2025-01-30 16:00:00'),
(16, 31, 'Fantastic atmosphere and high-quality court.', 5.0, '2025-01-31 17:00:00'),
(16, 32, 'Well-maintained but it can be expensive for frequent visits.', 3.5, '2025-02-01 10:00:00'),
(17, 33, 'Nice court but some of the nets were broken.', 3.0, '2025-02-02 11:00:00'),
(17, 34, 'Very clean and spacious, definitely would come back!', 4.8, '2025-02-03 13:00:00'),
(18, 35, 'Good location but the courts are often reserved for events.', 3.2, '2025-02-04 14:00:00'),
(18, 36, 'Great place, but the lighting could be improved.', 3.7, '2025-02-05 09:00:00'),
(19, 37, 'Good court overall but parking is an issue.', 3.0, '2025-02-06 12:00:00'),
(19, 38, 'Love the facility, would highly recommend for organized games.', 4.7, '2025-02-07 17:00:00'),
(20, 39, 'Great place to play, but needs more frequent maintenance.', 3.4, '2025-02-08 16:30:00'),
(20, 40, 'Court was in decent shape, but facilities could be improved.', 3.5, '2025-02-09 10:00:00'),
(21, 41, 'One of the best courts in the city. Highly recommended.', 5.0, '2025-02-10 14:00:00'),
(21, 42, 'Nice but needs a better seating area for spectators.', 3.9, '2025-02-11 13:00:00'),
(22, 43, 'This is the best court for serious players.', 5.0, '2025-02-12 15:00:00'),
(22, 44, 'Court is a bit old, needs renovation.', 2.8, '2025-02-13 18:00:00'),
(23, 45, 'Great court but the conditions are not always ideal.', 3.3, '2025-02-14 16:30:00'),
(23, 46, 'Nice court but not enough light at night.', 3.5, '2025-02-15 19:00:00'),
(24, 47, 'Good spot to play pick-up games, but it gets crowded quickly.', 3.9, '2025-02-16 09:00:00'),
(24, 48, 'A bit pricey, but great for serious players.', 4.2, '2025-02-17 12:00:00'),
(25, 49, 'Good court with high-quality flooring but lacks seating.', 3.8, '2025-02-18 15:00:00'),
(25, 50, 'Great court for beginner-level games. Perfect for learning.', 4.1, '2025-02-19 10:00:00'),
(26, 51, 'This court is great for competitive play.', 4.6, '2025-02-20 17:30:00'),
(26, 52, 'Nice court, but it could use more shading in summer.', 3.5, '2025-02-21 18:00:00'),
(27, 53, 'Overall great experience, will come again!', 4.8, '2025-02-22 09:00:00'),
(27, 54, 'Court is too small for competitive games.', 2.7, '2025-02-23 13:00:00'),
(28, 55, 'Amazing view and location for games. Will definitely return.', 4.9, '2025-02-24 16:30:00'),
(28, 56, 'Could be better maintained, but the location is great.', 3.3, '2025-02-25 12:00:00'),
(29, 57, 'Love this court! A great place to meet up with friends.', 4.7, '2025-02-26 14:00:00'),
(29, 58, 'Decent but could be better lit at night.', 3.4, '2025-02-27 18:00:00'),
(30, 59, 'Great for practice but not for competitive games.', 3.6, '2025-02-28 17:30:00'),
(30, 60, 'Awesome court, really clean and maintained well.', 4.8, '2025-03-01 10:00:00');

INSERT INTO Notification (userID, type, content, sent) VALUES
(1, 'friend request', 'User 2 sent you a friend request.', '2025-01-26 08:00:00'),
(2, 'game invite', 'User 3 invited you to a game at Court 5.', '2025-01-26 08:05:00'),
(3, 'other', 'Your game at Court 1 has been rescheduled.', '2025-01-26 08:10:00'),
(4, 'friend request', 'User 5 sent you a friend request.', '2025-01-26 08:15:00'),
(5, 'game invite', 'User 6 invited you to a game at Court 2.', '2025-01-26 08:20:00'),
(6, 'other', 'The court you reserved has been closed for maintenance.', '2025-01-26 08:25:00'),
(7, 'friend request', 'User 8 sent you a friend request.', '2025-01-26 08:30:00'),
(8, 'game invite', 'User 9 invited you to a game at Court 3.', '2025-01-26 08:35:00'),
(9, 'other', 'Your game at Court 4 has been cancelled.', '2025-01-26 08:40:00'),
(10, 'friend request', 'User 11 sent you a friend request.', '2025-01-26 08:45:00'),
(11, 'game invite', 'User 12 invited you to a game at Court 6.', '2025-01-26 08:50:00'),
(12, 'other', 'Your game at Court 7 has been rescheduled.', '2025-01-26 08:55:00'),
(13, 'friend request', 'User 14 sent you a friend request.', '2025-01-26 09:00:00'),
(14, 'game invite', 'User 15 invited you to a game at Court 8.', '2025-01-26 09:05:00'),
(15, 'other', 'Court 2 is now available for booking.', '2025-01-26 09:10:00'),
(16, 'friend request', 'User 17 sent you a friend request.', '2025-01-26 09:15:00'),
(17, 'game invite', 'User 18 invited you to a game at Court 9.', '2025-01-26 09:20:00'),
(18, 'other', 'Your court booking has been confirmed for Court 10.', '2025-01-26 09:25:00'),
(19, 'friend request', 'User 20 sent you a friend request.', '2025-01-26 09:30:00'),
(20, 'game invite', 'User 21 invited you to a game at Court 11.', '2025-01-26 09:35:00'),
(21, 'other', 'Court 12 is available for your game.', '2025-01-26 09:40:00'),
(22, 'friend request', 'User 23 sent you a friend request.', '2025-01-26 09:45:00'),
(23, 'game invite', 'User 24 invited you to a game at Court 13.', '2025-01-26 09:50:00'),
(24, 'other', 'Your game time at Court 14 has been updated.', '2025-01-26 09:55:00'),
(25, 'friend request', 'User 26 sent you a friend request.', '2025-01-26 10:00:00'),
(26, 'game invite', 'User 27 invited you to a game at Court 15.', '2025-01-26 10:05:00'),
(27, 'other', 'Your reservation at Court 16 has been confirmed.', '2025-01-26 10:10:00'),
(28, 'friend request', 'User 29 sent you a friend request.', '2025-01-26 10:15:00'),
(29, 'game invite', 'User 30 invited you to a game at Court 17.', '2025-01-26 10:20:00'),
(30, 'other', 'Court 18 has been reserved for your game.', '2025-01-26 10:25:00');

COMMIT;