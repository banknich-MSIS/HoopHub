from functools import wraps
from flask import flash, redirect, url_for, request
from flask_login import current_user

def login_required(f):
    """Decorator to require user login for routes"""
    @wraps(f)
    def decorated_function(*args, **kwargs):
        if not current_user.is_authenticated:
            flash('Please log in to access this page.', 'info')
            return redirect(url_for('auth.login', next=request.url))
        return f(*args, **kwargs)
    return decorated_function

def admin_required(f):
    """Decorator to require admin privileges for routes"""
    @wraps(f)
    def decorated_function(*args, **kwargs):
        if not current_user.is_authenticated:
            flash('Please log in to access this page.', 'info')
            return redirect(url_for('auth.login', next=request.url))
        
        # Check if user is admin (assuming userTypeID 3 is admin based on login.php)
        if current_user.userTypeID != 3:
            flash('Admin privileges required.', 'error')
            return redirect(url_for('static_pages.home'))
        
        return f(*args, **kwargs)
    return decorated_function

def json_response(f):
    """Decorator to ensure JSON responses"""
    @wraps(f)
    def decorated_function(*args, **kwargs):
        from flask import jsonify
        try:
            result = f(*args, **kwargs)
            if isinstance(result, dict):
                return jsonify(result)
            return result
        except Exception as e:
            return jsonify({'success': False, 'message': str(e)})
    return decorated_function
