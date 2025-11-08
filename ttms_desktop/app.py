#!/usr/bin/env python3
"""
TTMS Desktop Client
Time Tracking Management System Desktop Application
"""

import tkinter as tk
from tkinter import ttk, messagebox, simpledialog
import requests
import json
import sqlite3
import threading
import time
from datetime import datetime
import os

class TTMSDekstop:
    def __init__(self):
        self.root = tk.Tk()
        self.root.title("TTMS Desktop Client")
        self.root.geometry("500x400")
        self.root.configure(bg='#f0f0f0')
        self.root.resizable(False, False)

        # Set window icon (if available)
        try:
            self.root.iconbitmap('icon.ico')
        except:
            pass  # No icon file, skip

        # Style configuration
        style = ttk.Style()
        style.configure('Accent.TButton', font=('Arial', 10, 'bold'), background='#007bff', foreground='white')
        style.map('Accent.TButton', background=[('active', '#0056b3')])

        # Handle window close
        self.root.protocol("WM_DELETE_WINDOW", self.on_closing)

        # API settings
        self.api_base = "http://localhost:8000/api"
        self.token = None
        self.current_session = None
        self.current_break = None
        self.current_ticket = None

        # Offline storage
        self.db_path = "ttms_offline.db"
        self.init_offline_db()

        # UI elements
        self.create_ui()

        # Check for pending sync
        self.sync_pending_data()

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

    def create_ui(self):
        """Create the main UI"""
        # Login frame
        self.login_frame = ttk.Frame(self.root, padding=20)
        self.login_frame.pack(pady=20, padx=20, fill='both', expand=True)

        # Title
        title_label = ttk.Label(self.login_frame, text="TTMS Desktop Client", font=('Arial', 16, 'bold'))
        title_label.grid(row=0, column=0, columnspan=2, pady=(0, 20))

        ttk.Label(self.login_frame, text="Email:", font=('Arial', 10)).grid(row=1, column=0, padx=5, pady=5, sticky='e')
        self.email_entry = ttk.Entry(self.login_frame, width=35, font=('Arial', 10))
        self.email_entry.grid(row=1, column=1, padx=5, pady=5)

        ttk.Label(self.login_frame, text="Password:", font=('Arial', 10)).grid(row=2, column=0, padx=5, pady=5, sticky='e')
        self.password_entry = ttk.Entry(self.login_frame, width=35, show="*", font=('Arial', 10))
        self.password_entry.grid(row=2, column=1, padx=5, pady=5)

        self.login_btn = ttk.Button(self.login_frame, text="Login", command=self.login, style='Accent.TButton')
        self.login_btn.grid(row=3, column=0, columnspan=2, pady=20)

        # Main frame (hidden initially)
        self.main_frame = ttk.Frame(self.root, padding=20)

        # Title
        main_title = ttk.Label(self.main_frame, text="Time Tracking Dashboard", font=('Arial', 14, 'bold'))
        main_title.pack(pady=(0, 20))

        # Session controls
        session_frame = ttk.LabelFrame(self.main_frame, text="Work Session", padding=10)
        session_frame.pack(fill='x', pady=5)
        self.session_btn = ttk.Button(session_frame, text="Start Session", command=self.toggle_session, style='Accent.TButton')
        self.session_btn.pack(pady=5)

        # Ticket selector
        ticket_frame = ttk.LabelFrame(self.main_frame, text="Task Management", padding=10)
        ticket_frame.pack(fill='x', pady=5)

        ttk.Label(ticket_frame, text="Select Assigned Ticket:", font=('Arial', 10)).pack(anchor='w')
        self.ticket_var = tk.StringVar()
        self.ticket_combo = ttk.Combobox(ticket_frame, textvariable=self.ticket_var, state="readonly", font=('Arial', 10))
        self.ticket_combo.pack(fill='x', pady=5)
        self.ticket_combo.bind("<<ComboboxSelected>>", self.select_ticket)

        # Stop ticket button
        self.stop_ticket_btn = ttk.Button(ticket_frame, text="Stop Current Task", command=self.stop_ticket, style='Accent.TButton')
        self.stop_ticket_btn.pack(pady=5)

        # Break controls
        break_frame = ttk.LabelFrame(self.main_frame, text="Break Management", padding=10)
        break_frame.pack(fill='x', pady=5)

        button_frame = ttk.Frame(break_frame)
        button_frame.pack()

        self.break_btn = ttk.Button(button_frame, text="☕ Start Break", command=lambda: self.start_break('break'), width=15)
        self.break_btn.pack(side=tk.LEFT, padx=5)

        self.lunch_btn = ttk.Button(button_frame, text="🍽️ Start Lunch", command=lambda: self.start_break('lunch'), width=15)
        self.lunch_btn.pack(side=tk.LEFT, padx=5)

        self.resume_btn = ttk.Button(button_frame, text="▶️ Resume Work", command=self.end_break, width=15, style='Accent.TButton')
        self.resume_btn.pack(side=tk.LEFT, padx=5)

        # Status
        status_frame = ttk.LabelFrame(self.main_frame, text="Status", padding=10)
        status_frame.pack(fill='x', pady=10)
        self.status_label = ttk.Label(status_frame, text="Status: Not logged in", font=('Arial', 10, 'italic'))
        self.status_label.pack()

    def login(self):
        """Handle user login"""
        email = self.email_entry.get()
        password = self.password_entry.get()

        if not email or not password:
            messagebox.showerror("Error", "Please enter email and password")
            return

        try:
            response = requests.post(
                f"{self.api_base}/login",
                json={"email": email, "password": password},
                headers={"Accept": "application/json"}
            )

            if response.status_code == 200:
                data = response.json()
                self.token = data['token']
                self.status_label.config(text=f"Status: Logged in as {data['user']['name']}")
                self.login_frame.pack_forget()
                self.main_frame.pack(pady=20)
                self.load_tickets()
            else:
                messagebox.showerror("Login Failed", "Invalid credentials")

        except requests.RequestException:
            messagebox.showerror("Error", "Cannot connect to server. Working offline.")

    def load_tickets(self):
        """Load available tickets for the user"""
        try:
            response = requests.get(
                f"{self.api_base}/tickets",
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 200:
                tickets = response.json()
                self.ticket_combo['values'] = [f"{t['id']}: {t['title']} ({t['type']})" for t in tickets]
            else:
                self.ticket_combo['values'] = []

        except requests.RequestException:
            # Offline mode
            pass

    def select_ticket(self, event):
        """Handle ticket selection"""
        selected = self.ticket_var.get()
        if selected:
            ticket_id = selected.split(':')[0]
            # Check if already working on a ticket
            if self.current_ticket and self.current_ticket != ticket_id:
                messagebox.showwarning("Warning", "Please stop the current ticket work before starting a new one.")
                self.ticket_var.set("")  # Reset selection
                return
            self.current_ticket = ticket_id
            self.start_ticket_work()

    def stop_ticket(self):
        """Stop working on current ticket with notes"""
        if not self.current_ticket:
            messagebox.showwarning("Warning", "No active ticket to stop")
            return

        notes = simpledialog.askstring("Task Notes", "Enter notes for this task (optional):")
        if notes is None:  # Cancelled
            return

        try:
            response = requests.post(
                f"{self.api_base}/ticket/stop",
                json={"ticket_id": self.current_ticket, "notes": notes or ""},
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 200:
                self.current_ticket = None
                self.ticket_var.set("")
                self.status_label.config(text="Status: Ticket work stopped")
                messagebox.showinfo("Success", "Ticket work stopped successfully")
            else:
                messagebox.showerror("Error", "Failed to stop ticket work")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('stop_ticket', {"ticket_id": self.current_ticket, "notes": notes or ""})
            self.current_ticket = None
            self.ticket_var.set("")
            self.status_label.config(text="Status: Ticket work stopped (offline)")

    def toggle_session(self):
        """Start or end work session"""
        if self.current_session:
            self.end_session()
        else:
            self.start_session()

    def start_session(self):
        """Start a new work session"""
        try:
            response = requests.post(
                f"{self.api_base}/session/start",
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 201:
                data = response.json()
                self.current_session = data['session']['id']
                self.session_btn.config(text="End Session")
                self.status_label.config(text="Status: Session active")
            else:
                messagebox.showerror("Error", "Failed to start session")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('start_session', {})
            self.current_session = 'offline'
            self.session_btn.config(text="End Session")
            self.status_label.config(text="Status: Session active (offline)")

    def end_session(self):
        """End the current work session"""
        try:
            response = requests.post(
                f"{self.api_base}/session/end",
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 200:
                self.current_session = None
                self.session_btn.config(text="Start Session")
                self.status_label.config(text="Status: Session ended")
            else:
                messagebox.showerror("Error", "Failed to end session")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('end_session', {})
            self.current_session = None
            self.session_btn.config(text="Start Session")
            self.status_label.config(text="Status: Session ended (offline)")

    def start_break(self, break_type):
        """Start a break or lunch"""
        if not self.current_session:
            messagebox.showerror("Error", "No active session")
            return

        try:
            response = requests.post(
                f"{self.api_base}/break/start",
                json={"type": break_type},
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 201:
                data = response.json()
                self.current_break = data['id']
                self.status_label.config(text=f"Status: On {break_type}")
                self.break_btn.config(state="disabled")
                self.lunch_btn.config(state="disabled")
            else:
                messagebox.showerror("Error", "Failed to start break")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('start_break', {"type": break_type})
            self.current_break = 'offline'
            self.status_label.config(text=f"Status: On {break_type} (offline)")
            self.break_btn.config(state="disabled")
            self.lunch_btn.config(state="disabled")

    def end_break(self):
        """End the current break"""
        if not self.current_break:
            messagebox.showerror("Error", "No active break")
            return

        try:
            response = requests.post(
                f"{self.api_base}/break/end",
                json={"break_id": self.current_break},
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                }
            )

            if response.status_code == 200:
                self.current_break = None
                self.status_label.config(text="Status: Working")
                self.break_btn.config(state="normal")
                self.lunch_btn.config(state="normal")
            else:
                messagebox.showerror("Error", "Failed to end break")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('end_break', {"break_id": self.current_break})
            self.current_break = None
            self.status_label.config(text="Status: Working (offline)")
            self.break_btn.config(state="normal")
            self.lunch_btn.config(state="normal")

    def start_ticket_work(self):
        """Start working on selected ticket"""
        if not self.current_session or not self.current_ticket:
            return

        try:
            response = requests.post(
                f"{self.api_base}/ticket/start",
                json={"ticket_id": self.current_ticket},
                headers={
                    "Authorization": f"Bearer {self.token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                }
            )

            if response.status_code != 201:
                messagebox.showerror("Error", "Failed to start ticket work")

        except requests.RequestException:
            # Store offline
            self.store_offline_action('start_ticket', {"ticket_id": self.current_ticket})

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
            except:
                break  # Stop on first failure

    def sync_action(self, action):
        """Sync a single pending action"""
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

    def run(self):
        """Start the application"""
        self.root.mainloop()

    def on_closing(self):
        """Handle application close - end active session and break"""
        try:
            if self.current_break:
                self.end_break()
            if self.current_session:
                self.end_session()
        except:
            pass  # Ignore errors on close
        self.root.destroy()

if __name__ == "__main__":
    app = TTMSDekstop()
    app.run()