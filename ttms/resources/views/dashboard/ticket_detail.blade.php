@extends('layouts.app')

@section('title', 'Ticket Details - ' . $ticket->title)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>{{ $ticket->title }}</h1>
            <a href="{{ route('tickets') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Tickets
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Ticket Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Status:</strong>
                            <span class="badge bg-{{ $ticket->status === 'done' ? 'success' : ($ticket->status === 'in_progress' ? 'primary' : 'secondary') }}">
                                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                        </p>
                        <p><strong>Priority:</strong>
                            <span class="badge bg-{{ $ticket->priority === 'high' ? 'danger' : ($ticket->priority === 'medium' ? 'warning' : 'info') }}">
                                {{ ucfirst($ticket->priority) }}
                            </span>
                        </p>
                        <p><strong>Assigned To:</strong> {{ $ticket->assignedUser->name ?? 'Unassigned' }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Created By:</strong> {{ $ticket->creator->name }}</p>
                        <p><strong>Created:</strong> {{ $ticket->created_at->format('M d, Y H:i') }}</p>
                        <p><strong>Due Date:</strong> {{ $ticket->due_date ? $ticket->due_date->format('M d, Y') : 'Not set' }}</p>
                    </div>
                </div>
                <hr>
                <h6>Description</h6>
                <p>{{ $ticket->description }}</p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Time Tracking</h5>
            </div>
            <div class="card-body">
                <h3 class="text-primary">{{ $totalLoggedHours }}h</h3>
                <p class="text-muted">Total logged time</p>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5>Time Logs</h5>
            </div>
            <div class="card-body">
                @if($ticket->ticketLogs->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Duration</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($ticket->ticketLogs as $log)
                                    <tr>
                                        <td>{{ $log->user->name }}</td>
                                        <td>{{ $log->start_time->format('M d, Y H:i') }}</td>
                                        <td>{{ $log->end_time ? $log->end_time->format('M d, Y H:i') : 'Ongoing' }}</td>
                                        <td>
                                            @if($log->duration_minutes)
                                                {{ floor($log->duration_minutes / 60) }}h {{ $log->duration_minutes % 60 }}m
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $log->notes ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted text-center">No time logs recorded for this ticket</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection