from flask import Blueprint, render_template
from app.models.court import Court, CourtOfTheWeek, Address
from app.models.social import Review
from datetime import date

bp = Blueprint('static_pages', __name__)

@bp.route('/')
def home():
    # Get Court of the Week logic from home.php
    today = date.today()
    
    # Find current court of the week
    court_of_the_week = CourtOfTheWeek.query.filter(
        CourtOfTheWeek.startDate <= today,
        CourtOfTheWeek.endDate >= today
    ).first()
    
    if court_of_the_week:
        court = court_of_the_week.court
        
        # Get average rating and review count
        reviews = court.reviews.all()
        avg_rating = sum(review.rating for review in reviews) / len(reviews) if reviews else 0
        review_count = len(reviews)
        
        # Format average rating
        avg_rating_display = f"{avg_rating:.1f}" if reviews else "No reviews"
        
        # Build court details
        details = []
        details.append('Indoors' if court.courtType == 'indoor' else 'Outdoors')
        
        # Handle court size
        if court.courtSize == 'full':
            court_size_display = 'Full Court'
        elif court.courtSize == 'half':
            court_size_display = 'Half Court'
        else:
            court_size_display = court.courtSize
        
        # Handle surface type
        if court.surfaceType == 'wooden':
            surface_display = 'Wood Floors'
        elif court.surfaceType == 'blacktop':
            surface_display = 'Blacktop'
        else:
            surface_display = court.surfaceType
        
        details.append(f"{court_size_display} - {surface_display}")
        
        if court.courtType == 'outdoor' and court.lightingAvailable and court.lightingAvailable != 'none':
            details.append('Lighting Available')
        
        court_details = ', '.join(details)
        
        return render_template('static_pages/home.html',
                             court_of_the_week=court,
                             court_details=court_details,
                             avg_rating=avg_rating_display,
                             review_count=review_count)
    else:
        # No court of the week found
        return render_template('static_pages/home.html',
                             court_of_the_week=None,
                             court_details='',
                             avg_rating='No reviews',
                             review_count=0)

@bp.route('/about')
def about():
    return render_template('static_pages/about.html')

@bp.route('/careers')
def careers():
    return render_template('static_pages/careers.html')

@bp.route('/partnerships')
def partnerships():
    return render_template('static_pages/partnerships.html')

@bp.route('/blog')
def blog():
    return render_template('static_pages/blog.html')

@bp.route('/faq')
def faq():
    return render_template('static_pages/faq.html')

@bp.route('/support')
def support():
    return render_template('static_pages/support.html')

@bp.route('/terms')
def terms():
    return render_template('static_pages/terms.html')

@bp.route('/privacy')
def privacy():
    return render_template('static_pages/privacy.html')

@bp.route('/community')
def community():
    return render_template('static_pages/community.html')
