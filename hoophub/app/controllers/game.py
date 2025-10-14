from flask import Blueprint, render_template, request, jsonify, redirect, url_for, flash
from flask_login import current_user, login_required
from app.services.game_service import GameService
from app.utils.decorators import json_response

bp = Blueprint('game', __name__)

@bp.route('/stats')
@login_required
def stats():
    """User game statistics page"""
    game_stats = GameService.get_user_game_stats(current_user.userID)
    player_stats = GameService.get_user_player_stats(current_user.userID)
    stats_summary = GameService.get_user_stats_summary(current_user.userID)
    teams = GameService.get_user_teams(current_user.userID)

    return render_template('games/stats.html',
                         game_stats=game_stats,
                         player_stats=player_stats,
                         stats_summary=stats_summary,
                         teams=teams)

@bp.route('/api/stats')
@login_required
@json_response
def api_stats():
    """Get user game statistics"""
    game_stats = GameService.get_user_game_stats(current_user.userID)
    player_stats = GameService.get_user_player_stats(current_user.userID)
    stats_summary = GameService.get_user_stats_summary(current_user.userID)

    return {
        'game_stats': game_stats,
        'player_stats': player_stats,
        'stats_summary': stats_summary
    }

@bp.route('/invites')
@login_required
def invites():
    """User invites page"""
    pending_invites = GameService.get_user_invites(current_user.userID, 'pending')
    return render_template('games/invites.html', pending_invites=pending_invites)

@bp.route('/api/invites')
@login_required
@json_response
def api_invites():
    """Get user invites"""
    status = request.args.get('status', 'pending')
    invites = GameService.get_user_invites(current_user.userID, status)
    return {'invites': invites}

@bp.route('/invite/send', methods=['POST'])
@login_required
@json_response
def send_invite():
    """Send a game or training invite"""
    data = request.get_json()
    invite_type = data.get('type')  # 'Game' or 'Training'
    receiver_id = data.get('receiverID')
    game_date = data.get('date')
    game_time = data.get('time')
    note = data.get('note', '').strip()

    if not all([invite_type, receiver_id, game_date, game_time]):
        return {'success': False, 'message': 'All fields are required'}

    if invite_type == 'Game':
        invite, message = GameService.send_game_invite(
            current_user.userID, receiver_id, game_date, game_time, note
        )
    elif invite_type == 'Training':
        invite, message = GameService.send_training_invite(
            current_user.userID, receiver_id, game_date, game_time, note
        )
    else:
        return {'success': False, 'message': 'Invalid invite type'}

    return {'success': invite is not None, 'message': message}

@bp.route('/invite/<int:invite_id>/respond', methods=['POST'])
@login_required
@json_response
def respond_to_invite(invite_id):
    """Respond to an invite"""
    response = request.get_json().get('response')  # 'accepted' or 'declined'

    success, message = GameService.respond_to_invite(invite_id, current_user.userID, response)
    return {'success': success, 'message': message}

@bp.route('/create', methods=['GET', 'POST'])
@login_required
def create_game():
    """Create a new game"""
    if request.method == 'POST':
        game_type = request.form.get('game_type')
        location_id = request.form.get('location_id', type=int)
        team1_id = request.form.get('team1_id', type=int)
        team2_id = request.form.get('team2_id', type=int)
        team1_score = request.form.get('team1_score', type=int)
        team2_score = request.form.get('team2_score', type=int)
        duration = request.form.get('duration')

        game, message = GameService.create_game(
            game_type=game_type,
            location_id=location_id,
            team1_id=team1_id,
            team2_id=team2_id,
            created_by_user_id=current_user.userID,
            team1_score=team1_score,
            team2_score=team2_score,
            duration=duration
        )

        if game:
            flash('Game created successfully!', 'success')
            return redirect(url_for('game.stats'))
        else:
            flash(message, 'error')

    # GET request - show form
    return render_template('games/create.html')

@bp.route('/teams/create', methods=['GET', 'POST'])
@login_required
def create_team():
    """Create a new team"""
    if request.method == 'POST':
        team_name = request.form.get('team_name', '').strip()

        if not team_name:
            flash('Team name is required', 'error')
            return redirect(url_for('game.create_team'))

        team, message = GameService.create_team(team_name, current_user.userID)

        if team:
            flash('Team created successfully!', 'success')
            return redirect(url_for('game.stats'))
        else:
            flash(message, 'error')

    return render_template('games/create_team.html')

@bp.route('/api/teams')
@login_required
@json_response
def api_teams():
    """Get user's teams"""
    teams = GameService.get_user_teams(current_user.userID)
    return {'teams': teams}
