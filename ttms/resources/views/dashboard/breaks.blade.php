@extends('layouts.app')

@section('title', 'Break Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Break Management</h1>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5>Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            @if(auth()->user()->role !== 'employee')
            <div class="col-md-3">
                <label for="user_id" class="form-label">User</label>
                <select name="user_id" id="user_id" class="form-select">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Filter</button>
                <a href="{{ route('breaks') }}" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Breaks Table -->
<div class="card">
    <div class="card-header">
        <h5>Break Records</h5>
    </div>
    <div class="card-body">
        @if($breaks->count() > 0)
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Type</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                            <th>Session</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($breaks as $break)
                            <tr>
                                <td>{{ $break->timeSession->user->name }}</td>
                                <td>
                                    <span class="badge bg-{{ $break->type === 'lunch' ? 'warning' : 'info' }}">
                                        {{ ucfirst($break->type) }}
                                    </span>
                                </td>
                                <td>{{ $break->start_time->format('M d, Y H:i') }}</td>
                                <td>{{ $break->end_time ? $break->end_time->format('M d, Y H:i') : 'Ongoing' }}</td>
                                <td>
                                    @if($break->duration_minutes)
                                        {{ floor($break->duration_minutes / 60) }}h {{ $break->duration_minutes % 60 }}m
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $break->timeSession->start_time->format('M d, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $breaks->links() }}
            </div>
        @else
            <p class="text-muted text-center">No break records found</p>
        @endif
    </div>
</div>
@endsection