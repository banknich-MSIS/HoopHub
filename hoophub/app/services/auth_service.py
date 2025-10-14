from werkzeug.security import generate_password_hash, check_password_hash
from flask_login import login_user, logout_user
from app.models.user import User
from app import db

class AuthService:
    @staticmethod
    def create_user(email, password, first_name, last_name, **kwargs):
        """Create a new user account"""
        if User.query.filter_by(email=email).first():
            return None, "Email already exists"
        
        user = User(
            email=email,
            firstName=first_name,
            lastName=last_name,
            userTypeID=1,  # Default to regular member
            **kwargs
        )
        user.set_password(password)
        
        db.session.add(user)
        db.session.commit()
        
        return user, "User created successfully"
    
    @staticmethod
    def authenticate_user(email, password):
        """Authenticate user login"""
        user = User.query.filter_by(email=email).first()
        
        if user and user.check_password(password):
            login_user(user)
            return user, "Login successful"
        
        return None, "Invalid email or password"
    
    @staticmethod
    def logout_user():
        """Logout current user"""
        logout_user()
        return "Logged out successfully"
    
    @staticmethod
    def change_password(user, current_password, new_password):
        """Change user password"""
        if not user.check_password(current_password):
            return False, "Current password is incorrect"
        
        user.set_password(new_password)
        db.session.commit()
        return True, "Password changed successfully"
