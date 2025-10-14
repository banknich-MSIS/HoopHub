from flask_sqlalchemy import SQLAlchemy
from flask_login import UserMixin
from werkzeug.security import generate_password_hash, check_password_hash
from datetime import datetime, date
from app import db

class UserType(db.Model):
    __tablename__ = 'UserType'
    
    userTypeID = db.Column(db.Integer, primary_key=True)
    typeName = db.Column(db.String(25))
    
    # Relationships
    users = db.relationship('User', backref='user_type', lazy='dynamic')

class User(UserMixin, db.Model):
    __tablename__ = 'User'
    
    userID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    userTypeID = db.Column(db.Integer, db.ForeignKey('UserType.userTypeID'))
    userName = db.Column(db.String(30))
    userPassword = db.Column(db.String(255))
    email = db.Column(db.String(45), unique=True, nullable=False)
    firstName = db.Column(db.String(25))
    middleInitial = db.Column(db.String(25))
    lastName = db.Column(db.String(25))
    phoneNumber = db.Column(db.String(20))
    addressID = db.Column(db.Integer, db.ForeignKey('Address.addressID'))
    dateOfBirth = db.Column(db.Date)
    userBio = db.Column(db.Text)
    accountCreatedDate = db.Column(db.Date, default=date.today)
    profilePicture = db.Column(db.String(255))
    
    # Relationships
    address = db.relationship('Address', backref='user')
    trainer = db.relationship('Trainer', backref='user', uselist=False)
    reviews = db.relationship('Review', backref='user', lazy='dynamic')
    friendships_initiated = db.relationship('Friendship', foreign_keys='Friendship.userID', backref='user', lazy='dynamic')
    friendships_received = db.relationship('Friendship', foreign_keys='Friendship.friendID', backref='friend', lazy='dynamic')
    events_created = db.relationship('Event', backref='creator', lazy='dynamic')
    event_registrations = db.relationship('EventRegistration', backref='user', lazy='dynamic')
    game_stats = db.relationship('GameStat', backref='user', lazy='dynamic')
    player_stats = db.relationship('PlayerStat', backref='user', lazy='dynamic')
    active_players = db.relationship('ActivePlayers', backref='user', lazy='dynamic')
    favorite_courts = db.relationship('FavoriteCourt', backref='user', lazy='dynamic')
    notifications = db.relationship('Notification', backref='user', lazy='dynamic')
    messages_sent = db.relationship('Message', foreign_keys='Message.senderID', backref='sender', lazy='dynamic')
    messages_received = db.relationship('Message', foreign_keys='Message.receiverID', backref='receiver', lazy='dynamic')
    
    def get_id(self):
        return str(self.userID)
    
    def set_password(self, password):
        self.userPassword = generate_password_hash(password)
    
    def check_password(self, password):
        return check_password_hash(self.userPassword, password)
    
    @property
    def full_name(self):
        return f"{self.firstName} {self.lastName}".strip()
    
    def __repr__(self):
        return f'<User {self.email}>'

class Trainer(db.Model):
    __tablename__ = 'Trainer'
    
    trainerID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'), unique=True)
    specialty = db.Column(db.Enum('Skill Development', 'Strength and Conditioning', 'Position-Specific Training', 'Shooting', 'Defense', 'Ball Handling', name='trainer_specialty'))
    experience_years = db.Column(db.Integer)
    hourly_rate = db.Column(db.Numeric(10, 2))
    certifications = db.Column(db.Text)
    availability = db.Column(db.Text)
    
    def __repr__(self):
        return f'<Trainer {self.user.full_name if self.user else "Unknown"}>'
