from app.models.user import User, UserType, Trainer
from app.models.social import Friendship, Review, Message
from app.models.game import GameStat, PlayerStat
from app.models.court import FavoriteCourt, ActivePlayers
from app.models.event import EventRegistration
from app import db
from werkzeug.utils import secure_filename
import os
from datetime import datetime

class UserService:
    @staticmethod
    def get_user_profile(user_id):
        """Get comprehensive user profile information"""
        user = User.query.get_or_404(user_id)

        # Get user statistics
        stats = {
            'total_games': GameStat.query.filter_by(createdByUserID=user_id).count(),
            'total_reviews': Review.query.filter_by(userID=user_id).count(),
            'favorite_courts': FavoriteCourt.query.filter_by(userID=user_id).count(),
            'events_attended': EventRegistration.query.filter_by(userID=user_id).count(),
            'friends_count': Friendship.query.filter(
                ((Friendship.userID1 == user_id) | (Friendship.userID2 == user_id)) &
                (Friendship.status == 'accepted')
            ).count(),
            'messages_sent': Message.query.filter_by(senderID=user_id).count(),
            'messages_received': Message.query.filter_by(receiverID=user_id).count()
        }

        # Get recent activity
        recent_games = GameStat.query.filter_by(createdByUserID=user_id)\
                                   .order_by(GameStat.createdAt.desc())\
                                   .limit(5).all()

        recent_reviews = Review.query.filter_by(userID=user_id)\
                                   .order_by(Review.time.desc())\
                                   .limit(5).all()

        return {
            'user': user,
            'stats': stats,
            'recent_games': recent_games,
            'recent_reviews': recent_reviews
        }

    @staticmethod
    def search_users(query=None, limit=20):
        """Search users by name or username"""
        search_filter = f"%{query}%" if query else "%"

        users = db.session.query(
            User.userID,
            User.firstName,
            User.lastName,
            User.userName,
            User.userTypeID,
            User.profilePicture,
            User.accountCreatedDate
        ).filter(
            db.or_(
                User.firstName.ilike(search_filter),
                User.lastName.ilike(search_filter),
                User.userName.ilike(search_filter)
            )
        ).limit(limit).all()

        return [
            {
                'userID': user.userID,
                'firstName': user.firstName,
                'lastName': user.lastName,
                'userName': user.userName,
                'userTypeID': user.userTypeID,
                'profilePicture': user.profilePicture,
                'accountCreatedDate': user.accountCreatedDate
            }
            for user in users
        ]

    @staticmethod
    def get_user_friends(user_id):
        """Get user's friends list"""
        friends = db.session.query(
            User.userID,
            User.firstName,
            User.lastName,
            User.userName,
            User.profilePicture,
            User.userTypeID
        ).join(Friendship, db.or_(
            db.and_(Friendship.userID1 == user_id, Friendship.userID2 == User.userID),
            db.and_(Friendship.userID1 == User.userID, Friendship.userID2 == user_id)
        )).filter(Friendship.status == 'accepted').all()

        return [
            {
                'userID': friend.userID,
                'firstName': friend.firstName,
                'lastName': friend.lastName,
                'userName': friend.userName,
                'profilePicture': friend.profilePicture,
                'userTypeID': friend.userTypeID
            }
            for friend in friends
        ]

    @staticmethod
    def send_friend_request(sender_id, receiver_id):
        """Send a friend request"""
        # Check if friendship already exists
        existing = Friendship.query.filter(
            db.or_(
                db.and_(Friendship.userID1 == sender_id, Friendship.userID2 == receiver_id),
                db.and_(Friendship.userID1 == receiver_id, Friendship.userID2 == sender_id)
            )
        ).first()

        if existing:
            if existing.status == 'pending':
                return False, "Friend request already sent"
            elif existing.status == 'accepted':
                return False, "Users are already friends"
            else:
                return False, "Friend request was declined"

        # Check if trying to friend yourself
        if sender_id == receiver_id:
            return False, "Cannot send friend request to yourself"

        # Create new friendship request
        friendship = Friendship(
            userID1=sender_id,
            userID2=receiver_id,
            status='pending'
        )

        db.session.add(friendship)
        db.session.commit()

        return True, "Friend request sent"

    @staticmethod
    def respond_to_friend_request(user_id, friend_id, action):
        """Accept or decline a friend request"""
        if action not in ['accept', 'decline']:
            return False, "Invalid action"

        # Find the friendship where user_id is the receiver
        friendship = Friendship.query.filter_by(
            userID1=friend_id,
            userID2=user_id,
            status='pending'
        ).first()

        if not friendship:
            return False, "Friend request not found"

        if action == 'accept':
            friendship.status = 'accepted'
            db.session.commit()
            return True, "Friend request accepted"
        else:  # decline
            db.session.delete(friendship)
            db.session.commit()
            return True, "Friend request declined"

    @staticmethod
    def get_friendship_status(user_id, other_user_id):
        """Get friendship status between two users"""
        friendship = Friendship.query.filter(
            db.or_(
                db.and_(Friendship.userID1 == user_id, Friendship.userID2 == other_user_id),
                db.and_(Friendship.userID1 == other_user_id, Friendship.userID2 == user_id)
            )
        ).first()

        if friendship:
            return {
                'status': friendship.status,
                'requestSender': friendship.userID1 if friendship.userID1 != user_id else None
            }

        return {'status': 'none', 'requestSender': None}

    @staticmethod
    def update_profile(user_id, **kwargs):
        """Update user profile information"""
        user = User.query.get(user_id)
        if not user:
            return False, "User not found"

        # Update allowed fields
        allowed_fields = ['firstName', 'lastName', 'userName', 'phoneNumber', 'userBio', 'dateOfBirth']
        for field in allowed_fields:
            if field in kwargs:
                setattr(user, field, kwargs[field])

        db.session.commit()
        return True, "Profile updated successfully"

    @staticmethod
    def update_profile_picture(user_id, file):
        """Update user profile picture"""
        if not file:
            return False, "No file provided"

        # Validate file type
        allowed_extensions = {'png', 'jpg', 'jpeg', 'gif'}
        if not '.' in file.filename or file.filename.rsplit('.', 1)[1].lower() not in allowed_extensions:
            return False, "Invalid file type"

        # Secure filename
        filename = secure_filename(file.filename)
        user = User.query.get(user_id)

        if not user:
            return False, "User not found"

        # Save file (in production, use cloud storage)
        upload_folder = 'app/static/images/users'
        os.makedirs(upload_folder, exist_ok=True)

        file_path = os.path.join(upload_folder, f"{user_id}_{filename}")
        file.save(file_path)

        # Update user profile picture path (relative to static folder)
        user.profilePicture = f'images/users/{user_id}_{filename}'
        db.session.commit()

        return True, "Profile picture updated successfully"

    @staticmethod
    def get_user_messages(user_id, limit=50):
        """Get user's recent messages"""
        messages = db.session.query(
            Message.messageID,
            Message.content,
            Message.sent,
            Message.isRead,
            User.userName.label('sender_name'),
            User.profilePicture.label('sender_picture')
        ).join(User, Message.senderID == User.userID)\
         .filter(
             db.or_(Message.senderID == user_id, Message.receiverID == user_id)
         ).order_by(Message.sent.desc())\
          .limit(limit).all()

        return [
            {
                'messageID': msg.messageID,
                'content': msg.content,
                'sent': msg.sent.isoformat(),
                'isRead': msg.isRead,
                'senderName': msg.sender_name,
                'senderPicture': msg.sender_picture,
                'isFromUser': msg.senderID == user_id
            }
            for msg in messages
        ]

    @staticmethod
    def send_message(sender_id, receiver_id, content):
        """Send a message"""
        if not content.strip():
            return False, "Message content cannot be empty"

        message = Message(
            senderID=sender_id,
            receiverID=receiver_id,
            content=content.strip()
        )

        db.session.add(message)
        db.session.commit()

        return True, "Message sent successfully"

    @staticmethod
    def mark_message_read(message_id, user_id):
        """Mark a message as read"""
        message = Message.query.filter_by(
            messageID=message_id,
            receiverID=user_id
        ).first()

        if message and not message.isRead:
            message.isRead = True
            db.session.commit()

        return message is not None

    @staticmethod
    def get_unread_message_count(user_id):
        """Get count of unread messages for user"""
        return Message.query.filter_by(
            receiverID=user_id,
            isRead=False
        ).count()
