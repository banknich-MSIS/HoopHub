from app.models.event import Event, EventRegistration
from app.models.court import Court, Address
from app.models.user import User
from app import db
from sqlalchemy import or_, and_, func
from datetime import datetime, date, time

class EventService:
    @staticmethod
    def get_events_for_calendar(user_id=None, public_only=False):
        """Get events for calendar display"""
        query = db.session.query(
            Event.eventID,
            Event.eventName,
            Event.eventDate,
            Event.eventTime,
            Court.name.label('courtName'),
            func.concat(Address.street, ', ', Address.city, ', ', Address.state, ' ', Address.zip).label('fullAddress'),
            Court.latitude,
            Court.longitude,
            Event.eventType,
            Event.isPublic
        ).join(Court, Event.courtID == Court.courtID)\
         .join(Address, Court.addressID == Address.addressID)

        if user_id:
            # For logged-in users: show events they're registered for
            if not public_only:
                query = query.join(EventRegistration, Event.eventID == EventRegistration.eventID)\
                           .filter(EventRegistration.userID == user_id)
        else:
            # For non-logged-in users: show only public events
            query = query.filter(Event.isPublic == True)

        query = query.filter(Event.status == 'Upcoming')\
                    .order_by(Event.eventDate.asc())

        return query.all()

    @staticmethod
    def get_upcoming_events(user_id=None, limit=10):
        """Get upcoming events for a user"""
        query = db.session.query(
            Event.eventID,
            Event.eventName,
            Event.eventDate,
            Event.eventTime,
            func.concat(Address.street, ', ', Address.city, ', ', Address.state, ' ', Address.zip).label('fullAddress'),
            Event.createdByUserID,
            Event.eventType,
            Event.isPublic,
            Court.name.label('courtName'),
            func.count(EventRegistration.registrationID).label('registeredCount'),
            Event.maxParticipants,
            Event.eventDescription,
            Event.status
        ).join(Court, Event.courtID == Court.courtID)\
         .join(Address, Court.addressID == Address.addressID)\
         .outerjoin(EventRegistration, Event.eventID == EventRegistration.eventID)

        if user_id:
            # For logged-in users: show events they're registered for
            query = query.join(EventRegistration, Event.eventID == EventRegistration.eventID)\
                       .filter(EventRegistration.userID == user_id)

        query = query.filter(
            Event.eventDate >= date.today(),
            Event.status == 'Upcoming'
        ).group_by(Event.eventID)\
         .order_by(Event.eventDate.asc(), Event.eventTime.asc())\
         .limit(limit)

        return query.all()

    @staticmethod
    def get_public_events(limit=10):
        """Get public events for non-logged-in users"""
        return EventService.get_events_for_calendar(public_only=True)

    @staticmethod
    def get_event_details(event_id):
        """Get detailed event information"""
        event = Event.query.get_or_404(event_id)

        # Get registered users count
        registered_count = EventRegistration.query.filter_by(eventID=event_id).count()

        # Check if event is full
        is_full = event.maxParticipants and registered_count >= event.maxParticipants

        # Get creator info
        creator = User.query.get(event.createdByUserID)

        # Get registered users
        registrations = EventRegistration.query.filter_by(eventID=event_id).all()
        registered_users = []
        for reg in registrations:
            user = User.query.get(reg.userID)
            registered_users.append({
                'userID': user.userID,
                'firstName': user.firstName,
                'lastName': user.lastName,
                'userName': user.userName
            })

        return {
            'event': event,
            'court': event.court,
            'address': event.court.address,
            'creator': creator,
            'registered_count': registered_count,
            'is_full': is_full,
            'registered_users': registered_users
        }

    @staticmethod
    def create_event(name, event_date, event_time, court_id, event_type, description,
                    created_by_user_id, is_public=True, max_participants=None):
        """Create a new event"""
        # Validate inputs
        if not all([name, event_date, event_time, court_id, event_type, created_by_user_id]):
            return None, "All required fields must be provided"

        # Check if court exists
        court = Court.query.get(court_id)
        if not court:
            return None, "Court not found"

        # Create event
        event = Event(
            eventName=name,
            eventDate=event_date,
            eventTime=event_time,
            courtID=court_id,
            eventType=event_type,
            eventDescription=description,
            createdByUserID=created_by_user_id,
            isPublic=is_public,
            maxParticipants=max_participants,
            status='Upcoming'
        )

        db.session.add(event)
        db.session.commit()

        return event, "Event created successfully"

    @staticmethod
    def register_for_event(user_id, event_id):
        """Register a user for an event"""
        # Check if event exists and is not full
        event = Event.query.get(event_id)
        if not event:
            return False, "Event not found"

        if event.status != 'Upcoming':
            return False, "Event is not available for registration"

        if event.maxParticipants:
            registered_count = EventRegistration.query.filter_by(eventID=event_id).count()
            if registered_count >= event.maxParticipants:
                return False, "Event is full"

        # Check if user is already registered
        existing_registration = EventRegistration.query.filter_by(
            userID=user_id,
            eventID=event_id
        ).first()

        if existing_registration:
            return False, "You are already registered for this event"

        # Create registration
        registration = EventRegistration(userID=user_id, eventID=event_id)
        db.session.add(registration)
        db.session.commit()

        return True, "Successfully registered for event"

    @staticmethod
    def cancel_registration(user_id, event_id):
        """Cancel event registration"""
        registration = EventRegistration.query.filter_by(
            userID=user_id,
            eventID=event_id
        ).first()

        if not registration:
            return False, "Registration not found"

        db.session.delete(registration)
        db.session.commit()

        return True, "Registration cancelled successfully"

    @staticmethod
    def check_registration(user_id, event_id):
        """Check if user is registered for an event"""
        return EventRegistration.query.filter_by(
            userID=user_id,
            eventID=event_id
        ).first() is not None

    @staticmethod
    def delete_event(event_id, user_id):
        """Delete an event (only by creator or admin)"""
        event = Event.query.get(event_id)

        if not event:
            return False, "Event not found"

        # Check if user is the creator or admin
        if event.createdByUserID != user_id:
            # Check if user is admin (userTypeID == 3)
            user = User.query.get(user_id)
            if not user or user.userTypeID != 3:
                return False, "Unauthorized to delete this event"

        # Delete all registrations first
        EventRegistration.query.filter_by(eventID=event_id).delete()

        # Delete the event
        db.session.delete(event)
        db.session.commit()

        return True, "Event deleted successfully"
