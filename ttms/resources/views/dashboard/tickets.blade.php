@extends('layouts.app')

@section('title', 'Ticket Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Ticket Management</h1>
            @if(auth()->user()->role !== 'employee')
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTicketModal">
                    <i class="fas fa-plus"></i> Create Ticket
                </button>
            @endif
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
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="done" {{ request('status') === 'done' ? 'selected' : '' }}>Done</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="type" class="form-label">Type</label>
                <select name="type" id="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="develop" {{ request('type') === 'develop' ? 'selected' : '' }}>Develop</option>
                    <option value="bug" {{ request('type') === 'bug' ? 'selected' : '' }}>Bug</option>
                    <option value="enhancement" {{ request('type') === 'enhancement' ? 'selected' : '' }}>Enhancement</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="priority" class="form-label">Priority</label>
                <select name="priority" id="priority" class="form-select">
                    <option value="">All Priority</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                </select>
            </div>
            @if(auth()->user()->role !== 'employee')
            <div class="col-md-3">
                <label for="assigned_to" class="form-label">Assigned To</label>
                <select name="assigned_to" id="assigned_to" class="form-select">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('assigned_to') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Filter</button>
                <a href="{{ route('tickets') }}" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Tickets Table -->
<div class="card">
    <div class="card-header">
        <h5>Tickets</h5>
    </div>
    <div class="card-body">
        @if($tickets->count() > 0)
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Assigned To</th>
                            <th>Due Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                            <tr>
                                <td>{{ $ticket->id }}</td>
                                <td>
                                    <strong>{{ $ticket->title }}</strong>
                                    <br><small class="text-muted">{{ Str::limit($ticket->description, 50) }}</small>
                                </td>
                                <td>{{ ucfirst($ticket->type) }}</td>
                                <td>
                                    <span class="badge bg-{{ $ticket->status === 'done' ? 'success' : ($ticket->status === 'in_progress' ? 'primary' : 'secondary') }}">
                                        {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $ticket->priority === 'high' ? 'danger' : ($ticket->priority === 'medium' ? 'warning' : 'info') }}">
                                        {{ ucfirst($ticket->priority) }}
                                    </span>
                                </td>
                                <td>{{ $ticket->assignedUser->name ?? 'Unassigned' }}</td>
                                <td>{{ $ticket->due_date ? $ticket->due_date->format('M d, Y') : '-' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewTicket({{ $ticket->id }})">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    @if(auth()->user()->role !== 'employee')
                                        <button class="btn btn-sm btn-outline-secondary" onclick="editTicket({{ $ticket->id }})">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $tickets->links() }}
            </div>
        @else
            <p class="text-muted text-center">No tickets found</p>
        @endif
    </div>
</div>

<!-- Create Ticket Modal -->
@if(auth()->user()->role !== 'employee')
<div class="modal fade" id="createTicketModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('tickets.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                     <div class="mb-3">
                         <label for="description" class="form-label">Description</label>
                         <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                     </div>
                     <div class="row">
                         <div class="col-md-6">
                             <label for="project_id" class="form-label">Project</label>
                             <select class="form-select" id="project_id" name="project_id">
                                 <option value="">No Project</option>
                                 @foreach($projects as $project)
                                     <option value="{{ $project->id }}">{{ $project->name }}</option>
                                 @endforeach
                             </select>
                         </div>
                         <div class="col-md-6">
                             <label for="type" class="form-label">Type</label>
                             <select class="form-select" id="type" name="type" required>
                                 <option value="develop" selected>Develop</option>
                                 <option value="bug">Bug</option>
                                 <option value="enhancement">Enhancement</option>
                             </select>
                         </div>
                     </div>
                     <div class="row">
                         <div class="col-md-6">
                             <label for="priority" class="form-label">Priority</label>
                             <select class="form-select" id="priority" name="priority" required>
                                 <option value="low">Low</option>
                                 <option value="medium" selected>Medium</option>
                                 <option value="high">High</option>
                             </select>
                         </div>
                        <div class="col-md-6">
                            <label for="assigned_to" class="form-label">Assign To</label>
                            <select class="form-select" id="assigned_to" name="assigned_to">
                                <option value="">Unassigned</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="due_date" class="form-label">Due Date</label>
                        <input type="date" class="form-control" id="due_date" name="due_date">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
function viewTicket(ticketId) {
    // Implement view ticket functionality
    window.location.href = `/ticket/${ticketId}`;
}

function editTicket(ticketId) {
    // Implement edit ticket functionality
    window.location.href = `/ticket/${ticketId}/edit`;
}
</script>
@endpush
@endsection