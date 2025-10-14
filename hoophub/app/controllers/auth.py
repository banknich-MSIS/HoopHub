from flask import Blueprint, render_template, request, redirect, url_for, flash, jsonify
from flask_login import login_required, current_user
from app.services.auth_service import AuthService
from app.utils.decorators import json_response

bp = Blueprint('auth', __name__)

@bp.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        if request.is_json:
            # AJAX login (for popup forms)
            data = request.get_json()
            email = data.get('email', '').strip()
            password = data.get('password', '').strip()
            
            if not email or not password:
                return jsonify({'success': False, 'message': 'Email and password are required.'})
            
            user, message = AuthService.authenticate_user(email, password)
            
            if user:
                return jsonify({
                    'success': True,
                    'message': 'Login successful!',
                    'user': {
                        'userID': user.userID,
                        'firstName': user.firstName,
                        'lastName': user.lastName
                    }
                })
            else:
                return jsonify({'success': False, 'message': message})
        else:
            # Regular form login
            email = request.form.get('email', '').strip()
            password = request.form.get('password', '').strip()
            
            user, message = AuthService.authenticate_user(email, password)
            
            if user:
                flash('Login successful!', 'success')
                next_page = request.args.get('next')
                return redirect(next_page) if next_page else redirect(url_for('static_pages.home'))
            else:
                flash(message, 'error')
    
    return render_template('auth/login.html')

@bp.route('/signup', methods=['GET', 'POST'])
def signup():
    if request.method == 'POST':
        if request.is_json:
            # AJAX signup (for popup forms)
            data = request.get_json()
            email = data.get('email', '').strip()
            password = data.get('password', '').strip()
            first_name = data.get('firstName', '').strip()
            last_name = data.get('lastName', '').strip()
            confirm_password = data.get('confirmPassword', '').strip()
            
            # Validation
            if not all([email, password, first_name, last_name]):
                return jsonify({'success': False, 'message': 'All fields are required.'})
            
            if password != confirm_password:
                return jsonify({'success': False, 'message': 'Passwords do not match.'})
            
            if len(password) < 6:
                return jsonify({'success': False, 'message': 'Password must be at least 6 characters long.'})
            
            user, message = AuthService.create_user(email, password, first_name, last_name)
            
            if user:
                return jsonify({'success': True, 'message': 'Account created successfully!'})
            else:
                return jsonify({'success': False, 'message': message})
        else:
            # Regular form signup
            email = request.form.get('email', '').strip()
            password = request.form.get('password', '').strip()
            first_name = request.form.get('firstName', '').strip()
            last_name = request.form.get('lastName', '').strip()
            
            user, message = AuthService.create_user(email, password, first_name, last_name)
            
            if user:
                flash('Account created successfully!', 'success')
                return redirect(url_for('auth.login'))
            else:
                flash(message, 'error')
    
    return render_template('auth/signup.html')

@bp.route('/logout')
@login_required
def logout():
    AuthService.logout_user()
    flash('You have been logged out.', 'info')
    return redirect(url_for('static_pages.home'))

@bp.route('/change-password', methods=['GET', 'POST'])
@login_required
def change_password():
    if request.method == 'POST':
        current_password = request.form.get('current_password', '').strip()
        new_password = request.form.get('new_password', '').strip()
        confirm_password = request.form.get('confirm_password', '').strip()
        
        if new_password != confirm_password:
            flash('New passwords do not match.', 'error')
            return render_template('auth/change_password.html')
        
        success, message = AuthService.change_password(current_user, current_password, new_password)
        
        if success:
            flash('Password changed successfully!', 'success')
            return redirect(url_for('user.profile'))
        else:
            flash(message, 'error')
    
    return render_template('auth/change_password.html')
