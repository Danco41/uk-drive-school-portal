
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f2f5f9;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .register-card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            padding: 40px;
            border-radius: 14px;
            box-shadow: 0 12px 40px rgba(0,0,0,.08);
        }

        .brand {
            color: #102b50;
            font-size: 25px;
            font-weight: 800;
            text-align: center;
        }

        .brand span {
            color: #f4a62a;
        }

        .subtitle {
            color: #6b7280;
            text-align: center;
            margin: 10px 0 30px;
        }

        .form-label {
            font-weight: 600;
            color: #26364d;
        }

        .form-control {
            padding: 12px;
            border-radius: 7px;
        }

        .btn-register {
            background: #102b50;
            color: white;
            padding: 13px;
            font-weight: 700;
            border: none;
            width: 100%;
            border-radius: 7px;
        }

        .btn-register:hover {
            background: #f4a62a;
            color: #102b50;
        }

        .login-link {
            color: #102b50;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="register-card">

    <div class="brand">UK DRIVE <span>SCHOOL</span></div>

    <p class="subtitle">Create your student account and start your driving journey.</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register.submit') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input
                type="text"
                name="name"
                class="form-control"
                value="{{ old('name') }}"
                placeholder="Enter your full name"
                required
                autocomplete="name"
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input
                type="email"
                name="email"
                class="form-control"
                value="{{ old('email') }}"
                placeholder="Enter your email"
                required
                autocomplete="email"
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input
                type="tel"
                name="phone"
                class="form-control"
                value="{{ old('phone') }}"
                placeholder="Enter your phone number"
                required
                autocomplete="tel"
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Minimum 8 characters"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input
                type="password"
                name="password_confirmation"
                class="form-control"
                placeholder="Re-enter your password"
                required
                autocomplete="new-password"
            >
        </div>

        <button type="submit" class="btn-register">
            Create Student Account
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        Already registered?
        <a href="{{ route('login') }}" class="login-link">Sign in</a>
    </p>

    <p class="text-center mt-3 mb-0">
        <a href="/" class="text-muted text-decoration-none">
            ← Back to Homepage
        </a>
    </p>

</div>

</body>
</html>
