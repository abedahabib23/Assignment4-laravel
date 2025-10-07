@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary">
            <i class="fas fa-tags me-2"></i> All Tags
        </h3>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTagModal">
            <i class="fas fa-plus me-2"></i> New Tag
        </button>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table id="tagsTable" class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr class="text-center">
                        <th>#</th>
                        <th>Name</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tags as $tag)
                        <tr>
                            <td class="text-center">{{ $tag->id }}</td>
                            <td>{{ $tag->name }}</td>
                            <td>{{ $tag->created_at->format('Y-m-d') }}</td>
                            <td class="text-center">
                                <button
                                    class="btn btn-sm btn-warning editTagBtn"
                                    data-id="{{ $tag->id }}"
                                    data-name="{{ $tag->name }}"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editTagModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button
                                    class="btn btn-sm btn-danger deleteTagBtn"
                                    data-id="{{ $tag->id }}"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteTagModal">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createTagModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tags.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Create New Tag</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-3">
                    <label for="tagName" class="form-label">Tag Name</label>
                    <input type="text" name="name" class="form-control" id="tagName" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editTagModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" id="editTagForm">
            @csrf @method('PUT')
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">Edit Tag</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-3">
                    <label class="form-label">Tag Name</label>
                    <input type="text" name="name" id="editTagName" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning" type="submit">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteTagModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" id="deleteTagForm">
            @csrf @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Delete Tag</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Are you sure you want to delete this tag?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" type="submit">Delete</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
    $(function () {
        $('#tagsTable').DataTable();

        // Fill Edit Modal
        $('.editTagBtn').on('click', function () {
            let id = $(this).data('id');
            let name = $(this).data('name');
            $('#editTagName').val(name);
            $('#editTagForm').attr('action', '/tags/' + id);
        });

        // Fill Delete Modal
        $('.deleteTagBtn').on('click', function () {
            let id = $(this).data('id');
            $('#deleteTagForm').attr('action', '/tags/' + id);
        });
    });
</script>
@endpush
@endsection
