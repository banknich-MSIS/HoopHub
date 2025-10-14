from datetime import datetime, date, time
from app import db

class Team(db.Model):
    __tablename__ = 'Team'
    
    teamID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    teamName = db.Column(db.String(100), nullable=False)
    createdAt = db.Column(db.Date, default=date.today)
    updatedAt = db.Column(db.Date, default=date.today)
    captainID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    
    # Relationships
    captain = db.relationship('User', backref='captained_teams')
    members = db.relationship('Members', backref='team', lazy='dynamic')
    games_team1 = db.relationship('GameStat', foreign_keys='GameStat.team1ID', backref='team1')
    games_team2 = db.relationship('GameStat', foreign_keys='GameStat.team2ID', backref='team2')
    
    def __repr__(self):
        return f'<Team {self.teamName}>'

class Members(db.Model):
    __tablename__ = 'Members'
    
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False, primary_key=True)
    teamID = db.Column(db.Integer, db.ForeignKey('Team.teamID'), nullable=False, primary_key=True)
    role = db.Column(db.String(25), nullable=False)
    joinedAt = db.Column(db.Date, default=date.today)
    
    # Relationships
    user = db.relationship('User', backref='team_memberships')
    
    def __repr__(self):
        return f'<Members User {self.userID} in Team {self.teamID} as {self.role}>'

class GameStat(db.Model):
    __tablename__ = 'GameStat'
    
    gameID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    date = db.Column(db.Date)
    gameType = db.Column(db.Enum('1v1', '2v2', '3v3', '4v4', '5v5', '21', 'king of the court', 'pig', 'horse', 'other', name='game_type'))
    createdAt = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    updatedAt = db.Column(db.TIMESTAMP, default=datetime.utcnow, onupdate=datetime.utcnow)
    locationID = db.Column(db.Integer, db.ForeignKey('Location.locationID'))
    team1ID = db.Column(db.Integer, db.ForeignKey('Team.teamID'))
    team2ID = db.Column(db.Integer, db.ForeignKey('Team.teamID'))
    team1Score = db.Column(db.Integer)
    team2Score = db.Column(db.Integer)
    duration = db.Column(db.Time)
    createdByUserID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    
    # Relationships
    location = db.relationship('Location', backref='location_games')
    team1 = db.relationship('Team', foreign_keys=[team1ID], backref='games_as_team1')
    team2 = db.relationship('Team', foreign_keys=[team2ID], backref='games_as_team2')
    created_by = db.relationship('User', backref='created_games')
    player_stats = db.relationship('PlayerStat', backref='game', lazy='dynamic')
    
    def __repr__(self):
        return f'<GameStat {self.gameType} on {self.date}>'

class PlayerStat(db.Model):
    __tablename__ = 'PlayerStat'
    
    playerStatID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    gameID = db.Column(db.Integer, db.ForeignKey('GameStat.gameID'))
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    statDate = db.Column(db.Date, nullable=False, default=date.today)
    points = db.Column(db.Integer, default=0)
    rebounds = db.Column(db.Integer, default=0)
    assists = db.Column(db.Integer, default=0)
    steals = db.Column(db.Integer, default=0)
    blocks = db.Column(db.Integer, default=0)
    turnovers = db.Column(db.Integer, default=0)
    minutesPlayed = db.Column(db.Integer, default=0)
    
    # Relationships
    user = db.relationship('User', backref='player_stats')
    game = db.relationship('GameStat', backref='game_player_stats')
    
    @property
    def total_stats(self):
        return self.points + self.rebounds + self.assists + self.steals + self.blocks - self.turnovers
    
    def __repr__(self):
        return f'<PlayerStat User {self.userID} in Game {self.gameID}: {self.points}P/{self.rebounds}R/{self.assists}A>'

class Invite(db.Model):
    __tablename__ = 'Invite'
    
    inviteID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    senderID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    receiverID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    type = db.Column(db.Enum('Game', 'Training', name='invite_type'), nullable=False)
    inviteDate = db.Column(db.Date)
    inviteTime = db.Column(db.Time)
    sent = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    status = db.Column(db.Enum('pending', 'accepted', 'declined', 'confirmed', 'rejected', name='invite_status'), default='pending')
    note = db.Column(db.Text)
    
    # Relationships
    sender = db.relationship('User', foreign_keys=[senderID], backref='sent_invites')
    receiver = db.relationship('User', foreign_keys=[receiverID], backref='received_invites')
    
    def __repr__(self):
        return f'<Invite {self.type} from User {self.senderID} to User {self.receiverID} ({self.status})>'
