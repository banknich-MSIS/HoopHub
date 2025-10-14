# HoopHub - Basketball Court Finder

A modern web application for finding basketball courts, connecting with players, and managing basketball events. Built with Flask and following MVC architecture principles.

## Features

- **Court Management**: Search and discover basketball courts with detailed information
- **User Profiles**: Create profiles, manage friends, and track game statistics
- **Events**: Create and join basketball events and tournaments
- **Reviews**: Rate and review courts and trainers
- **Real-time Features**: Check-in/out at courts, messaging system
- **Mobile Responsive**: Optimized for all device sizes

## Technology Stack

### Backend

- **Flask 3.0**: Web framework
- **SQLAlchemy 2.x**: ORM for database operations
- **Flask-Login**: User session management
- **Flask-Migrate**: Database migrations
- **PyMySQL**: MySQL database driver

### Frontend

- **Jinja2**: Template engine
- **CSS3**: Modular stylesheets with CSS variables
- **JavaScript**: Vanilla JS for interactivity
- **Responsive Design**: Mobile-first approach

### Database

- **MySQL**: Existing database schema maintained

## Project Structure

```
hoophub/
├── app/
│   ├── __init__.py              # Flask app factory
│   ├── config.py                # Configuration settings
│   ├── models/                  # Database models (SQLAlchemy ORM)
│   │   ├── user.py              # User, UserType, Trainer models
│   │   ├── court.py             # Court, Address, Location models
│   │   ├── event.py             # Event, EventRegistration models
│   │   ├── social.py            # Friendship, Review, Message models
│   │   └── game.py              # GameStat, PlayerStat, Team models
│   ├── controllers/             # Route handlers & business logic
│   │   ├── auth.py              # Authentication routes
│   │   ├── court.py             # Court management routes
│   │   ├── event.py             # Event management routes
│   │   ├── user.py              # User profile routes
│   │   ├── game.py              # Game statistics routes
│   │   └── static_pages.py      # Static page routes
│   ├── views/                   # Jinja2 templates
│   │   ├── layouts/             # Base templates
│   │   ├── components/          # Reusable components
│   │   ├── auth/                # Authentication templates
│   │   ├── courts/              # Court-related templates
│   │   ├── events/              # Event templates
│   │   ├── users/               # User profile templates
│   │   └── static_pages/        # Static page templates
│   ├── services/                # Business logic layer
│   │   ├── auth_service.py      # Authentication services
│   │   ├── court_service.py     # Court management services
│   │   └── notification_service.py
│   └── utils/                   # Helper functions
│       ├── decorators.py        # Route decorators
│       └── validators.py        # Form validation
├── static/                      # Static assets
│   ├── css/                     # Stylesheets
│   │   ├── main.css             # Core styles and variables
│   │   ├── components.css       # Component-specific styles
│   │   └── responsive.css       # Media queries
│   ├── js/                      # JavaScript files
│   │   ├── main.js              # Global functionality
│   │   ├── popups.js            # Modal/popup handling
│   │   ├── courts.js            # Court-specific JS
│   │   └── events.js            # Event calendar JS
│   └── images/                  # Images and icons
├── migrations/                  # Database migrations
├── requirements.txt             # Python dependencies
├── .env                         # Environment variables
├── run.py                       # Application entry point
└── README.md                    # This file
```

## Installation

### Prerequisites

- Python 3.8+
- MySQL/MariaDB
- Git

### Setup

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd hoophub
   ```

2. **Create virtual environment**

   ```bash
   python -m venv venv
   source venv/bin/activate  # On Windows: venv\Scripts\activate
   ```

3. **Install dependencies**

   ```bash
   pip install -r requirements.txt
   ```

4. **Environment Configuration**

   ```bash
   cp .env.example .env
   # Edit .env with your database credentials
   ```

5. **Database Setup**

   ```bash
   flask db init
   flask db migrate -m "Initial migration"
   flask db upgrade
   ```

6. **Run the application**
   ```bash
   python run.py
   ```

The application will be available at `http://localhost:5000`

## Configuration

### Environment Variables

Create a `.env` file in the root directory:

```env
# Flask Configuration
SECRET_KEY=your-secret-key-here
FLASK_ENV=development
FLASK_DEBUG=True

# Database Configuration
DATABASE_URL=mysql+pymysql://username:password@host:port/database_name

# Upload Configuration
UPLOAD_FOLDER=static/images/uploads
MAX_CONTENT_LENGTH=16777216  # 16MB
```

### Database Connection

The application connects to an existing MySQL database. Update the `DATABASE_URL` in your `.env` file with your database credentials.

## API Endpoints

### Authentication

- `POST /auth/login` - User login
- `POST /auth/signup` - User registration
- `GET /auth/logout` - User logout
- `POST /auth/change-password` - Change password

### Courts

- `GET /courts/search` - Search courts
- `GET /courts/<id>` - Get court details
- `POST /courts/<id>/reviews` - Add court review
- `GET /courts/<id>/reviews` - Get court reviews
- `DELETE /courts/<id>/reviews/<review_id>` - Delete review

### Events

- `GET /events` - List events
- `POST /events` - Create event
- `GET /events/<id>` - Get event details
- `POST /events/<id>/register` - Register for event
- `DELETE /events/<id>/register` - Cancel registration

### Users

- `GET /users/profile` - Get user profile
- `POST /users/profile` - Update profile
- `GET /users/search` - Search users
- `POST /users/friends` - Send friend request
- `POST /users/friends/<id>/accept` - Accept friend request

### Games

- `GET /games/stats` - Get user game statistics
- `POST /games` - Create game
- `POST /games/invite` - Send game invite
- `GET /games/invites` - Get game invites

## Development

### Running in Development Mode

```bash
export FLASK_ENV=development
export FLASK_DEBUG=True
python run.py
```

### Database Migrations

```bash
# Create a new migration
flask db migrate -m "Description of changes"

# Apply migrations
flask db upgrade

# Rollback migration
flask db downgrade
```

### Testing

```bash
# Run tests (when implemented)
python -m pytest
```

## Deployment

### Production Setup

1. **Install production dependencies**

   ```bash
   pip install gunicorn
   ```

2. **Configure environment**

   ```bash
   export FLASK_ENV=production
   export DATABASE_URL=your-production-database-url
   ```

3. **Run with Gunicorn**
   ```bash
   gunicorn -w 4 -b 0.0.0.0:5000 run:app
   ```

### Docker Deployment (Optional)

```dockerfile
FROM python:3.9-slim

WORKDIR /app
COPY requirements.txt .
RUN pip install -r requirements.txt

COPY . .
EXPOSE 5000

CMD ["gunicorn", "-w", "4", "-b", "0.0.0.0:5000", "run:app"]
```

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support, email support@hoophub.com or create an issue in the repository.

## Migration from PHP

This Flask application replaces the original PHP-based HoopHub application. Key changes:

- **Architecture**: Converted from monolithic PHP to Flask MVC
- **Database**: Maintained existing MySQL schema with SQLAlchemy ORM
- **Frontend**: Preserved existing design with optimized CSS structure
- **JavaScript**: Extracted inline scripts into modular files
- **Authentication**: Implemented Flask-Login for session management
- **File Structure**: Organized into modern MVC pattern

The application maintains full compatibility with the existing database and preserves all original functionality while providing improved maintainability and modern development practices.
