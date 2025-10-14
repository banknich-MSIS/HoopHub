from flask import Blueprint, render_template, request, redirect, url_for, flash, jsonify
from flask_login import current_user, login_required
from app.services.user_service import UserService
from app.utils.decorators import json_response
import os

bp = Blueprint('user', __name__)

@bp.route('/profile')
@login_required
def profile():
    """User profile page"""
    profile_data = UserService.get_user_profile(current_user.userID)
    return render_template('users/profile.html', **profile_data)

@bp.route('/<int:user_id>')
def view_profile(user_id):
    """View another user's profile"""
    if user_id == current_user.userID:
        return redirect(url_for('user.profile'))

    profile_data = UserService.get_user_profile(user_id)

    # Check friendship status
    friendship_status = UserService.get_friendship_status(current_user.userID, user_id)

    return render_template('users/profile.html',
                         **profile_data,
                         friendship_status=friendship_status,
                         is_own_profile=False)

@bp.route('/search')
def search():
    """User search page"""
    query = request.args.get('q', '').strip()
    users = []

    if query:
        users = UserService.search_users(query)

    return render_template('users/search.html', users=users, query=query)

@bp.route('/api/search')
@json_response
def api_search():
    """AJAX endpoint for user search"""
    query = request.args.get('q', '').strip()
    users = UserService.search_users(query) if query else []
    return {'users': users}

@bp.route('/friends')
@login_required
def friends():
    """Friends list page"""
    friends = UserService.get_user_friends(current_user.userID)
    return render_template('users/friends.html', friends=friends)

@bp.route('/api/friends')
@login_required
@json_response
def api_friends():
    """Get user's friends"""
    friends = UserService.get_user_friends(current_user.userID)
    return {'friends': friends}

@bp.route('/friend-action', methods=['POST'])
@login_required
def friend_action():
    """Handle friend request actions"""
    friend_id = request.form.get('friendID', type=int)
    action = request.form.get('action', '').strip()

    if not friend_id:
        flash('Invalid friend ID', 'error')
        return redirect(request.referrer or url_for('user.friends'))

    if action == 'send':
        success, message = UserService.send_friend_request(current_user.userID, friend_id)
    elif action == 'accept':
        success, message = UserService.respond_to_friend_request(current_user.userID, friend_id, 'accept')
    elif action == 'decline':
        success, message = UserService.respond_to_friend_request(current_user.userID, friend_id, 'decline')
    else:
        success, message = False, "Invalid action"

    if success:
        flash(message, 'success')
    else:
        flash(message, 'error')

    return redirect(request.referrer or url_for('user.friends'))

@bp.route('/api/friend-action', methods=['POST'])
@login_required
@json_response
def api_friend_action():
    """AJAX endpoint for friend actions"""
    data = request.get_json()
    friend_id = data.get('friendID')
    action = data.get('action')

    if not friend_id or action not in ['send', 'accept', 'decline']:
        return {'success': False, 'message': 'Invalid request'}

    if action == 'send':
        success, message = UserService.send_friend_request(current_user.userID, friend_id)
    elif action == 'accept':
        success, message = UserService.respond_to_friend_request(current_user.userID, friend_id, 'accept')
    elif action == 'decline':
        success, message = UserService.respond_to_friend_request(current_user.userID, friend_id, 'decline')
    else:
        success, message = False, "Invalid action"

    return {'success': success, 'message': message}

@bp.route('/profile/update', methods=['GET', 'POST'])
@login_required
def update_profile():
    """Update user profile"""
    if request.method == 'POST':
        first_name = request.form.get('firstName', '').strip()
        last_name = request.form.get('lastName', '').strip()
        username = request.form.get('userName', '').strip()
        phone = request.form.get('phoneNumber', '').strip()
        bio = request.form.get('userBio', '').strip()
        date_of_birth = request.form.get('dateOfBirth')

        success, message = UserService.update_profile(
            current_user.userID,
            firstName=first_name,
            lastName=last_name,
            userName=username,
            phoneNumber=phone,
            userBio=bio,
            dateOfBirth=date_of_birth
        )

        if success:
            flash('Profile updated successfully!', 'success')
            return redirect(url_for('user.profile'))
        else:
            flash(message, 'error')

    return render_template('users/update_profile.html')

@bp.route('/profile/picture', methods=['POST'])
@login_required
def update_profile_picture():
    """Update profile picture"""
    if 'profilePicture' not in request.files:
        flash('No file provided', 'error')
        return redirect(url_for('user.profile'))

    file = request.files['profilePicture']

    if file.filename == '':
        flash('No file selected', 'error')
        return redirect(url_for('user.profile'))

    success, message = UserService.update_profile_picture(current_user.userID, file)

    if success:
        flash('Profile picture updated successfully!', 'success')
    else:
        flash(message, 'error')

    return redirect(url_for('user.profile'))

@bp.route('/messages')
@login_required
def messages():
    """Messages page"""
    messages = UserService.get_user_messages(current_user.userID)
    return render_template('users/messages.html', messages=messages)

@bp.route('/api/messages')
@login_required
@json_response
def api_messages():
    """Get user messages"""
    messages = UserService.get_user_messages(current_user.userID)
    return {'messages': messages}

@bp.route('/api/messages/send', methods=['POST'])
@login_required
@json_response
def api_send_message():
    """Send a message"""
    data = request.get_json()
    receiver_id = data.get('receiverID')
    content = data.get('content', '').strip()

    if not receiver_id or not content:
        return {'success': False, 'message': 'Receiver and content are required'}

    success, message = UserService.send_message(current_user.userID, receiver_id, content)
    return {'success': success, 'message': message}

@bp.route('/api/messages/<int:message_id>/read', methods=['POST'])
@login_required
@json_response
def api_mark_message_read(message_id):
    """Mark message as read"""
    success = UserService.mark_message_read(message_id, current_user.userID)
    return {'success': success}

@bp.route('/api/messages/unread-count')
@login_required
@json_response
def api_unread_count():
    """Get unread message count"""
    count = UserService.get_unread_message_count(current_user.userID)
    return {'count': count}
