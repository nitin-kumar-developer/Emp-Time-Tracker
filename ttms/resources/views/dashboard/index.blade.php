@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="row">
    <div class="col-md-12">
        <h1 class="mb-4">Dashboard Overview</h1>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-users"></i> Total Users</h5>
                <h2>{{ $totalUsers }}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-clock"></i> Active Sessions</h5>
                <h2>{{ $activeSessions }}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-tasks"></i> Total Tickets</h5>
                <h2>{{ $totalTickets }}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-check-circle"></i> Completed Tickets</h5>
                <h2>{{ $completedTickets }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Sessions -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Recent Sessions</h5>
            </div>
            <div class="card-body">
                @if($recentSessions->count() > 0)
                    <div class="list-group">
                        @foreach($recentSessions as $session)
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">{{ $session->user->name }}</h6>
                                    <small>{{ $session->start_time->format('M d, H:i') }}</small>
                                </div>
                                <p class="mb-1">
                                    Duration: {{ $session->total_active_minutes ? round($session->total_active_minutes / 60, 1) . 'h' : 'Active' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No recent sessions</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Tickets -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tasks"></i> Recent Tickets</h5>
            </div>
            <div class="card-body">
                @if($recentTickets->count() > 0)
                    <div class="list-group">
                        @foreach($recentTickets as $ticket)
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">{{ $ticket->title }}</h6>
                                    <small class="badge bg-{{ $ticket->status === 'done' ? 'success' : ($ticket->status === 'in_progress' ? 'primary' : 'secondary') }}">
                                        {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                    </small>
                                </div>
                                <p class="mb-1">{{ Str::limit($ticket->description, 50) }}</p>
                                <small>Assigned to: {{ $ticket->assignedUser->name ?? 'Unassigned' }}</small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No recent tickets</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Analytics Section -->
@if(auth()->user()->role === 'admin' || auth()->user()->role === 'manager')
<div class="row mt-4">
    <div class="col-md-12">
        <h2 class="mb-4">Analytics & Insights</h2>
    </div>
</div>

<!-- Productivity Trends Chart -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-chart-line"></i> Productivity Trends (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="productivityTrendsChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> User Utilization</h5>
            </div>
            <div class="card-body">
                <canvas id="userUtilizationChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Ticket Analytics -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tasks"></i> Ticket Status Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="ticketStatusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Break Patterns</h5>
            </div>
            <div class="card-body">
                <canvas id="breakPatternsChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Top Performers Table -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-trophy"></i> Top Performers (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="topPerformersTable">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Total Active Hours</th>
                                <th>Utilization %</th>
                                <th>Sessions</th>
                                <th>Tickets Worked</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(auth()->user()->role === 'admin' || auth()->user()->role === 'manager')
    loadAnalytics();
    @endif
});

function loadAnalytics() {
    // Load productivity trends
    fetch('/analytics/productivity-trends?period=daily&start_date={{ now()->subDays(30)->format('Y-m-d') }}&end_date={{ now()->format('Y-m-d') }}', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        createProductivityTrendsChart(data);
    })
    .catch(error => console.error('Error loading productivity trends:', error));

    // Load user utilization
    fetch('/analytics/user-utilization?start_date={{ now()->subDays(30)->format('Y-m-d') }}&end_date={{ now()->format('Y-m-d') }}', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        createUserUtilizationChart(data);
        populateTopPerformersTable(data);
    })
    .catch(error => console.error('Error loading user utilization:', error));

    // Load ticket completion analytics
    fetch('/analytics/ticket-completion?start_date={{ now()->subDays(30)->format('Y-m-d') }}&end_date={{ now()->format('Y-m-d') }}', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        createTicketStatusChart(data);
    })
    .catch(error => console.error('Error loading ticket analytics:', error));

    // Load break patterns
    fetch('/analytics/break-patterns?start_date={{ now()->subDays(30)->format('Y-m-d') }}&end_date={{ now()->format('Y-m-d') }}', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        createBreakPatternsChart(data);
    })
    .catch(error => console.error('Error loading break patterns:', error));
}

function createProductivityTrendsChart(data) {
    const ctx = document.getElementById('productivityTrendsChart').getContext('2d');
    const labels = data.map(item => item.date);
    const activeMinutes = data.map(item => Math.round(item.total_active_minutes / 60 * 100) / 100); // Convert to hours
    const breakMinutes = data.map(item => Math.round(item.total_break_minutes / 60 * 100) / 100);
    const lunchMinutes = data.map(item => Math.round(item.total_lunch_minutes / 60 * 100) / 100);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Active Hours',
                data: activeMinutes,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }, {
                label: 'Break Hours',
                data: breakMinutes,
                borderColor: 'rgb(255, 205, 86)',
                backgroundColor: 'rgba(255, 205, 86, 0.2)',
                tension: 0.1
            }, {
                label: 'Lunch Hours',
                data: lunchMinutes,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Daily Productivity Trends'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Hours'
                    }
                }
            }
        }
    });
}

function createUserUtilizationChart(data) {
    const ctx = document.getElementById('userUtilizationChart').getContext('2d');
    const labels = data.map(item => item.user_name);
    const utilization = data.map(item => item.utilization_percentage);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Utilization %',
                data: utilization,
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'User Utilization Rates'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Utilization %'
                    }
                }
            }
        }
    });
}

function createTicketStatusChart(data) {
    const ctx = document.getElementById('ticketStatusChart').getContext('2d');

    // Count tickets by status
    const statusCounts = data.reduce((acc, ticket) => {
        acc[ticket.status] = (acc[ticket.status] || 0) + 1;
        return acc;
    }, {});

    const labels = Object.keys(statusCounts);
    const values = Object.values(statusCounts);

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels.map(status => status.replace('_', ' ').toUpperCase()),
            datasets: [{
                data: values,
                backgroundColor: [
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(54, 162, 235, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(75, 192, 192, 0.8)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Ticket Status Distribution'
                }
            }
        }
    });
}

function createBreakPatternsChart(data) {
    const ctx = document.getElementById('breakPatternsChart').getContext('2d');

    const breakTypes = Object.keys(data);
    const avgDurations = breakTypes.map(type => data[type].avg_duration_minutes);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: breakTypes.map(type => type.toUpperCase()),
            datasets: [{
                label: 'Average Duration (minutes)',
                data: avgDurations,
                backgroundColor: 'rgba(153, 102, 255, 0.8)',
                borderColor: 'rgba(153, 102, 255, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Average Break Durations'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Minutes'
                    }
                }
            }
        }
    });
}

function populateTopPerformersTable(data) {
    const tbody = document.getElementById('topPerformersTable').querySelector('tbody');

    // Sort by utilization percentage descending
    const sortedData = data.sort((a, b) => b.utilization_percentage - a.utilization_percentage);

    tbody.innerHTML = '';

    sortedData.slice(0, 10).forEach(user => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${user.user_name}</td>
            <td>${Math.round(user.total_active_minutes / 60 * 100) / 100}h</td>
            <td>${user.utilization_percentage}%</td>
            <td>${user.total_sessions}</td>
            <td>${user.total_tickets_worked}</td>
        `;
        tbody.appendChild(row);
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endsection