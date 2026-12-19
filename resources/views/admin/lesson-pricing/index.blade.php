<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lesson Pricing & Loyalty | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            color: #243247;
        }

        .pricing-card {
            max-width: 850px;
            margin: 45px auto;
            border: 0;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,.06);
        }

        .page-heading {
            background: #142b49;
            color: white;
            padding: 25px;
            border-radius: 14px 14px 0 0;
        }

        .form-label {
            font-weight: 600;
        }

        .price-display {
            font-size: 30px;
            font-weight: 700;
            color: #142b49;
        }

        .info-panel {
            background: #eef4fb;
            border-left: 4px solid #2875c7;
            padding: 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>
<div class="container">

    <div class="card pricing-card">
        <div class="page-heading">
            <h3 class="mb-1">Lesson Pricing & Loyalty Settings</h3>
            <p class="mb-0">Manage the two-hour lesson price and student loyalty discount.</p>
        </div>

        <div class="card-body p-4 p-md-5">

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>Please correct the following:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-4">
                <label class="form-label">Current Two-Hour Lesson Price</label>
                <div class="price-display">
                    £{{ number_format((float) $settings->two_hour_price_gbp, 2) }}
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Current Loyalty Discount</label>
                <div class="price-display">
                    {{ number_format((float) $settings->loyalty_discount_percent, 2) }}%
                </div>
            </div>

            <div class="info-panel mb-4">
                <strong>How the loyalty discount works</strong>
                <ul class="mb-0 mt-2">
                    <li>The first four paid two-hour lessons attract the full price.</li>
                    <li>From the fifth paid lesson onward, the configured discount applies.</li>
                    <li>Unpaid and expired reservations do not earn loyalty progress.</li>
                    <li>Each new booking keeps its own price snapshot.</li>
                </ul>
            </div>

            @if(auth()->user()->role === 'super_admin')

                <hr class="my-4">

                <h5 class="mb-3">Update Pricing Settings</h5>

                <form method="POST" action="{{ route('admin.lesson-pricing.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="two_hour_price_gbp" class="form-label">
                            Two-Hour Lesson Price (£)
                        </label>

                        <input
                            type="number"
                            name="two_hour_price_gbp"
                            id="two_hour_price_gbp"
                            class="form-control form-control-lg"
                            min="0.01"
                            max="100000"
                            step="0.01"
                            value="{{ old('two_hour_price_gbp', $settings->two_hour_price_gbp) }}"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="loyalty_discount_percent" class="form-label">
                            Loyalty Discount (%)
                        </label>

                        <input
                            type="number"
                            name="loyalty_discount_percent"
                            id="loyalty_discount_percent"
                            class="form-control form-control-lg"
                            min="0"
                            max="100"
                            step="0.01"
                            value="{{ old('loyalty_discount_percent', $settings->loyalty_discount_percent) }}"
                            required
                        >

                        <small class="text-muted">
                            This discount applies from the student's fifth qualifying paid lesson.
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        Save Pricing Settings
                    </button>
                </form>

            @else

                <div class="alert alert-info mb-0">
                    You can view the current pricing settings, but only the Super Admin can change them.
                </div>

            @endif

            <div class="mt-4">
                <a href="{{ url('/admin/dashboard') }}" class="btn btn-outline-secondary">
                    Back to Dashboard
                </a>
            </div>

        </div>
    </div>

</div>
</body>
</html>
