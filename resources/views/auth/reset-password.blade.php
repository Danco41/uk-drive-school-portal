<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f3f6fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
        }

        .reset-card {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
        }

        .brand {
            color: #102a43;
            font-weight: 800;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

<div class="reset-card">

    <div class="text-center mb-4">
        <h3 class="brand">UK DRIVE SCHOOL</h3>
        <h5 class="mt-4">Create a New Password</h5>
        <p class="text-muted">
            Enter your new password below to regain access to your account.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input
                type="email"
                name="email"
                class="form-control"
                value="{{ old('email', $email) }}"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">New Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Enter new password"
                minlength="8"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input
                type="password"
                name="password_confirmation"
                class="form-control"
                placeholder="Confirm new password"
                minlength="8"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary w-100">
            Reset Password
        </button>
    </form>

    <div class="text-center mt-4">
        <a href="{{ route('login') }}" class="text-decoration-none">
            Back to Login
        </a>
    </div>

</div>

</body>
</html>
