@extends('layouts.app')

@section('title', 'Project Overview')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Project Overview</h1>
            @if(auth()->user()->role === 'admin')
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                    <i class="fas fa-plus"></i> Create Project
                </button>
            @endif
        </div>
    </div>
</div>

<div class="row">
    @foreach($projects as $project)
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">{{ $project->name }}</h5>
                        <span class="badge bg-primary">{{ $project->manager->name ?? 'No Manager' }}</span>
                    </div>
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    <p class="card-text">{{ $project->description }}</p>

                    <div class="row text-center mb-3">
                        <div class="col-4">
                            <h4 class="text-primary">{{ $project->total_tickets }}</h4>
                            <small class="text-muted">Total Tickets</small>
                        </div>
                        <div class="col-4">
                            <h4 class="text-success">{{ $project->completed_tickets }}</h4>
                            <small class="text-muted">Completed</small>
                        </div>
                        <div class="col-4">
                            <h4 class="text-warning">{{ $project->in_progress_tickets }}</h4>
                            <small class="text-muted">In Progress</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Progress</span>
                            <span>{{ $project->total_tickets > 0 ? round(($project->completed_tickets / $project->total_tickets) * 100) : 0 }}%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar"
                                 style="width: {{ $project->total_tickets > 0 ? ($project->completed_tickets / $project->total_tickets) * 100 : 0 }}%"
                                 aria-valuenow="{{ $project->total_tickets > 0 ? ($project->completed_tickets / $project->total_tickets) * 100 : 0 }}"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="row text-center">
                        <div class="col-6">
                            <h6 class="text-info">{{ $project->total_logged_hours }}h</h6>
                            <small class="text-muted">Logged Time</small>
                        </div>
                        <div class="col-6">
                            <h6 class="text-danger">{{ $project->overdue_tickets }}</h6>
                            <small class="text-muted">Overdue</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <small class="text-muted">
                        {{ $project->start_date ? 'Started: ' . $project->start_date->format('M d, Y') : 'Not started' }}
                        @if($project->end_date)
                            - Due: {{ $project->end_date->format('M d, Y') }}
                        @endif
                    </small>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if($projects->isEmpty())
    <div class="text-center mt-5">
        <p class="text-muted">No projects found</p>
    </div>
@endif

<!-- Create Project Modal -->
@if(auth()->user()->role === 'admin')
<div class="modal fade" id="createProjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('projects.create') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Project Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="manager_id" class="form-label">Project Manager</label>
                        <select class="form-select" id="manager_id" name="manager_id" required>
                            @foreach($users ?? [] as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Project</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection