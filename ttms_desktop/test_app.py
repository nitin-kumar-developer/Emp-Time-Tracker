#!/usr/bin/env python3
"""
Unit tests for TTMS Desktop Client
"""

import pytest
import requests_mock
import requests
import sqlite3
import os
import json
from unittest.mock import Mock, patch
from app import TTMSDekstop


class TestTTMSDesktop:
    """Test class for TTMS Desktop Client"""

    def setup_method(self):
        """Set up test fixtures"""
        self.app = TTMSDekstop.__new__(TTMSDekstop)  # Create without __init__
        self.app.api_base = "http://localhost:8000/api"
        self.app.token = None
        self.app.current_session = None
        self.app.current_break = None
        self.app.current_ticket = None
        self.app.db_path = "test_ttms_offline.db"

        # Initialize test database
        self.app.init_offline_db()

    def teardown_method(self):
        """Clean up test fixtures"""
        if os.path.exists(self.app.db_path):
            os.remove(self.app.db_path)

    def test_init_offline_db(self):
        """Test offline database initialization"""
        self.app.init_offline_db()
        assert os.path.exists(self.app.db_path)

        # Check table exists
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT name FROM sqlite_master WHERE type='table' AND name='pending_actions'")
        assert cursor.fetchone() is not None
        conn.close()

    def test_store_offline_action(self):
        """Test storing offline actions"""
        test_data = {"ticket_id": 123}
        self.app.store_offline_action("start_ticket", test_data)

        # Verify stored
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT action_type, data FROM pending_actions")
        row = cursor.fetchone()
        assert row[0] == "start_ticket"
        assert json.loads(row[1]) == test_data
        conn.close()

    @requests_mock.Mocker()
    def test_login_success(self, mock_request):
        """Test successful login"""
        mock_response = {
            "user": {"id": 1, "name": "Test User", "email": "test@example.com"},
            "token": "test_token_123"
        }
        mock_request.post(
            "http://localhost:8000/api/login",
            json=mock_response,
            status_code=200
        )

        # Mock the UI elements
        self.app.email_entry = Mock()
        self.app.email_entry.get.return_value = "test@example.com"
        self.app.password_entry = Mock()
        self.app.password_entry.get.return_value = "password123"
        self.app.status_label = Mock()
        self.app.login_frame = Mock()
        self.app.main_frame = Mock()

        # Call login
        self.app.login()

        assert self.app.token == "test_token_123"
        self.app.status_label.config.assert_called_with(text="Status: Logged in as Test User")
        self.app.login_frame.pack_forget.assert_called_once()
        self.app.main_frame.pack.assert_called_once()

    @requests_mock.Mocker()
    def test_login_failure(self, mock_request):
        """Test login failure"""
        mock_request.post(
            "http://localhost:8000/api/login",
            json={"message": "Invalid credentials"},
            status_code=422
        )

        # Mock UI
        self.app.email_entry = Mock()
        self.app.email_entry.get.return_value = "test@example.com"
        self.app.password_entry = Mock()
        self.app.password_entry.get.return_value = "wrongpassword"

        with patch('app.messagebox') as mock_msgbox:
            self.app.login()
            mock_msgbox.showerror.assert_called_with("Login Failed", "Invalid credentials")

    @requests_mock.Mocker()
    def test_start_session_success(self, mock_request):
        """Test starting work session"""
        self.app.token = "test_token"
        mock_response = {
            "session": {"id": 123, "user_id": 1, "start_time": "2025-11-06T09:00:00Z"},
            "message": "Session started"
        }
        mock_request.post(
            "http://localhost:8000/api/session/start",
            json=mock_response,
            status_code=201
        )

        # Mock UI
        self.app.session_btn = Mock()
        self.app.status_label = Mock()

        self.app.start_session()

        assert self.app.current_session == 123
        self.app.session_btn.config.assert_called_with(text="End Session")
        self.app.status_label.config.assert_called_with(text="Status: Session active")

    @requests_mock.Mocker()
    def test_start_session_offline(self, mock_request):
        """Test starting session when offline"""
        self.app.token = "test_token"
        mock_request.post(
            "http://localhost:8000/api/session/start",
            exc=requests.exceptions.ConnectTimeout
        )

        # Mock UI
        self.app.session_btn = Mock()
        self.app.status_label = Mock()

        self.app.start_session()

        assert self.app.current_session == 'offline'
        self.app.session_btn.config.assert_called_with(text="End Session")
        self.app.status_label.config.assert_called_with(text="Status: Session active (offline)")

    @requests_mock.Mocker()
    def test_start_break_success(self, mock_request):
        """Test starting a break"""
        self.app.token = "test_token"
        self.app.current_session = 123
        mock_response = {"id": 456}
        mock_request.post(
            "http://localhost:8000/api/break/start",
            json=mock_response,
            status_code=201
        )

        # Mock UI
        self.app.status_label = Mock()
        self.app.break_btn = Mock()
        self.app.lunch_btn = Mock()

        self.app.start_break('break')

        assert self.app.current_break == 456
        self.app.status_label.config.assert_called_with(text="Status: On break")
        self.app.break_btn.config.assert_called_with(state="disabled")
        self.app.lunch_btn.config.assert_called_with(state="disabled")

    def test_start_break_no_session(self):
        """Test starting break without active session"""
        self.app.current_session = None

        with patch('app.messagebox') as mock_msgbox:
            self.app.start_break('break')
            mock_msgbox.showerror.assert_called_with("Error", "No active session")

    @requests_mock.Mocker()
    def test_end_break_success(self, mock_request):
        """Test ending a break"""
        self.app.token = "test_token"
        self.app.current_break = 456
        mock_request.post(
            "http://localhost:8000/api/break/end",
            json={"message": "Break ended"},
            status_code=200
        )

        # Mock UI
        self.app.status_label = Mock()
        self.app.break_btn = Mock()
        self.app.lunch_btn = Mock()

        self.app.end_break()

        assert self.app.current_break is None
        self.app.status_label.config.assert_called_with(text="Status: Working")
        self.app.break_btn.config.assert_called_with(state="normal")
        self.app.lunch_btn.config.assert_called_with(state="normal")

    def test_end_break_no_break(self):
        """Test ending break when no break is active"""
        self.app.current_break = None

        with patch('app.messagebox') as mock_msgbox:
            self.app.end_break()
            mock_msgbox.showerror.assert_called_with("Error", "No active break")

    @requests_mock.Mocker()
    def test_sync_pending_data(self, mock_request):
        """Test syncing pending offline actions"""
        self.app.token = "test_token"

        # Store some pending actions
        self.app.store_offline_action('start_session', {})
        self.app.store_offline_action('start_break', {"type": "break"})

        # Mock successful API calls
        mock_request.post("http://localhost:8000/api/session/start", status_code=201)
        mock_request.post("http://localhost:8000/api/break/start", status_code=201)

        self.app.sync_pending_data()

        # Check that actions were cleared
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT COUNT(*) FROM pending_actions")
        count = cursor.fetchone()[0]
        assert count == 0
        conn.close()


if __name__ == "__main__":
    pytest.main([__file__])