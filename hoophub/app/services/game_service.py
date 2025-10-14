from app.models.game import GameStat, PlayerStat, Team, Members, Invite
from app.models.user import User
from app.models.court import Location
from app import db
from sqlalchemy import func
from datetime import datetime, date

class GameService:
    @staticmethod
    def get_user_game_stats(user_id, limit=20):
        """Get user's game statistics"""
        games = db.session.query(
            GameStat.gameID,
            GameStat.date,
            GameStat.gameType,
            GameStat.team1Score,
            GameStat.team2Score,
            GameStat.locationID,
            Location.latitude,
            Location.longitude
        ).join(Location, GameStat.locationID == Location.locationID)\
         .filter(GameStat.createdByUserID == user_id)\
         .order_by(GameStat.date.desc())\
         .limit(limit).all()

        return [
            {
                'gameID': game.gameID,
                'date': game.date.isoformat(),
                'gameType': game.gameType,
                'team1Score': game.team1Score,
                'team2Score': game.team2Score,
                'locationID': game.locationID,
                'latitude': game.latitude,
                'longitude': game.longitude
            }
            for game in games
        ]

    @staticmethod
    def get_user_player_stats(user_id, limit=20):
        """Get user's player statistics across all games"""
        stats = db.session.query(
            PlayerStat.gameID,
            PlayerStat.statDate,
            PlayerStat.points,
            PlayerStat.rebounds,
            PlayerStat.assists,
            PlayerStat.steals,
            PlayerStat.blocks,
            PlayerStat.turnovers,
            PlayerStat.minutesPlayed,
            GameStat.gameType,
            GameStat.date
        ).join(GameStat, PlayerStat.gameID == GameStat.gameID)\
         .filter(PlayerStat.userID == user_id)\
         .order_by(PlayerStat.statDate.desc())\
         .limit(limit).all()

        return [
            {
                'gameID': stat.gameID,
                'statDate': stat.statDate.isoformat(),
                'points': stat.points,
                'rebounds': stat.rebounds,
                'assists': stat.assists,
                'steals': stat.steals,
                'blocks': stat.blocks,
                'turnovers': stat.turnovers,
                'minutesPlayed': stat.minutesPlayed,
                'gameType': stat.gameType,
                'date': stat.date.isoformat()
            }
            for stat in stats
        ]

    @staticmethod
    def get_user_stats_summary(user_id):
        """Get user's overall statistics summary"""
        player_stats = db.session.query(
            func.sum(PlayerStat.points).label('total_points'),
            func.sum(PlayerStat.rebounds).label('total_rebounds'),
            func.sum(PlayerStat.assists).label('total_assists'),
            func.sum(PlayerStat.steals).label('total_steals'),
            func.sum(PlayerStat.blocks).label('total_blocks'),
            func.avg(PlayerStat.points).label('avg_points'),
            func.count(PlayerStat.playerStatID).label('games_played')
        ).filter(PlayerStat.userID == user_id).first()

        return {
            'total_points': player_stats.total_points or 0,
            'total_rebounds': player_stats.total_rebounds or 0,
            'total_assists': player_stats.total_assists or 0,
            'total_steals': player_stats.total_steals or 0,
            'total_blocks': player_stats.total_blocks or 0,
            'avg_points': round(player_stats.avg_points, 1) if player_stats.avg_points else 0,
            'games_played': player_stats.games_played or 0
        }

    @staticmethod
    def create_game(game_type, location_id, team1_id, team2_id, created_by_user_id,
                   team1_score=None, team2_score=None, duration=None):
        """Create a new game"""
        game = GameStat(
            gameType=game_type,
            locationID=location_id,
            team1ID=team1_id,
            team2ID=team2_id,
            team1Score=team1_score,
            team2Score=team2_score,
            duration=duration,
            createdByUserID=created_by_user_id
        )

        db.session.add(game)
        db.session.commit()

        return game, "Game created successfully"

    @staticmethod
    def add_player_stats(game_id, user_id, points=0, rebounds=0, assists=0,
                        steals=0, blocks=0, turnovers=0, minutes_played=0):
        """Add player statistics for a game"""
        # Check if stats already exist for this user in this game
        existing_stats = PlayerStat.query.filter_by(gameID=game_id, userID=user_id).first()

        if existing_stats:
            # Update existing stats
            existing_stats.points = points
            existing_stats.rebounds = rebounds
            existing_stats.assists = assists
            existing_stats.steals = steals
            existing_stats.blocks = blocks
            existing_stats.turnovers = turnovers
            existing_stats.minutesPlayed = minutes_played
        else:
            # Create new stats
            player_stats = PlayerStat(
                gameID=game_id,
                userID=user_id,
                points=points,
                rebounds=rebounds,
                assists=assists,
                steals=steals,
                blocks=blocks,
                turnovers=turnovers,
                minutesPlayed=minutes_played
            )
            db.session.add(player_stats)

        db.session.commit()

        return True, "Player statistics updated successfully"

    @staticmethod
    def send_game_invite(sender_id, receiver_id, game_date, game_time, note=None):
        """Send a game invite"""
        invite = Invite(
            senderID=sender_id,
            receiverID=receiver_id,
            type='Game',
            inviteDate=game_date,
            inviteTime=game_time,
            note=note,
            status='pending'
        )

        db.session.add(invite)
        db.session.commit()

        return invite, "Game invite sent successfully"

    @staticmethod
    def send_training_invite(sender_id, receiver_id, training_date, training_time, note=None):
        """Send a training invite"""
        invite = Invite(
            senderID=sender_id,
            receiverID=receiver_id,
            type='Training',
            inviteDate=training_date,
            inviteTime=training_time,
            note=note,
            status='pending'
        )

        db.session.add(invite)
        db.session.commit()

        return invite, "Training invite sent successfully"

    @staticmethod
    def respond_to_invite(invite_id, user_id, response):
        """Respond to an invite (accept/decline)"""
        if response not in ['accepted', 'declined']:
            return False, "Invalid response"

        invite = Invite.query.filter_by(
            inviteID=invite_id,
            receiverID=user_id,
            status='pending'
        ).first()

        if not invite:
            return False, "Invite not found or already responded to"

        invite.status = response
        db.session.commit()

        return True, f"Invite {response}"

    @staticmethod
    def get_user_invites(user_id, status='pending'):
        """Get user's invites"""
        invites = db.session.query(
            Invite.inviteID,
            Invite.type,
            Invite.inviteDate,
            Invite.inviteTime,
            Invite.note,
            Invite.status,
            User.firstName.label('sender_first_name'),
            User.lastName.label('sender_last_name'),
            User.userName.label('sender_username')
        ).join(User, Invite.senderID == User.userID)\
         .filter(Invite.receiverID == user_id)\
         .filter(Invite.status == status)\
         .order_by(Invite.sent.desc()).all()

        return [
            {
                'inviteID': invite.inviteID,
                'type': invite.type,
                'inviteDate': invite.inviteDate.isoformat() if invite.inviteDate else None,
                'inviteTime': invite.inviteTime.isoformat() if invite.inviteTime else None,
                'note': invite.note,
                'status': invite.status,
                'senderName': f"{invite.sender_first_name} {invite.sender_last_name}",
                'senderUsername': invite.sender_username
            }
            for invite in invites
        ]

    @staticmethod
    def get_user_teams(user_id):
        """Get teams user is a member of"""
        teams = db.session.query(
            Team.teamID,
            Team.teamName,
            Team.createdAt,
            Members.role
        ).join(Members, Team.teamID == Members.teamID)\
         .filter(Members.userID == user_id)\
         .order_by(Team.createdAt.desc()).all()

        return [
            {
                'teamID': team.teamID,
                'teamName': team.teamName,
                'createdAt': team.createdAt.isoformat(),
                'role': team.role
            }
            for team in teams
        ]

    @staticmethod
    def create_team(team_name, captain_id):
        """Create a new team"""
        team = Team(
            teamName=team_name,
            captainID=captain_id,
            createdAt=date.today()
        )

        db.session.add(team)
        db.session.commit()

        # Add captain as a member
        member = Members(
            userID=captain_id,
            teamID=team.teamID,
            role='Captain',
            joinedAt=date.today()
        )
        db.session.add(member)
        db.session.commit()

        return team, "Team created successfully"
