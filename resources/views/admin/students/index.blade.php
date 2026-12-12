<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
        }

        .page-header, .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .table thead th {
            background: #102a43;
            color: white;
            padding: 15px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
        }

        .student-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e7f1fb;
            color: #1769aa;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 9px;
        }

        .btn-primary {
            background: #1769aa;
            border-color: #1769aa;
        }
    </style>
</head>

<body>

<div class="container-fluid px-4 py-4">

    <div class="page-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>
                <h3 class="fw-bold mb-1">Student Management</h3>
                <p class="text-muted mb-0">
                    Register, search and manage driving school students.
                </p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                    Dashboard
                </a>

                <a href="{{ route('admin.students.create') }}" class="btn btn-primary">
                    + Register Student
                </a>
            </div>

        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="table-card">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <h5 class="fw-bold mb-0">Registered Students</h5>

            <form method="GET" action="{{ route('admin.students.index') }}"
                  class="d-flex gap-2">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search name, email or phone..."
                    value="{{ request('search') }}"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                @if(request('search'))
                    <a href="{{ route('admin.students.index') }}"
                       class="btn btn-outline-secondary">
                        Clear
                    </a>
                @endif

            </form>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Email Address</th>
                        <th>Phone Number</th>
                        <th>Date Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($students as $student)

                        <tr>
                            <td>{{ $students->firstItem() + $loop->index }}</td>

                            <td>
                                <span class="student-avatar">
                                    {{ strtoupper(substr($student->name, 0, 1)) }}
                                </span>

                                <strong>{{ $student->name }}</strong>
                            </td>

                            <td>{{ $student->email }}</td>

                            <td>{{ $student->phone ?? 'Not provided' }}</td>

                            <td>{{ $student->created_at->format('d M Y') }}</td>

                            <td>
                                <div class="d-flex gap-2">

                                    <a href="{{ route('admin.students.show', $student->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>

                                    <a href="{{ route('admin.students.edit', $student->id) }}"
                                       class="btn btn-sm btn-outline-secondary">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.students.destroy', $student->id) }}"
                                          onsubmit="return confirm('Are you sure you want to delete this student account?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <h6 class="text-muted">No students found.</h6>
                                <p class="text-muted mb-0">
                                    Register a student or try another search.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-3">
            {{ $students->links('pagination::bootstrap-5') }}
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
