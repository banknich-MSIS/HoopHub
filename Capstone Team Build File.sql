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