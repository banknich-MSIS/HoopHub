from flask import Blueprint, render_template, request, jsonify
from flask_login import current_user, login_required
from app.services.court_service import CourtService
from app.utils.decorators import json_response

bp = Blueprint('court', __name__)

@bp.route('/search')
def search():
    """Court search page"""
    # Get initial courts for map
    map_courts = CourtService.get_courts_for_map()

    # Get initial paginated courts for scroll wheel
    courts, total_count = CourtService.search_courts(page=1, per_page=10)

    return render_template('courts/search.html',
                         map_courts=map_courts,
                         courts=courts,
                         current_page=1,
                         total_pages=(total_count + 9) // 10)

@bp.route('/api/search')
@json_response
def api_search():
    """AJAX endpoint for court search and filtering"""
    search_term = request.args.get('searchInput', '').strip()
    court_type = request.args.get('court-type', '').strip()
    location_zip = request.args.get('location-search', '').strip()
    radius = request.args.get('radius', '').strip()
    page = int(request.args.get('page', 1))

    courts, total_count = CourtService.search_courts(
        search_term=search_term if search_term else None,
        court_type=court_type if court_type else None,
        location_zip=location_zip if location_zip else None,
        radius=int(radius) if radius.isdigit() else None,
        page=page
    )

    return {
        'courts': courts,
        'total_count': total_count,
        'current_page': page,
        'total_pages': (total_count + 9) // 10
    }

@bp.route('/<int:court_id>')
def details(court_id):
    """Court details page"""
    court_data = CourtService.get_court_details(court_id, current_user)

    if not court_data['court']:
        from flask import abort
        abort(404)

    return render_template('courts/details.html', **court_data)

@bp.route('/api/<int:court_id>/reviews')
@json_response
def api_get_reviews(court_id):
    """Get reviews for a court"""
    reviews = CourtService.get_court_reviews(court_id)
    return {'reviews': reviews}

@bp.route('/api/<int:court_id>/reviews', methods=['POST'])
@login_required
@json_response
def api_add_review(court_id):
    """Add a review for a court"""
    data = request.get_json()
    rating = data.get('rating')
    description = data.get('description', '').strip()

    if not rating or not description:
        return {'success': False, 'message': 'Rating and description are required'}

    if not (1 <= float(rating) <= 5):
        return {'success': False, 'message': 'Rating must be between 1 and 5'}

    success, message = CourtService.add_review(
        current_user.userID, court_id, rating, description
    )

    return {'success': success, 'message': message}

@bp.route('/api/reviews/<int:review_id>', methods=['DELETE'])
@login_required
@json_response
def api_delete_review(review_id):
    """Delete a review"""
    success, message = CourtService.delete_review(review_id, current_user.userID)
    return {'success': success, 'message': message}

@bp.route('/api/check-review/<int:court_id>')
@login_required
@json_response
def api_check_review_exists(court_id):
    """Check if user has already reviewed a court"""
    exists = CourtService.check_user_reviewed_court(current_user.userID, court_id)
    return {'exists': exists}

@bp.route('/api/coordinates/<int:court_id>', methods=['POST'])
@json_response
def api_save_coordinates(court_id):
    """Save geocoded coordinates for a court"""
    data = request.get_json()
    latitude = data.get('latitude')
    longitude = data.get('longitude')

    if latitude is None or longitude is None:
        return {'success': False, 'message': 'Latitude and longitude are required'}

    success = CourtService.save_coordinates(court_id, latitude, longitude)
    return {'success': success, 'message': 'Coordinates saved successfully' if success else 'Failed to save coordinates'}

@bp.route('/api/geocode/<path:address>')
@json_response
def api_geocode_address(address):
    """Geocode an address"""
    latitude, longitude = CourtService.geocode_address(address)
    return {
        'latitude': latitude,
        'longitude': longitude
    }

@bp.route('/api/<int:court_id>/checkin', methods=['POST'])
@login_required
@json_response
def api_checkin(court_id):
    """Handle check-in/check-out at a court"""
    data = request.get_json()
    action = data.get('action')

    if action not in ['checkin', 'checkout']:
        return {'success': False, 'message': 'Invalid action'}

    # Check if court exists
    court = Court.query.get(court_id)
    if not court:
        return {'success': False, 'message': 'Court not found'}

    # Check if user is already checked in/out as requested
    existing_checkin = ActivePlayers.query.filter_by(
        userID=current_user.userID,
        courtID=court_id
    ).first()

    if action == 'checkin':
        if existing_checkin:
            return {'success': False, 'message': 'You are already checked in at this court'}
        # Create new check-in
        new_checkin = ActivePlayers(userID=current_user.userID, courtID=court_id)
        db.session.add(new_checkin)
        db.session.commit()
        return {'success': True, 'message': 'Checked in successfully'}

    elif action == 'checkout':
        if not existing_checkin:
            return {'success': False, 'message': 'You are not checked in at this court'}
        # Remove check-in
        db.session.delete(existing_checkin)
        db.session.commit()
        return {'success': True, 'message': 'Checked out successfully'}
