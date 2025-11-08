# AGENTS.md - Guidelines for Agentic Coding


## Project Guidelines
Coding Standards
    - Models (Eloquent ORM)
    - Controllers (Resource controllers)
    - Requests (Form request validation)

- best practices
    - Use dependency injection for services, repositories, and common parameters
    - Implement proper error handling with custom exception handlers
    - Use Form Request classes for validation
    - Follow RESTful conventions for API endpoints using resource controllers
    - Implement proper logging using  logging system
    - Use Eloquent relationships and query builders
    - Document your API using API resource classes
    - Implement rate limiting for production applications
    - Use database migrations with  migration system
    - Follow PSR-12 coding style guidelines

## Code Style Guidelines
- **Formatting**: Use Prettier defaults (2 spaces, semicolons, single quotes for JS/TS)
- **Types**: Prefer TypeScript interfaces over types, use strict mode, explicit return types for functions
- **Naming**: camelCase for variables/functions, PascalCase for classes/components, UPPER_CASE for constants
- **Error Handling**: Use try/catch blocks, custom error classes, never swallow errors silently
- **Functions**: Keep functions small (<20 lines), pure when possible, single responsibility
- **Comments**: Minimal inline comments, JSDoc for public APIs, explain "why" not "what"
- **Files**: One main export per file, descriptive filenames, group related functionality

## Project Requirements

🧭 Enhanced Time Tracking Management System (TTMS v2)
Core Modules Now Include:
Employee Time Tracking


Break & Lunch Management


Task / Ticket Management


Ticket-Time Association (track time per task)


API + Web Dashboard + Desktop Client integration



🔹 Phase 1: Requirement Analysis & Planning (Updated)
Objectives:
Extend core time tracking to include breaks and lunch periods.


Introduce ticket/task management for tracking project-related work.


User Roles:
Role
Responsibilities
Admin
Manage users, tickets, projects, and reporting
Manager
Assign tickets/tasks, monitor progress
Employee
Log time, start/stop breaks, update tickets

New Key Features:
Break/Lunch Tracking


Employees can mark Start Break or Start Lunch from the desktop app.


Timer pauses work tracking and resumes upon return.


Recorded durations stored separately.


Ticket/Task Tracking


Admin/Manager can create and assign tickets.


Employee can log time against specific tickets.


Tickets have priorities, deadlines, and statuses.


Dashboard shows progress by ticket, project, and employee.


User Profile Management


Users can view and edit their profile information.


Change password with current password verification.


Forgot password functionality with email reset tokens.


Account statistics and activity overview.



🔹 Phase 2: System Design (Updated)
Database Schema (New + Updated Tables)

1. users
id | name | email | password_hash | role | status

2. sessions
id | user_id | start_time | end_time | total_active_minutes | break_minutes | lunch_minutes

3. break_logs
id | session_id | type ENUM('break','lunch') | start_time | end_time | duration_minutes

4. tickets
id | project_id | title | description | assigned_to | priority ENUM('low','medium','high') | status ENUM('open','in_progress','done') | created_by | created_at | due_date

5. ticket_logs
id | ticket_id | user_id | session_id | start_time | end_time | duration_minutes | notes

6. projects (optional if you want grouping)
id | name | description | start_date | end_date | manager_id


🔹 Phase 3: Backend (PHP API) – Updated Endpoints
New/Updated REST API Routes
Method
Endpoint
Description
POST
/api/break/start
Start a break/lunch
POST
/api/break/end
End a break/lunch
GET
/api/breaks/{user_id}
Get user’s break history
POST
/api/tickets/create
Create new ticket
POST
/api/tickets/assign
Assign ticket to user
GET
/api/tickets
List all tickets (filter by project/status)
GET
/api/ticket/{id}
View individual ticket details
POST
/api/ticket/start
Start working on a ticket
POST
/api/ticket/stop
Stop working on a ticket
GET
/api/ticket/logs/{ticket_id}
View time logs for a ticket
GET
/api/reports/productivity
Report per user/ticket/project
GET
/api/user/profile
Get current user profile
PUT
/api/user/profile
Update user profile
PUT
/api/user/change-password
Change user password
POST
/api/user/forgot-password
Send password reset token via email

Example API Data Flow
Start Lunch:
POST /api/break/start
{
  "user_id": 5,
  "session_id": 112,
  "type": "lunch",
  "start_time": "2025-11-04T12:30:00Z"
}

End Lunch:
POST /api/break/end
{
  "user_id": 5,
  "break_id": 202,
  "end_time": "2025-11-04T13:00:00Z"
}

Start Working on Ticket:
POST /api/ticket/start
{
  "user_id": 5,
  "ticket_id": 90,
  "start_time": "2025-11-04T09:15:00Z"
}

Stop Ticket Work:
POST /api/ticket/stop
{
  "user_id": 5,
  "ticket_id": 90,
  "end_time": "2025-11-04T11:45:00Z",
  "notes": "Completed API integration"
}


🔹 Phase 4: Desktop Client (Updated)
New Functionalities
1. Break/Lunch Buttons
UI buttons in system tray or mini-window:


🕒 Start Break


🍽️ Start Lunch


▶️ Resume Work


2. Ticket Selector
Dropdown to select active ticket/task.


Automatically logs work against that ticket.


Optional: allow switching tickets mid-session.


3. Offline Storage
If network unavailable, store break and ticket logs locally.


Sync to API when back online.


4. Example Workflow
[Employee logs in]
→ Session starts
→ Selects “Ticket: #123 Implement API”
→ Works 2 hours
→ Clicks “Start Lunch”
→ System pauses tracking
→ Clicks “Resume Work”
→ Works another 3 hours
→ Clicks “Stop Work”
→ Sync data to server


🔹 Phase 5: Web Dashboard (Updated)
New Pages & Features
Page
Description
Break Management
List and filter breaks/lunch durations per user
Ticket Dashboard
Manage all tickets with status, assigned users, and deadlines
Individual Ticket View
View detailed ticket information, edit tickets, and manage assignments
Time Logs per Ticket
See total hours logged on each task
Project Overview
Aggregate progress per project
Reports & Analytics
Combine work, break, and ticket data
User Profile
View and edit profile, change password, account statistics

Example Metrics:
Total active time vs break time per day/week


Tickets completed per employee


Average time per ticket


Overdue tickets list


Utilization % (Active hours ÷ Total session hours)



🔹 Phase 6: Integration & Testing (Updated)
Test Scenarios:
Employee starts/stops break → durations correct.


Employee starts ticket → API logs correct time range.


Switching between tickets logs separate entries.


Reporting module shows combined work and break data.


Managers can filter tickets by project, employee, or date.



🔹 Phase 7: Deployment & Maintenance (Same as before)
Additional:
Ensure cron jobs generate ticket productivity reports.


Option to export ticket time for client billing.



🔹 Phase 8: Future Enhancements
Integration with Jira/Trello or Slack notifications.


Automated lunch deduction (e.g., 1 hr default if not logged).


Performance graphs by ticket type or project.


AI-based activity classification (productive vs non-productive apps).



🧱 Summary of New Deliverables
Module
Description
Primary Actor
Break/Lunch Tracking
Allows marking and timing of rest periods
Employee
Ticket Management
Create, assign, and track tasks
Manager/Admin
Ticket Time Logging
Link time tracking with specific tasks
Employee
Reports Dashboard
View and export combined productivity metrics
Admin


Would you like me to create the updated database ER diagram and API documentation (with sample PHP + JSON) for this version next? That would make it easier for your developer team to start implementing directly.


3. Database
Need to use mysql DB to generate the application. Create tables and DB as needed.
Database credentials user: root password:  host: localhost

## Desktop Application Requirements

### TTMS Desktop Client (app.exe)
- **Platform**: Windows 10 or higher (64-bit)
- **Installation**: No installation required - standalone executable
- **Dependencies**: None - all libraries bundled in exe
- **Languages/Frameworks**: Built with Python, packaged with PyInstaller
- **Features**:
  - User authentication with TTMS API
  - Session start/stop with automatic time tracking
  - Break and lunch tracking with pause/resume
  - Ticket selection from assigned tasks only
  - Enforced sequential task workflow (stop current before starting new)
  - Task completion with optional notes/comments
  - Offline operation with local SQLite storage
  - Automatic data synchronization when online
  - Shareable - can be copied to any Windows 10+ system
- **File Size**: ~20-30 MB (includes all dependencies)
- **Network**: Internet connection for sync, offline mode available
- **Security**: Token-based authentication, no sensitive data stored locally