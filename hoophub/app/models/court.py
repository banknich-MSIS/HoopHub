from datetime import datetime, date
from app import db

class Address(db.Model):
    __tablename__ = 'Address'
    
    addressID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    addressType = db.Column(db.Enum('Court', 'Home', name='address_type'), nullable=False, default='Court')
    state = db.Column(db.String(50))
    zip = db.Column(db.String(10))
    city = db.Column(db.String(50))
    street = db.Column(db.String(50))
    
    # Relationships
    location = db.relationship('Location', backref='address', uselist=False)
    courts = db.relationship('Court', backref='address', lazy='dynamic')
    
    @property
    def full_address(self):
        return f"{self.street}, {self.city}, {self.state} {self.zip}"
    
    def __repr__(self):
        return f'<Address {self.full_address}>'

class Location(db.Model):
    __tablename__ = 'Location'
    
    locationID = db.Column(db.Integer, primary_key=True)
    addressID = db.Column(db.Integer, db.ForeignKey('Address.addressID'))
    accessType = db.Column(db.Enum('Private', 'Public', name='access_type'), nullable=False)
    latitude = db.Column(db.Numeric(9, 6))
    longitude = db.Column(db.Numeric(9, 6))
    
    # Relationships
    hours_of_operation = db.relationship('HoursOfOperation', backref='location', lazy='dynamic')
    events = db.relationship('Event', backref='location', lazy='dynamic')
    games = db.relationship('GameStat', backref='location', lazy='dynamic')
    
    def __repr__(self):
        return f'<Location {self.locationID}>'

class HoursOfOperation(db.Model):
    __tablename__ = 'HoursOfOperation'
    
    hoursID = db.Column(db.Integer, primary_key=True)
    locationID = db.Column(db.Integer, db.ForeignKey('Location.locationID'))
    dayOfWeek = db.Column(db.Enum('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday', name='day_of_week'))
    openTime = db.Column(db.Time)
    closeTime = db.Column(db.Time)
    period = db.Column(db.Integer)
    
    def __repr__(self):
        return f'<HoursOfOperation {self.dayOfWeek} {self.openTime}-{self.closeTime}>'

class Court(db.Model):
    __tablename__ = 'Court'
    
    courtID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    name = db.Column(db.String(100), nullable=False)
    addressID = db.Column(db.Integer, db.ForeignKey('Address.addressID'))
    surfaceType = db.Column(db.Enum('wooden', 'blacktop', 'other', name='surface_type'))
    courtType = db.Column(db.Enum('indoor', 'outdoor', name='court_type'))
    rimSize = db.Column(db.Enum('standard', 'non-standard', name='rim_size'))
    courtSize = db.Column(db.Enum('full', 'half', 'other', name='court_size'))
    lightingAvailable = db.Column(db.Enum('none', 'some', 'full', name='lighting_available'))
    courtCondition = db.Column(db.String(20))
    latitude = db.Column(db.Numeric(9, 6))
    longitude = db.Column(db.Numeric(9, 6))
    profilePicture = db.Column(db.String(255))
    
    # Relationships
    reviews = db.relationship('Review', backref='court', lazy='dynamic')
    favorite_courts = db.relationship('FavoriteCourt', backref='court', lazy='dynamic')
    active_players = db.relationship('ActivePlayers', backref='court', lazy='dynamic')
    events = db.relationship('Event', backref='court', lazy='dynamic')
    court_of_the_week = db.relationship('CourtOfTheWeek', backref='court', lazy='dynamic')
    
    @property
    def average_rating(self):
        reviews = self.reviews.all()
        if not reviews:
            return 0.0
        return sum(review.rating for review in reviews) / len(reviews)
    
    @property
    def review_count(self):
        return self.reviews.count()
    
    @property
    def active_player_count(self):
        return self.active_players.count()
    
    def __repr__(self):
        return f'<Court {self.name}>'

class FavoriteCourt(db.Model):
    __tablename__ = 'FavoriteCourt'
    
    favoriteCourtID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    courtID = db.Column(db.Integer, db.ForeignKey('Court.courtID'))
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    added = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    
    def __repr__(self):
        return f'<FavoriteCourt {self.courtID} for User {self.userID}>'

class ActivePlayers(db.Model):
    __tablename__ = 'ActivePlayers'
    
    activePlayerID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    courtID = db.Column(db.Integer, db.ForeignKey('Court.courtID'))
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    checkInTime = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    checkOutTime = db.Column(db.TIMESTAMP)
    
    def __repr__(self):
        return f'<ActivePlayer {self.userID} at Court {self.courtID}>'

class CourtOfTheWeek(db.Model):
    __tablename__ = 'CourtOfTheWeek'
    
    cotwID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    courtID = db.Column(db.Integer, db.ForeignKey('Court.courtID'))
    startDate = db.Column(db.Date)
    endDate = db.Column(db.Date)
    
    def __repr__(self):
        return f'<CourtOfTheWeek {self.courtID} {self.startDate} - {self.endDate}>'
