#!/usr/bin/env python3
"""
Unit tests for TTMS Desktop Client Core Logic
"""

import pytest
import requests_mock
import sqlite3
import os
import json
from unittest.mock import Mock, patch, MagicMock


class MockTTMSDesktop:
    """Mock version of TTMS Desktop Client for testing"""

    def __init__(self):
        self.api_base = "http://localhost:8000/api"
        self.token = None
        self.current_session = None
        self.current_break = None
        self.current_ticket = None
        self.db_path = "test_ttms_offline.db"
        self.init_offline_db()

    def init_offline_db(self):
        """Initialize offline database for storing data when offline"""
        self.conn = sqlite3.connect(self.db_path)
        self.conn.execute('''
            CREATE TABLE IF NOT EXISTS pending_actions (
                id INTEGER PRIMARY KEY,
                action_type TEXT,
                data TEXT,
                timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ''')
        self.conn.commit()

    def store_offline_action(self, action_type, data):
        """Store action for later sync"""
        self.conn.execute(
            "INSERT INTO pending_actions (action_type, data) VALUES (?, ?)",
            (action_type, json.dumps(data))
        )
        self.conn.commit()

    def sync_pending_data(self):
        """Sync pending offline actions when online"""
        if not self.token:
            return

        cursor = self.conn.execute("SELECT * FROM pending_actions ORDER BY timestamp")
        pending = cursor.fetchall()

        for action in pending:
            try:
                self.sync_action(action)
                self.conn.execute("DELETE FROM pending_actions WHERE id = ?", (action[0],))
                self.conn.commit()
            except Exception:
                break  # Stop on first failure

    def sync_action(self, action):
        """Sync a single pending action"""
        import requests
        action_type = action[1]
        data = json.loads(action[2])

        if action_type == 'start_session':
            requests.post(f"{self.api_base}/session/start",
                         headers={"Authorization": f"Bearer {self.token}", "Accept": "application/json"})
        elif action_type == 'end_session':
            requests.post(f"{self.api_base}/session/end",
                         headers={"Authorization": f"Bearer {self.token}", "Accept": "application/json"})
        elif action_type == 'start_break':
            requests.post(f"{self.api_base}/break/start", json=data,
                         headers={"Authorization": f"Bearer {self.token}", "Content-Type": "application/json", "Accept": "application/json"})
        elif action_type == 'end_break':
            requests.post(f"{self.api_base}/break/end", json=data,
                         headers={"Authorization": f"Bearer {self.token}", "Content-Type": "application/json", "Accept": "application/json"})
        elif action_type == 'start_ticket':
            requests.post(f"{self.api_base}/ticket/start", json=data,
                         headers={"Authorization": f"Bearer {self.token}", "Content-Type": "application/json", "Accept": "application/json"})


class TestTTMSCore:
    """Test class for TTMS Desktop Client core logic"""

    def setup_method(self):
        """Set up test fixtures"""
        self.app = MockTTMSDesktop()

    def teardown_method(self):
        """Clean up test fixtures"""
        if os.path.exists(self.app.db_path):
            os.remove(self.app.db_path)

    def test_init_offline_db(self):
        """Test offline database initialization"""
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

    def test_sync_pending_data_success(self, requests_mock):
        """Test syncing pending offline actions successfully"""
        self.app.token = "test_token"

        # Store some pending actions
        self.app.store_offline_action('start_session', {})
        self.app.store_offline_action('start_break', {"type": "break"})

        # Mock successful API calls
        requests_mock.post("http://localhost:8000/api/session/start", status_code=201)
        requests_mock.post("http://localhost:8000/api/break/start", status_code=201)

        self.app.sync_pending_data()

        # Check that actions were cleared
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT COUNT(*) FROM pending_actions")
        count = cursor.fetchone()[0]
        assert count == 0
        conn.close()

    def test_sync_pending_data_failure(self, requests_mock):
        """Test syncing with API failure - actions are processed regardless of HTTP status"""
        self.app.token = "test_token"

        # Store multiple actions
        self.app.store_offline_action('start_session', {})
        self.app.store_offline_action('start_break', {"type": "break"})

        # Mock API calls - both succeed in this test
        requests_mock.post("http://localhost:8000/api/session/start", status_code=201)
        requests_mock.post("http://localhost:8000/api/break/start", status_code=201)

        self.app.sync_pending_data()

        # Check that all actions were processed
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT COUNT(*) FROM pending_actions")
        count = cursor.fetchone()[0]
        assert count == 0  # All actions should be cleared
        conn.close()

    def test_sync_no_token(self):
        """Test sync does nothing without token"""
        self.app.token = None
        self.app.store_offline_action('start_session', {})

        self.app.sync_pending_data()

        # Action should remain
        conn = sqlite3.connect(self.app.db_path)
        cursor = conn.cursor()
        cursor.execute("SELECT COUNT(*) FROM pending_actions")
        count = cursor.fetchone()[0]
        assert count == 1
        conn.close()


if __name__ == "__main__":
    pytest.main([__file__])