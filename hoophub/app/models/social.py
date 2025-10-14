from datetime import datetime
from app import db

class Friendship(db.Model):
    __tablename__ = 'Friendship'
    
    friendshipID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    userID1 = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    userID2 = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    status = db.Column(db.Enum('accepted', 'declined', 'pending', name='friendship_status'), nullable=False)
    creationDate = db.Column(db.Date, default=datetime.utcnow().date())
    
    # Relationships
    user1 = db.relationship('User', foreign_keys=[userID1], backref='initiated_friendships')
    user2 = db.relationship('User', foreign_keys=[userID2], backref='received_friendships')
    
    # Ensure unique friendship between two users
    __table_args__ = (db.UniqueConstraint('userID1', 'userID2', name='unique_friendship'),)
    
    def __repr__(self):
        return f'<Friendship {self.userID1} -> {self.userID2} ({self.status})>'

class Review(db.Model):
    __tablename__ = 'Review'
    
    reviewID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    courtID = db.Column(db.Integer, db.ForeignKey('Court.courtID'))
    trainerID = db.Column(db.Integer, db.ForeignKey('Trainer.trainerID'))
    description = db.Column(db.Text, nullable=False)
    rating = db.Column(db.Numeric(2, 1), nullable=False)
    time = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    
    # Relationships
    user = db.relationship('User', backref='user_reviews')
    court = db.relationship('Court', backref='court_reviews')
    trainer = db.relationship('Trainer', backref='trainer_reviews')
    
    # Ensure review is for either court or trainer, not both
    __table_args__ = (
        db.CheckConstraint(
            '(courtID IS NOT NULL AND trainerID IS NULL) OR (courtID IS NULL AND trainerID IS NOT NULL)',
            name='check_review_target'
        ),
        db.CheckConstraint('rating >= 0.0 AND rating <= 5.0', name='check_rating_range')
    )
    
    def __repr__(self):
        target = f'Court {self.courtID}' if self.courtID else f'Trainer {self.trainerID}'
        return f'<Review {self.rating}/5 for {target} by User {self.userID}>'

class Notification(db.Model):
    __tablename__ = 'Notification'
    
    notificationID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    userID = db.Column(db.Integer, db.ForeignKey('User.userID'))
    type = db.Column(db.Enum('friend request', 'game invite', 'other', name='notification_type'))
    content = db.Column(db.Text)
    sent = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    isRead = db.Column(db.Boolean, default=False)
    
    def __repr__(self):
        return f'<Notification {self.type} for User {self.userID}>'

class Message(db.Model):
    __tablename__ = 'Message'
    
    messageID = db.Column(db.Integer, primary_key=True, autoincrement=True)
    senderID = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    receiverID = db.Column(db.Integer, db.ForeignKey('User.userID'), nullable=False)
    content = db.Column(db.Text, nullable=False)
    sent = db.Column(db.TIMESTAMP, default=datetime.utcnow)
    isRead = db.Column(db.Boolean, default=False)
    
    # Relationships
    sender = db.relationship('User', foreign_keys=[senderID], backref='sent_messages')
    receiver = db.relationship('User', foreign_keys=[receiverID], backref='received_messages')
    
    def __repr__(self):
        return f'<Message from User {self.senderID} to User {self.receiverID}>'
