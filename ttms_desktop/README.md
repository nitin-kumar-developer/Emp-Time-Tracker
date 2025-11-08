# TTMS Desktop Client

A Python-based desktop application for the Time Tracking Management System (TTMS).

## Features

- User authentication with API token management
- Work session start/end tracking
- Break and lunch period management
- Ticket selection and automatic time logging
- Offline storage with automatic sync when online
- System tray UI with intuitive controls

## Requirements

- Python 3.8+
- requests library
- tkinter (usually included with Python)

## Installation

1. Install dependencies:
```bash
pip install -r requirements.txt
```

2. Run the application:
```bash
python app.py
```

## Usage

1. **Login**: Enter your email and password to authenticate
2. **Start Session**: Click "Start Session" to begin tracking work time
3. **Select Ticket**: Choose a ticket from the dropdown to log time against
4. **Take Breaks**: Use "Start Break" or "Start Lunch" buttons as needed
5. **Resume Work**: Click "Resume Work" to end breaks
6. **End Session**: Click "End Session" when finished working

## Offline Mode

The application automatically detects when the server is unavailable and stores actions locally. When connection is restored, pending actions are automatically synced to the server.

## API Integration

The desktop client integrates with the TTMS API endpoints:
- `/api/login` - User authentication
- `/api/session/start|end` - Session management
- `/api/break/start|end` - Break tracking
- `/api/ticket/start` - Ticket time logging
- `/api/tickets` - Ticket listing

## Configuration

Update the `api_base` variable in `app.py` to point to your TTMS API server.