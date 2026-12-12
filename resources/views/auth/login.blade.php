
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | UK Drive School</title>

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

        .login-card {
            width: 100%;
            max-width: 460px;
            background: white;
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

        .btn-login {
            background: #102b50;
            color: white;
            padding: 13px;
            font-weight: 700;
            border: none;
            width: 100%;
            border-radius: 7px;
        }

        .btn-login:hover {
            background: #f4a62a;
            color: #102b50;
        }

        .register-link {
            color: #102b50;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="brand">UK DRIVE <span>SCHOOL</span></div>

    <p class="subtitle">Welcome back! Sign in to your account.</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input
                type="email"
                name="email"
                class="form-control"
                value="{{ old('email') }}"
                placeholder="Enter your email address"
                required
                autocomplete="email"
                autofocus
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >
        </div>

        <div class="mb-4">
            <label class="d-flex align-items-center gap-2">
                <input type="checkbox" name="remember" value="1">
                <span>Remember me</span>
            </label>
        </div>

        <button type="submit" class="btn-login">
            Sign In
        </button>
    </form>

    <div class="text-end mb-3">
        <a href="{{ route('password.request') }}" class="text-decoration-none">
            Forgot Password?
        </a>
    </div>

    <p class="text-center mt-4 mb-2">
        Don't have an account?
        <a href="{{ route('register') }}" class="register-link">Register here</a>
    </p>

    <p class="text-center mb-0">
        <a href="/" class="text-muted text-decoration-none">
            ← Back to Homepage
        </a>
    </p>

</div>

</body>
</html>
