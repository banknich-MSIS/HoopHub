from flask import Blueprint, render_template, request, jsonify, redirect, url_for, flash
from flask_login import current_user, login_required
from app.services.event_service import EventService
from app.utils.decorators import json_response

bp = Blueprint('event', __name__)

@bp.route('/')
def index():
    """Events page"""
    # Get events for calendar
    if current_user.is_authenticated:
        calendar_events = EventService.get_events_for_calendar(current_user.userID)
        upcoming_events = EventService.get_upcoming_events(current_user.userID)
    else:
        calendar_events = EventService.get_public_events()
        upcoming_events = []

    return render_template('events/index.html',
                         calendar_events=calendar_events,
                         upcoming_events=upcoming_events)

@bp.route('/api/calendar')
@json_response
def api_calendar_events():
    """Get events for calendar (AJAX endpoint)"""
    if current_user.is_authenticated:
        events = EventService.get_events_for_calendar(current_user.userID)
    else:
        events = EventService.get_public_events()

    # Convert to calendar format
    calendar_data = []
    for event in events:
        calendar_data.append({
            'id': event.eventID,
            'title': event.eventName,
            'start': f"{event.eventDate}T{event.eventTime}",
            'location': event.fullAddress,
            'type': event.eventType.lower(),
            'public': event.isPublic
        })

    return {'events': calendar_data}

@bp.route('/api/upcoming')
@json_response
def api_upcoming_events():
    """Get upcoming events"""
    if current_user.is_authenticated:
        events = EventService.get_upcoming_events(current_user.userID)
    else:
        events = []

    return {'events': [
        {
            'eventID': event.eventID,
            'eventName': event.eventName,
            'eventDate': event.eventDate.isoformat(),
            'eventTime': event.eventTime.isoformat() if event.eventTime else None,
            'fullAddress': event.fullAddress,
            'courtName': event.courtName,
            'eventType': event.eventType,
            'registeredCount': event.registeredCount,
            'maxParticipants': event.maxParticipants,
            'isFull': event.registeredCount >= event.maxParticipants if event.maxParticipants else False
        }
        for event in events
    ]}

@bp.route('/<int:event_id>')
def details(event_id):
    """Event details page"""
    event_data = EventService.get_event_details(event_id)

    if not event_data['event']:
        from flask import abort
        abort(404)

    return render_template('events/details.html', **event_data)

@bp.route('/create', methods=['GET', 'POST'])
@login_required
def create():
    """Create new event"""
    if request.method == 'POST':
        name = request.form.get('name', '').strip()
        event_date = request.form.get('date')
        event_time = request.form.get('time')
        court_id = request.form.get('court_id', type=int)
        event_type = request.form.get('event_type')
        description = request.form.get('description', '').strip()
        is_public = request.form.get('is_public') == 'on'
        max_participants = request.form.get('max_participants', type=int)

        event, message = EventService.create_event(
            name=name,
            event_date=event_date,
            event_time=event_time,
            court_id=court_id,
            event_type=event_type,
            description=description,
            created_by_user_id=current_user.userID,
            is_public=is_public,
            max_participants=max_participants
        )

        if event:
            flash('Event created successfully!', 'success')
            return redirect(url_for('event.details', event_id=event.eventID))
        else:
            flash(message, 'error')

    # GET request - show form
    return render_template('events/create.html')

@bp.route('/<int:event_id>/register', methods=['POST'])
@login_required
@json_response
def register(event_id):
    """Register for an event"""
    success, message = EventService.register_for_event(current_user.userID, event_id)
    return {'success': success, 'message': message}

@bp.route('/<int:event_id>/cancel', methods=['POST'])
@login_required
@json_response
def cancel_registration(event_id):
    """Cancel event registration"""
    success, message = EventService.cancel_registration(current_user.userID, event_id)
    return {'success': success, 'message': message}

@bp.route('/api/check-registration/<int:event_id>')
@login_required
@json_response
def check_registration(event_id):
    """Check if user is registered for an event"""
    is_registered = EventService.check_registration(current_user.userID, event_id)
    return {'registered': is_registered}

@bp.route('/<int:event_id>/delete', methods=['POST'])
@login_required
@json_response
def delete_event(event_id):
    """Delete an event"""
    success, message = EventService.delete_event(event_id, current_user.userID)
    return {'success': success, 'message': message}
