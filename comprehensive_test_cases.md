# TTMS Comprehensive Test Cases

## Overview
This document contains comprehensive test cases for the Time Tracking Management System (TTMS). Test cases are categorized by module and include unit tests, integration tests, and end-to-end test scenarios. Each test case includes ID, title, description, preconditions, test steps, expected results, test data, and priority.

## Test Case Categories
1. Authentication
2. Time Sessions
3. Breaks and Lunch
4. Tickets
5. Projects
6. Reports
7. Web Dashboard
8. Desktop Client

## 1. Authentication

### Unit Tests

#### AUTH-UT-001: User Model Validation
- **Description**: Test User model validation rules
- **Preconditions**: None
- **Test Steps**:
  1. Create User instance with invalid data
  2. Attempt to save
- **Expected Result**: Validation errors thrown
- **Test Data**: email: invalid, password: short
- **Priority**: High

#### AUTH-UT-002: Password Hashing
- **Description**: Test password is properly hashed
- **Preconditions**: None
- **Test Steps**:
  1. Create user with password
  2. Check password field in DB
- **Expected Result**: Password is hashed, not plain text
- **Test Data**: password: "testpass123"
- **Priority**: High

### Integration Tests

#### AUTH-IT-001: User Registration API
- **Description**: Test user registration endpoint
- **Preconditions**: Clean database
- **Test Steps**:
  1. Send POST /api/register with valid data
  2. Check response
  3. Verify user in database
- **Expected Result**: 201 status, user created
- **Test Data**: name: "John Doe", email: "john@example.com", password: "pass123", role: "employee"
- **Priority**: High

#### AUTH-IT-002: User Login API
- **Description**: Test user login endpoint
- **Preconditions**: User exists in database
- **Test Steps**:
  1. Send POST /api/login with valid credentials
  2. Check response for token
- **Expected Result**: 200 status, JWT token returned
- **Test Data**: email: "john@example.com", password: "pass123"
- **Priority**: High

#### AUTH-IT-003: Invalid Login
- **Description**: Test login with wrong credentials
- **Preconditions**: User exists
- **Test Steps**:
  1. Send POST /api/login with wrong password
- **Expected Result**: 401 status, error message
- **Test Data**: email: "john@example.com", password: "wrongpass"
- **Priority**: High

#### AUTH-IT-004: Logout API
- **Description**: Test logout endpoint
- **Preconditions**: User logged in with token
- **Test Steps**:
  1. Send POST /api/logout with auth header
- **Expected Result**: 200 status, token invalidated
- **Test Data**: Bearer token
- **Priority**: High

#### AUTH-IT-005: Protected Route Access
- **Description**: Test access to protected routes without auth
- **Preconditions**: None
- **Test Steps**:
  1. Send GET to protected endpoint without token
- **Expected Result**: 401 status
- **Test Data**: Endpoint: /api/sessions
- **Priority**: High

### End-to-End Tests

#### AUTH-E2E-001: Complete Registration and Login Flow
- **Description**: Test full user registration to login flow
- **Preconditions**: Clean database
- **Test Steps**:
  1. Register user via API
  2. Login with credentials
  3. Access protected resource
  4. Logout
- **Expected Result**: All steps succeed, user can access protected resources after login
- **Test Data**: Registration data, login credentials
- **Priority**: High

#### AUTH-E2E-002: Password Reset Flow
- **Description**: Test password reset functionality
- **Preconditions**: User exists
- **Test Steps**:
  1. Request password reset
  2. Use reset link
  3. Login with new password
- **Expected Result**: Password reset successful
- **Test Data**: Email, new password
- **Priority**: Medium

## 2. Time Sessions

### Unit Tests

#### SESSION-UT-001: TimeSession Model Creation
- **Description**: Test TimeSession model instantiation
- **Preconditions**: None
- **Test Steps**:
  1. Create TimeSession with valid data
  2. Verify attributes
- **Expected Result**: Model created successfully
- **Test Data**: user_id: 1, start_time: now
- **Priority**: High

#### SESSION-UT-002: Duration Calculation
- **Description**: Test total_active_minutes calculation
- **Preconditions**: TimeSession with start and end
- **Test Steps**:
  1. Set start_time and end_time
  2. Calculate duration
- **Expected Result**: Correct minutes calculated
- **Test Data**: start: 09:00, end: 17:00
- **Priority**: High

### Integration Tests

#### SESSION-IT-001: Start Session API
- **Description**: Test starting a time session
- **Preconditions**: Authenticated user
- **Test Steps**:
  1. Send POST /api/session/start
  2. Check response and DB
- **Expected Result**: Session created, 201 status
- **Test Data**: user_id: 1
- **Priority**: High

#### SESSION-IT-002: End Session API
- **Description**: Test ending a time session
- **Preconditions**: Active session exists
- **Test Steps**:
  1. Send POST /api/session/end
  2. Check session updated
- **Expected Result**: Session ended, totals calculated
- **Test Data**: session_id: 1, end_time: now
- **Priority**: High

#### SESSION-IT-003: Get User Sessions
- **Description**: Test retrieving user's sessions
- **Preconditions**: User has sessions
- **Test Steps**:
  1. Send GET /api/sessions/{user_id}
- **Expected Result**: List of sessions returned
- **Test Data**: user_id: 1
- **Priority**: High

#### SESSION-IT-004: Session Without Active Session
- **Description**: Test actions requiring active session
- **Preconditions**: No active session
- **Test Steps**:
  1. Try to start break
- **Expected Result**: Error returned
- **Test Data**: None
- **Priority**: High

### End-to-End Tests

#### SESSION-E2E-001: Full Workday Session
- **Description**: Test complete workday tracking
- **Preconditions**: User logged in
- **Test Steps**:
  1. Start session
  2. Work for some time
  3. Take break
  4. Resume work
  5. End session
- **Expected Result**: Session data accurate, breaks accounted for
- **Test Data**: Timestamps throughout day
- **Priority**: High

## 3. Breaks and Lunch

### Unit Tests

#### BREAK-UT-001: BreakLog Model
- **Description**: Test BreakLog model
- **Preconditions**: None
- **Test Steps**:
  1. Create BreakLog
  2. Verify relationships
- **Expected Result**: Model works correctly
- **Test Data**: session_id: 1, type: 'break'
- **Priority**: High

#### BREAK-UT-002: Duration Calculation
- **Description**: Test break duration calculation
- **Preconditions**: Break with start and end
- **Test Steps**:
  1. Set times
  2. Calculate duration
- **Expected Result**: Correct minutes
- **Test Data**: 15 minutes
- **Priority**: High

### Integration Tests

#### BREAK-IT-001: Start Break API
- **Description**: Test starting a break
- **Preconditions**: Active session
- **Test Steps**:
  1. POST /api/break/start
- **Expected Result**: Break started, 201
- **Test Data**: type: 'break'
- **Priority**: High

#### BREAK-IT-002: End Break API
- **Description**: Test ending a break
- **Preconditions**: Ongoing break
- **Test Steps**:
  1. POST /api/break/end
- **Expected Result**: Break ended, duration updated
- **Test Data**: break_id: 1
- **Priority**: High

#### BREAK-IT-003: Multiple Breaks Prevention
- **Description**: Test preventing multiple simultaneous breaks
- **Preconditions**: Ongoing break
- **Test Steps**:
  1. Try to start another break
- **Expected Result**: Error returned
- **Test Data**: type: 'lunch'
- **Priority**: High

#### BREAK-IT-004: Get Breaks History
- **Description**: Test retrieving break history
- **Preconditions**: User has breaks
- **Test Steps**:
  1. GET /api/breaks/{user_id}
- **Expected Result**: List of breaks
- **Test Data**: user_id: 1
- **Priority**: High

### End-to-End Tests

#### BREAK-E2E-001: Break During Work Session
- **Description**: Test break functionality in full workflow
- **Preconditions**: Active session
- **Test Steps**:
  1. Start work
  2. Start break
  3. End break
  4. Continue work
- **Expected Result**: Break time not counted in active time
- **Test Data**: 30 min break
- **Priority**: High

## 4. Tickets

### Unit Tests

#### TICKET-UT-001: Ticket Model
- **Description**: Test Ticket model
- **Preconditions**: None
- **Test Steps**:
  1. Create Ticket
  2. Verify attributes
- **Expected Result**: Model valid
- **Test Data**: title: "Test Ticket", priority: "high"
- **Priority**: High

#### TICKET-UT-002: Ticket Status Transitions
- **Description**: Test valid status changes
- **Preconditions**: Ticket exists
- **Test Steps**:
  1. Change status
  2. Verify allowed transitions
- **Expected Result**: Valid transitions succeed
- **Test Data**: open -> in_progress
- **Priority**: Medium

### Integration Tests

#### TICKET-IT-001: Create Ticket API
- **Description**: Test ticket creation
- **Preconditions**: Authenticated manager/admin
- **Test Steps**:
  1. POST /api/tickets/create
- **Expected Result**: Ticket created
- **Test Data**: title, description, assigned_to
- **Priority**: High

#### TICKET-IT-002: Assign Ticket API
- **Description**: Test ticket assignment
- **Preconditions**: Ticket exists
- **Test Steps**:
  1. POST /api/tickets/assign
- **Expected Result**: Ticket assigned
- **Test Data**: ticket_id, user_id
- **Priority**: High

#### TICKET-IT-003: List Tickets API
- **Description**: Test ticket listing with filters
- **Preconditions**: Tickets exist
- **Test Steps**:
  1. GET /api/tickets with filters
- **Expected Result**: Filtered list
- **Test Data**: status: 'open'
- **Priority**: High

#### TICKET-IT-004: Start Working on Ticket
- **Description**: Test starting ticket work
- **Preconditions**: Assigned ticket
- **Test Steps**:
  1. POST /api/ticket/start
- **Expected Result**: TicketLog created
- **Test Data**: ticket_id, start_time
- **Priority**: High

#### TICKET-IT-005: Stop Working on Ticket
- **Description**: Test stopping ticket work
- **Preconditions**: Ongoing ticket work
- **Test Steps**:
  1. POST /api/ticket/stop
- **Expected Result**: TicketLog updated
- **Test Data**: ticket_id, end_time, notes
- **Priority**: High

#### TICKET-IT-006: Get Ticket Logs
- **Description**: Test retrieving ticket time logs
- **Preconditions**: Ticket has logs
- **Test Steps**:
  1. GET /api/ticket/logs/{ticket_id}
- **Expected Result**: List of logs
- **Test Data**: ticket_id: 1
- **Priority**: High

### End-to-End Tests

#### TICKET-E2E-001: Complete Ticket Workflow
- **Description**: Test full ticket lifecycle
- **Preconditions**: Manager and employee users
- **Test Steps**:
  1. Manager creates ticket
  2. Assigns to employee
  3. Employee starts working
  4. Employee stops working
  5. View logs
- **Expected Result**: All steps work, time tracked
- **Test Data**: Ticket details, work periods
- **Priority**: High

## 5. Projects

### Unit Tests

#### PROJECT-UT-001: Project Model
- **Description**: Test Project model
- **Preconditions**: None
- **Test Steps**:
  1. Create Project
  2. Verify relationships
- **Expected Result**: Model valid
- **Test Data**: name: "Test Project"
- **Priority**: Medium

### Integration Tests

#### PROJECT-IT-001: Create Project API
- **Description**: Test project creation
- **Preconditions**: Authenticated admin
- **Test Steps**:
  1. POST /api/projects/create
- **Expected Result**: Project created
- **Test Data**: name, description
- **Priority**: Medium

#### PROJECT-IT-002: List Projects API
- **Description**: Test project listing
- **Preconditions**: Projects exist
- **Test Steps**:
  1. GET /api/projects
- **Expected Result**: List returned
- **Test Data**: None
- **Priority**: Medium

### End-to-End Tests

#### PROJECT-E2E-001: Project with Tickets
- **Description**: Test project-ticket relationship
- **Preconditions**: Project exists
- **Test Steps**:
  1. Create tickets under project
  2. Track time on tickets
  3. View project reports
- **Expected Result**: Project aggregates ticket data
- **Test Data**: Project and tickets
- **Priority**: Medium

## 6. Reports

### Unit Tests

#### REPORT-UT-001: Report Data Aggregation
- **Description**: Test report calculation logic
- **Preconditions**: Mock data
- **Test Steps**:
  1. Aggregate session data
  2. Verify calculations
- **Expected Result**: Correct totals
- **Test Data**: Multiple sessions
- **Priority**: Medium

### Integration Tests

#### REPORT-IT-001: Productivity Report API
- **Description**: Test productivity reports
- **Preconditions**: Data exists
- **Test Steps**:
  1. GET /api/reports/productivity
- **Expected Result**: Report data returned
- **Test Data**: date range
- **Priority**: High

#### REPORT-IT-002: User-specific Reports
- **Description**: Test user reports
- **Preconditions**: User has data
- **Test Steps**:
  1. GET /api/reports/user/{user_id}
- **Expected Result**: User report
- **Test Data**: user_id: 1
- **Priority**: High

### End-to-End Tests

#### REPORT-E2E-001: Generate Full Report
- **Description**: Test complete report generation
- **Preconditions**: Comprehensive data
- **Test Steps**:
  1. Generate productivity report
  2. Export to CSV/PDF
  3. Verify accuracy
- **Expected Result**: Accurate report
- **Test Data**: Full dataset
- **Priority**: High

## 7. Web Dashboard

### End-to-End Tests

#### DASH-E2E-001: Login to Dashboard
- **Description**: Test web login
- **Preconditions**: User exists
- **Test Steps**:
  1. Navigate to login page
  2. Enter credentials
  3. Submit
- **Expected Result**: Dashboard loads
- **Test Data**: Credentials
- **Priority**: High

#### DASH-E2E-002: View Time Sessions
- **Description**: Test session viewing
- **Preconditions**: Logged in, sessions exist
- **Test Steps**:
  1. Navigate to sessions page
  2. View list
- **Expected Result**: Sessions displayed
- **Test Data**: None
- **Priority**: High

#### DASH-E2E-003: Create Ticket
- **Description**: Test ticket creation via web
- **Preconditions**: Manager login
- **Test Steps**:
  1. Go to tickets page
  2. Click create
  3. Fill form
  4. Submit
- **Expected Result**: Ticket created
- **Test Data**: Ticket form data
- **Priority**: High

#### DASH-E2E-004: View Reports
- **Description**: Test report viewing
- **Preconditions**: Admin login, data exists
- **Test Steps**:
  1. Go to reports page
  2. Select filters
  3. View report
- **Expected Result**: Report displays
- **Test Data**: Filters
- **Priority**: High

## 8. Desktop Client

### End-to-End Tests

#### DESKTOP-E2E-001: Start Work Session
- **Description**: Test desktop app session start
- **Preconditions**: App installed, user logged in
- **Test Steps**:
  1. Click "Start Work"
  2. Verify API call
- **Expected Result**: Session started
- **Test Data**: None
- **Priority**: High

#### DESKTOP-E2E-002: Start Break
- **Description**: Test break functionality
- **Preconditions**: Active session
- **Test Steps**:
  1. Click "Start Break"
  2. Verify timer pauses
- **Expected Result**: Break started, work paused
- **Test Data**: None
- **Priority**: High

#### DESKTOP-E2E-003: Select Ticket
- **Description**: Test ticket selection
- **Preconditions**: Tickets available
- **Test Steps**:
  1. Select ticket from dropdown
  2. Start working
- **Expected Result**: Time logged to ticket
- **Test Data**: Ticket ID
- **Priority**: High

#### DESKTOP-E2E-004: Offline Functionality
- **Description**: Test offline operation
- **Preconditions**: Network disconnected
- **Test Steps**:
  1. Perform actions offline
  2. Reconnect
  3. Sync data
- **Expected Result**: Data synced successfully
- **Test Data**: Actions performed offline
- **Priority**: Medium

#### DESKTOP-E2E-005: End of Day Sync
- **Description**: Test daily data sync
- **Preconditions**: Full day data
- **Test Steps**:
  1. End session
  2. Verify all data sent to API
- **Expected Result**: Complete data sync
- **Test Data**: Full workday data
- **Priority**: High

## Edge Cases and Error Handling

### AUTH-EC-001: SQL Injection Prevention
- **Description**: Test protection against SQL injection
- **Preconditions**: None
- **Test Steps**:
  1. Attempt login with malicious input
- **Expected Result**: Safe handling, no injection
- **Test Data**: email: "'; DROP TABLE users; --"
- **Priority**: Critical

### SESSION-EC-001: Concurrent Sessions
- **Description**: Test handling multiple sessions
- **Preconditions**: User has active session
- **Test Steps**:
  1. Try to start another session
- **Expected Result**: Prevented or handled
- **Test Data**: Multiple start requests
- **Priority**: High

### BREAK-EC-001: Break Longer Than Session
- **Description**: Test break ending after session end
- **Preconditions**: Break ongoing, session ends
- **Test Steps**:
  1. End session while break active
- **Expected Result**: Proper handling
- **Test Data**: Timestamps
- **Priority**: Medium

### TICKET-EC-001: Ticket Assignment to Inactive User
- **Description**: Test assigning to inactive user
- **Preconditions**: User inactive
- **Test Steps**:
  1. Assign ticket
- **Expected Result**: Error or warning
- **Test Data**: inactive user
- **Priority**: Medium

### REPORT-EC-001: Empty Data Reports
- **Description**: Test reports with no data
- **Preconditions**: No data in date range
- **Test Steps**:
  1. Generate report
- **Expected Result**: Empty report handled gracefully
- **Test Data**: Empty date range
- **Priority**: Low

## Performance Tests

### PERF-001: High Load API Calls
- **Description**: Test API performance under load
- **Preconditions**: Multiple users
- **Test Steps**:
  1. Simulate 100 concurrent requests
- **Expected Result**: Response time < 2s
- **Test Data**: 100 users
- **Priority**: Medium

### PERF-002: Large Dataset Reports
- **Description**: Test report generation with large data
- **Preconditions**: 1000+ records
- **Test Steps**:
  1. Generate report
- **Expected Result**: Completes in reasonable time
- **Test Data**: Large dataset
- **Priority**: Medium

## Security Tests

### SEC-001: Authorization Checks
- **Description**: Test role-based access
- **Preconditions**: Different user roles
- **Test Steps**:
  1. Employee tries admin action
- **Expected Result**: Access denied
- **Test Data**: Employee user
- **Priority**: Critical

### SEC-002: Input Validation
- **Description**: Test input sanitization
- **Preconditions**: None
- **Test Steps**:
  1. Send malicious input
- **Expected Result**: Sanitized or rejected
- **Test Data**: XSS attempts
- **Priority**: Critical

### SEC-003: Token Expiration
- **Description**: Test expired token handling
- **Preconditions**: Expired token
- **Test Steps**:
  1. Use expired token
- **Expected Result**: 401 error
- **Test Data**: Expired JWT
- **Priority**: High

## Conclusion
This comprehensive test suite covers all major functionality of the TTMS. Tests are prioritized by criticality and should be executed in order. Unit tests should run first, followed by integration tests, then E2E tests. Regular regression testing is recommended for all changes.