from app.models.court import Court, Address, Location, ActivePlayers, FavoriteCourt, CourtOfTheWeek
from app.models.social import Review
from app.models.user import User
from app import db
from sqlalchemy import or_, and_, func
from datetime import date
import requests

class CourtService:
    @staticmethod
    def get_all_courts():
        """Get all courts with basic information"""
        return Court.query.join(Address).filter(Address.addressType == 'Court').all()

    @staticmethod
    def get_courts_for_map():
        """Get courts data for map display with player count"""
        courts = db.session.query(
            Court.courtID,
            Court.name,
            func.concat(Address.street, ', ', Address.city, ', ', Address.state, ' ', Address.zip).label('full_address'),
            Court.latitude,
            Court.longitude,
            Court.profilePicture,
            func.count(ActivePlayers.userID).label('playerCount')
        ).join(Address, Court.addressID == Address.addressID)\
         .outerjoin(ActivePlayers, Court.courtID == ActivePlayers.courtID)\
         .filter(Address.addressType == 'Court')\
         .group_by(Court.courtID, Court.name, Address.street, Address.city, Address.state, Address.zip, Court.latitude, Court.longitude, Court.profilePicture)\
         .order_by(func.count(ActivePlayers.userID).desc())\
         .all()

        result = []
        for court in courts:
            court_dict = {
                'courtID': court.courtID,
                'name': court.name,
                'full_address': court.full_address,
                'latitude': court.latitude,
                'longitude': court.longitude,
                'profilePicture': court.profilePicture,
                'playerCount': court.playerCount,
                'needs_geocoding': court.latitude is None or court.longitude is None
            }
            result.append(court_dict)

        return result

    @staticmethod
    def search_courts(search_term=None, court_type=None, location_zip=None, radius=None, page=1, per_page=10):
        """Search courts with filters and pagination"""
        query = db.session.query(
            Court.courtID,
            Court.name,
            func.concat(Address.street, ', ', Address.city, ', ', Address.state, ' ', Address.zip).label('full_address'),
            Court.latitude,
            Court.longitude,
            Court.profilePicture,
            func.count(ActivePlayers.userID).label('playerCount')
        ).join(Address, Court.addressID == Address.addressID)\
         .outerjoin(ActivePlayers, Court.courtID == ActivePlayers.courtID)\
         .filter(Address.addressType == 'Court')

        # Apply filters
        if search_term:
            search_filter = f"%{search_term}%"
            query = query.filter(
                or_(Court.name.ilike(search_filter),
                    Address.city.ilike(search_filter),
                    Address.state.ilike(search_filter))
            )

        if court_type:
            query = query.filter(Court.courtType == court_type)

        if location_zip:
            query = query.filter(Address.zip == location_zip)

        # Group and order
        query = query.group_by(Court.courtID, Court.name, Address.street, Address.city, Address.state, Address.zip, Court.latitude, Court.longitude, Court.profilePicture)\
                     .order_by(func.count(ActivePlayers.userID).desc())

        # Pagination
        offset = (page - 1) * per_page
        courts = query.offset(offset).limit(per_page).all()

        result = []
        for court in courts:
            court_dict = {
                'courtID': court.courtID,
                'name': court.name,
                'full_address': court.full_address,
                'latitude': court.latitude,
                'longitude': court.longitude,
                'profilePicture': court.profilePicture,
                'playerCount': court.playerCount,
                'needs_geocoding': court.latitude is None or court.longitude is None
            }
            result.append(court_dict)

        # Get total count for pagination
        total_count = query.count()

        return result, total_count

    @staticmethod
    def get_court_details(court_id, current_user=None):
        """Get detailed court information"""
        court = Court.query.get_or_404(court_id)

        # Get average rating and review count
        reviews = Review.query.filter_by(courtID=court_id).all()
        avg_rating = sum(review.rating for review in reviews) / len(reviews) if reviews else 0
        review_count = len(reviews)

        # Get active players count
        active_count = ActivePlayers.query.filter_by(courtID=court_id).count()

        # Check if current user is checked in
        is_checked_in = False
        if current_user and current_user.is_authenticated:
            existing_checkin = ActivePlayers.query.filter_by(
                userID=current_user.userID,
                courtID=court_id
            ).first()
            is_checked_in = existing_checkin is not None

        return {
            'court': court,
            'address': court.address,
            'reviews': reviews,
            'avg_rating': round(avg_rating, 1) if reviews else "No reviews",
            'review_count': review_count,
            'active_count': active_count,
            'is_checked_in': is_checked_in
        }

    @staticmethod
    def get_court_reviews(court_id):
        """Get reviews for a specific court"""
        reviews = db.session.query(
            User.firstName,
            User.lastName,
            Review.rating,
            Review.description
        ).join(User, Review.userID == User.userID)\
         .filter(Review.courtID == court_id)\
         .order_by(Review.rating.desc())\
         .all()

        return [
            {
                'firstName': review.firstName,
                'lastName': review.lastName,
                'rating': review.rating,
                'description': review.description
            }
            for review in reviews
        ]

    @staticmethod
    def get_court_of_the_week():
        """Get current court of the week"""
        today = date.today()
        cotw = CourtOfTheWeek.query.filter(
            CourtOfTheWeek.startDate <= today,
            CourtOfTheWeek.endDate >= today
        ).first()

        if cotw:
            return cotw.court
        return None

    @staticmethod
    def check_user_reviewed_court(user_id, court_id):
        """Check if user has already reviewed a court"""
        return Review.query.filter_by(userID=user_id, courtID=court_id).first() is not None

    @staticmethod
    def add_review(user_id, court_id, rating, description):
        """Add a review for a court"""
        if CourtService.check_user_reviewed_court(user_id, court_id):
            return False, "You have already reviewed this court"

        review = Review(
            userID=user_id,
            courtID=court_id,
            rating=rating,
            description=description
        )

        db.session.add(review)
        db.session.commit()

        return True, "Review added successfully"

    @staticmethod
    def delete_review(review_id, user_id):
        """Delete a review"""
        review = Review.query.filter_by(reviewID=review_id, userID=user_id).first()

        if not review:
            return False, "Review not found"

        db.session.delete(review)
        db.session.commit()

        return True, "Review deleted successfully"

    @staticmethod
    def save_coordinates(court_id, latitude, longitude):
        """Save geocoded coordinates for a court"""
        court = Court.query.get(court_id)
        if court:
            court.latitude = latitude
            court.longitude = longitude
            db.session.commit()
            return True
        return False

    @staticmethod
    def geocode_address(address):
        """Geocode an address using a geocoding service (placeholder)"""
        # This would integrate with a real geocoding service
        # For now, return None to indicate coordinates need to be set manually
        return None, None

    @staticmethod
    def get_coordinates_from_zip(zip_code):
        """Get coordinates from ZIP code (placeholder)"""
        # This would integrate with a geocoding service
        return None, None
