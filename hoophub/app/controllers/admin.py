from flask import Blueprint, render_template, request, redirect, url_for, flash
from flask_login import current_user, login_required
from app.services.admin_service import AdminService
from app.utils.decorators import admin_required

bp = Blueprint('admin', __name__)

@bp.route('/dashboard')
@login_required
@admin_required
def dashboard():
    """Admin dashboard"""
    stats = AdminService.get_admin_stats()
    recent_activity = AdminService.get_recent_activity()

    return render_template('admin/dashboard.html',
                         stats=stats,
                         recent_activity=recent_activity)

@bp.route('/courts/add', methods=['GET', 'POST'])
@login_required
@admin_required
def add_court():
    """Add new court (admin only)"""
    if request.method == 'POST':
        # Get form data
        street = request.form.get('street', '').strip()
        city = request.form.get('city', '').strip()
        state = request.form.get('state', '').strip()
        zip_code = request.form.get('zip', '').strip()
        court_name = request.form.get('courtName', '').strip()
        surface_type = request.form.get('surfaceType')
        court_type = request.form.get('courtType')
        court_size = request.form.get('courtSize')
        lighting_available = request.form.get('lightingAvailable')
        court_condition = request.form.get('courtCondition', '').strip()
        court_count = request.form.get('court-count', '1')

        # Handle photo upload if provided
        photo_file = request.files.get('courtPhoto')
        profile_picture = None

        if photo_file and photo_file.filename:
            success, message = AdminService.update_court_photo('temp', photo_file)  # We'll update the real court after creation
            if success:
                profile_picture = f'images/courts/temp_{photo_file.filename}'

        # Create court
        court, message = AdminService.create_court(
            street=street,
            city=city,
            state=state,
            zip_code=zip_code,
            court_name=court_name,
            surface_type=surface_type,
            court_type=court_type,
            court_size=court_size,
            lighting_available=lighting_available,
            court_condition=court_condition,
            court_count=court_count,
            profile_picture=profile_picture
        )

        if court:
            flash('Court added successfully!', 'success')
            return redirect(url_for('court.details', court_id=court.courtID))
        else:
            flash(message, 'error')

    return render_template('admin/add_court.html')

@bp.route('/courts/<int:court_id>/photo', methods=['POST'])
@login_required
@admin_required
def update_court_photo(court_id):
    """Update court photo (admin only)"""
    if 'courtPhoto' not in request.files:
        flash('No file provided', 'error')
        return redirect(request.referrer or url_for('court.details', court_id=court_id))

    photo_file = request.files['courtPhoto']

    if photo_file.filename == '':
        flash('No file selected', 'error')
        return redirect(request.referrer or url_for('court.details', court_id=court_id))

    success, message = AdminService.update_court_photo(court_id, photo_file)

    if success:
        flash('Court photo updated successfully!', 'success')
    else:
        flash(message, 'error')

    return redirect(request.referrer or url_for('court.details', court_id=court_id))

@bp.route('/courts/set-week', methods=['GET', 'POST'])
@login_required
@admin_required
def set_court_of_week():
    """Set court of the week (admin only)"""
    if request.method == 'POST':
        court_id = request.form.get('court_id', type=int)
        start_date = request.form.get('start_date')
        end_date = request.form.get('end_date')

        if not all([court_id, start_date, end_date]):
            flash('All fields are required', 'error')
            return redirect(url_for('admin.set_court_of_week'))

        success, message = AdminService.set_court_of_the_week(court_id, start_date, end_date)

        if success:
            flash('Court of the week updated successfully!', 'success')
        else:
            flash(message, 'error')

        return redirect(url_for('admin.dashboard'))

    # GET request - show form with court options
    from app.models.court import Court
    courts = Court.query.all()
    return render_template('admin/set_court_of_week.html', courts=courts)
