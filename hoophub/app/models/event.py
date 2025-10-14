from datetime import datetime, date, time
from app import db

class Event(db.Model):
    __tablename__ = 'Event'
    
    eventID = db.Column(db.Integer, primary_key=True)
    eventName = db.Column(db.String(50))
    eventDate = db.Column(db.Date)
    eventTime = db.Column(db.Time)
    locationID = db.Column(db.Integer, db.ForeignKey('Location.locationID'), nullable=False)
    courtID = db.Column(db.Integer, db.ForeignKey('Court.courtID'))
    eventType = db.Column(db.Enum('Game', 'Practice', 'Tournament', name='event_type'))
    eventDescription = db.Column(db.Text)
    createdByUserID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    isPublic = db.Column(db.Boolean, default=True)
    maxParticipants = db.Column(db.Integer)
    status = db.Column(db.String(20), default='Upcoming')
    createdAt = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    
    # Relationships
    creator = db.relationship('User', backref='created_events', lazy='dynamic')
    registrations = db.relationship('EventRegistration', backref='event', lazy='dynamic')
    
    @property
    def registered_count(self):
        return self.registrations.count()
    
    @property
    def is_full(self):
        return self.maxParticipants and self.registered_count >= self.maxParticipants
    
    def __repr__(self):
        return f'<Event {self.eventName} on {self.eventDate}>'

class EventRegistration(db.Model):
    __tablename__ = 'EventRegistration'
    
    registrationID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    eventID = db.Column(db.Integer, db.ForeignKey('Event.eventID'), nullable=False)
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    registeredAt = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    status = db.Column(db.String(20), default='registered')
    
    # Ensure unique registration per user per event
    __table_args__ = (db.UniqueConstraint('eventID', 'userID', name='unique_event_user_registration'),)
    
    def __repr__(self):
        return f'<EventRegistration User {self.userID} for Event {self.eventID}>'
