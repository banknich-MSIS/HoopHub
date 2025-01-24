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
