@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Reports & Analytics</h1>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-header">
        <h5>Report Period</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $dateFrom->format('Y-m-d') }}">
            </div>
            <div class="col-md-4">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $dateTo->format('Y-m-d') }}">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Generate Report</button>
                <a href="{{ route('reports') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Overview Metrics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Total Active Time</h5>
                <h2>{{ floor($totalActiveMinutes / 60) }}h {{ $totalActiveMinutes % 60 }}m</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Total Break Time</h5>
                <h2>{{ floor(($totalBreakMinutes + $totalLunchMinutes) / 60) }}h {{ ($totalBreakMinutes + $totalLunchMinutes) % 60 }}m</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Utilization Rate</h5>
                <h2>{{ $utilizationRate }}%</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Tickets Completed</h5>
                <h2>{{ $ticketsCompleted }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-light">
            <div class="card-body text-center">
                <h5 class="card-title">Average Time per Ticket</h5>
                <h2>{{ $avgTimePerTicket }}h</h2>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h5 class="card-title">Overdue Tickets</h5>
                <h2>{{ $overdueTickets->count() }}</h2>
            </div>
        </div>
    </div>
</div>

<!-- User Productivity Table -->
<div class="card mb-4">
    <div class="card-header">
        <h5>User Productivity</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Active Hours</th>
                        <th>Break Hours</th>
                        <th>Utilization %</th>
                        <th>Tickets Completed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($userProductivity as $userData)
                        <tr>
                            <td>{{ $userData['user']->name }}</td>
                            <td>{{ $userData['active_hours'] }}h</td>
                            <td>{{ $userData['break_hours'] }}h</td>
                            <td>
                                <span class="badge bg-{{ $userData['utilization'] >= 80 ? 'success' : ($userData['utilization'] >= 60 ? 'warning' : 'danger') }}">
                                    {{ $userData['utilization'] }}%
                                </span>
                            </td>
                            <td>{{ $userData['tickets_completed'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Overdue Tickets -->
@if($overdueTickets->count() > 0)
<div class="card">
    <div class="card-header">
        <h5 class="text-danger">Overdue Tickets</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Assigned To</th>
                        <th>Due Date</th>
                        <th>Days Overdue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($overdueTickets as $ticket)
                        <tr>
                            <td>{{ $ticket->title }}</td>
                            <td>{{ $ticket->assignedUser->name ?? 'Unassigned' }}</td>
                            <td>{{ $ticket->due_date->format('M d, Y') }}</td>
                            <td>
                                <span class="badge bg-danger">
                                    {{ now()->diffInDays($ticket->due_date) }} days
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection