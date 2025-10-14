from app.models.court import Court, Address, CourtOfTheWeek
from app.models.user import User
from app import db
from werkzeug.utils import secure_filename
import os
from datetime import date

class AdminService:
    @staticmethod
    def create_court(street, city, state, zip_code, court_name, surface_type,
                    court_type, court_size, lighting_available, court_condition,
                    court_count, profile_picture=None, latitude=None, longitude=None):
        """Create a new court (admin only)"""
        # Create address first
        address = Address(
            addressType='Court',
            street=street,
            city=city,
            state=state,
            zip=zip_code
        )
        db.session.add(address)
        db.session.flush()  # Get the address ID

        # Create court
        court = Court(
            name=court_name,
            addressID=address.addressID,
            surfaceType=surface_type,
            courtType=court_type,
            courtSize=court_size,
            lightingAvailable=lighting_available,
            courtCondition=court_condition,
            latitude=latitude,
            longitude=longitude,
            profilePicture=profile_picture
        )
        db.session.add(court)
        db.session.commit()

        return court, "Court created successfully"

    @staticmethod
    def update_court_photo(court_id, photo_file):
        """Update court profile picture (admin only)"""
        if not photo_file:
            return False, "No file provided"

        # Validate file type
        allowed_extensions = {'png', 'jpg', 'jpeg', 'gif'}
        if not '.' in photo_file.filename or photo_file.filename.rsplit('.', 1)[1].lower() not in allowed_extensions:
            return False, "Invalid file type"

        # Secure filename
        filename = secure_filename(photo_file.filename)
        court = Court.query.get(court_id)

        if not court:
            return False, "Court not found"

        # Save file (in production, use cloud storage)
        upload_folder = 'app/static/images/courts'
        os.makedirs(upload_folder, exist_ok=True)

        file_path = os.path.join(upload_folder, f"{court_id}_{filename}")
        photo_file.save(file_path)

        # Update court profile picture path (relative to static folder)
        court.profilePicture = f'images/courts/{court_id}_{filename}'
        db.session.commit()

        return True, "Court photo updated successfully"

    @staticmethod
    def set_court_of_the_week(court_id, start_date, end_date):
        """Set court of the week (admin only)"""
        # Remove existing court of the week for this period
        CourtOfTheWeek.query.filter(
            CourtOfTheWeek.startDate <= end_date,
            CourtOfTheWeek.endDate >= start_date
        ).delete()

        # Add new court of the week
        cotw = CourtOfTheWeek(
            courtID=court_id,
            startDate=start_date,
            endDate=end_date
        )
        db.session.add(cotw)
        db.session.commit()

        return True, "Court of the week updated successfully"

    @staticmethod
    def get_admin_stats():
        """Get statistics for admin dashboard"""
        stats = {
            'total_users': User.query.count(),
            'total_courts': Court.query.count(),
            'total_events': db.session.query(db.func.count()).select_from('Event').scalar() or 0,
            'total_reviews': db.session.query(db.func.count()).select_from('Review').scalar() or 0,
            'active_players_today': db.session.query(db.func.count()).select_from('ActivePlayers').scalar() or 0,
            'pending_friend_requests': db.session.query(db.func.count()).select_from('Friendship').filter_by(status='pending').scalar() or 0
        }

        return stats

    @staticmethod
    def get_recent_activity(limit=20):
        """Get recent system activity for admin"""
        # This would typically involve a more complex query across multiple tables
        # For now, return basic recent courts
        recent_courts = Court.query.order_by(Court.courtID.desc()).limit(limit).all()

        return [
            {
                'type': 'court_added',
                'description': f'New court added: {court.name}',
                'timestamp': court.courtID  # Using ID as timestamp for demo
            }
            for court in recent_courts
        ]
