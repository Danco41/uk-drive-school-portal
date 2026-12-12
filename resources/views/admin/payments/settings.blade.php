<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Settings | UK Drive School Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }
        .topbar {
            background: #172554;
            color: white;
            padding: 18px 25px;
        }
        .main-container {
            max-width: 950px;
            margin: 35px auto;
            padding: 0 15px;
        }
        .settings-card {
            background: white;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 3px 15px rgba(0,0,0,.06);
        }
        .form-label {
            font-weight: 600;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <strong><i class="bi bi-car-front-fill me-2"></i> UK Drive School Portal</strong>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
</header>

<main class="main-container">

    <div class="mb-4">
        <h3><i class="bi bi-credit-card me-2"></i> Payment Settings</h3>
        <p class="text-muted">Configure the payment instructions students will see when making payments.</p>
    </div>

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

    <div class="settings-card">

        <form method="POST" action="{{ route('admin.payments.settings.update') }}">
            @csrf
            @method('PUT')

            <div class="form-check form-switch mb-4">
                <input
                    class="form-check-input"
                    type="checkbox"
                    name="manual_bank_transfer_enabled"
                    value="1"
                    id="manual_bank_transfer_enabled"
                    {{ old('manual_bank_transfer_enabled', $settings->manual_bank_transfer_enabled) ? 'checked' : '' }}
                >
                <label class="form-check-label fw-bold" for="manual_bank_transfer_enabled">
                    Enable Manual Bank Transfer
                </label>
                <div class="form-text">
                    Students can access bank transfer instructions when this option is enabled.
                </div>
            </div>

            <hr>

            <h5 class="mb-3">Bank Account Details</h5>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control"
                        value="{{ old('bank_name', $settings->bank_name) }}"
                        placeholder="Enter bank name">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Account Name</label>
                    <input type="text" name="account_name" class="form-control"
                        value="{{ old('account_name', $settings->account_name) }}"
                        placeholder="Enter account name">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="account_number" class="form-control"
                        value="{{ old('account_number', $settings->account_number) }}"
                        placeholder="Enter account number">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Sort Code (Optional)</label>
                    <input type="text" name="sort_code" class="form-control"
                        value="{{ old('sort_code', $settings->sort_code) }}"
                        placeholder="Enter sort code">
                </div>
            </div>

            <hr>

            <h5 class="mb-3">Payment Contact</h5>

            <div class="mb-3">
                <label class="form-label">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" class="form-control"
                    value="{{ old('whatsapp_number', $settings->whatsapp_number) }}"
                    placeholder="Include country code, e.g. 447700900000">
                <div class="form-text">
                    Students will use this number to send their payment receipts.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Additional Payment Instructions</label>
                <textarea name="payment_instructions" class="form-control" rows="4"
                    placeholder="Enter instructions for students">{{ old('payment_instructions', $settings->payment_instructions) }}</textarea>
            </div>

            <hr>

            <h5 class="mb-3">Currency</h5>

            <div class="mb-4">
                <label class="form-label">Payment Currency</label>
                <select name="currency" class="form-select">
                    <option value="GBP" selected>GBP - British Pound</option>
                </select>
                <div class="form-text">
                    GBP is currently used by the booking pricing system.
                </div>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-light border">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Save Payment Settings
                </button>
            </div>

        </form>

    </div>

    <p class="text-muted small mt-3">
        <i class="bi bi-shield-lock me-1"></i>
        Only authorised administrators should configure payment details.
    </p>

</main>

</body>
</html>
