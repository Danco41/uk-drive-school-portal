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
        .mode-option {
            border: 1px solid #dee2e6;
            border-radius: 9px;
            padding: 15px;
            height: 100%;
            cursor: pointer;
        }
        .mode-option:has(input:checked) {
            border-color: #0d6efd;
            background: #f0f6ff;
        }
        .mode-option input {
            margin-right: 8px;
        }
        .mode-option label {
            cursor: pointer;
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
        <p class="text-muted">
            Configure how students can pay for bookings and rescheduling fees.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-1"></i>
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

            <h5 class="mb-3">
                <i class="bi bi-sliders me-2"></i>Payment Method Configuration
            </h5>

            <p class="text-muted small">
                Select which payment methods students can use.
            </p>

            @php
                $selectedMode = old('payment_mode', $settings->payment_mode ?? 'manual_only');
            @endphp

            <div class="row g-3 mb-4">

                <div class="col-md-6">
                    <div class="mode-option">
                        <input
                            type="radio"
                            name="payment_mode"
                            id="manual_only"
                            value="manual_only"
                            {{ $selectedMode === 'manual_only' ? 'checked' : '' }}
                        >
                        <label for="manual_only">
                            <i class="bi bi-bank me-1"></i> Manual Bank Transfer Only
                        </label>
                        <div class="form-text mt-2">
                            Students pay directly into the school's bank account.
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="mode-option">
                        <input
                            type="radio"
                            name="payment_mode"
                            id="online_only"
                            value="online_only"
                            {{ $selectedMode === 'online_only' ? 'checked' : '' }}
                        >
                        <label for="online_only">
                            <i class="bi bi-credit-card me-1"></i> Online Payment Only
                        </label>
                        <div class="form-text mt-2">
                            Students pay through an integrated online payment gateway.
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="mode-option">
                        <input
                            type="radio"
                            name="payment_mode"
                            id="both"
                            value="both"
                            {{ $selectedMode === 'both' ? 'checked' : '' }}
                        >
                        <label for="both">
                            <i class="bi bi-arrow-left-right me-1"></i> Both Payment Methods
                        </label>
                        <div class="form-text mt-2">
                            Students can choose bank transfer or online payment.
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="mode-option">
                        <input
                            type="radio"
                            name="payment_mode"
                            id="disabled"
                            value="disabled"
                            {{ $selectedMode === 'disabled' ? 'checked' : '' }}
                        >
                        <label for="disabled">
                            <i class="bi bi-pause-circle me-1"></i> Disable New Payments
                        </label>
                        <div class="form-text mt-2">
                            Temporarily prevent students from initiating new payments.
                        </div>
                    </div>
                </div>

            </div>

            <div class="alert alert-info small">
                <i class="bi bi-info-circle me-1"></i>
                Online payments will only become available after a payment gateway
                has been configured and verified. Selecting an online mode does
                not activate an unconfigured gateway.
            </div>

            <hr>

            <h5 class="mb-3">
                <i class="bi bi-bank me-2"></i>Bank Account Details
            </h5>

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
                    This switch controls whether manual bank transfer can be offered
                    when the selected payment mode permits it.
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Bank Name</label>
                    <input
                        type="text"
                        name="bank_name"
                        class="form-control"
                        value="{{ old('bank_name', $settings->bank_name) }}"
                        placeholder="Enter bank name"
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Account Name</label>
                    <input
                        type="text"
                        name="account_name"
                        class="form-control"
                        value="{{ old('account_name', $settings->account_name) }}"
                        placeholder="Enter account name"
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Account Number</label>
                    <input
                        type="text"
                        name="account_number"
                        class="form-control"
                        value="{{ old('account_number', $settings->account_number) }}"
                        placeholder="Enter account number"
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Sort Code (Optional)</label>
                    <input
                        type="text"
                        name="sort_code"
                        class="form-control"
                        value="{{ old('sort_code', $settings->sort_code) }}"
                        placeholder="Enter sort code"
                    >
                </div>
            </div>

            <hr>

            <h5 class="mb-3">
                <i class="bi bi-whatsapp me-2"></i>Payment Contact
            </h5>

            <div class="mb-3">
                <label class="form-label">WhatsApp Number</label>
                <input
                    type="text"
                    name="whatsapp_number"
                    class="form-control"
                    value="{{ old('whatsapp_number', $settings->whatsapp_number) }}"
                    placeholder="Include country code, e.g. 447700900000"
                >
                <div class="form-text">
                    Students can use this number to send their bank transfer receipts.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Additional Payment Instructions</label>
                <textarea
                    name="payment_instructions"
                    class="form-control"
                    rows="4"
                    placeholder="Enter instructions for students"
                >{{ old('payment_instructions', $settings->payment_instructions) }}</textarea>
            </div>

            <hr>

            <h5 class="mb-3">
                <i class="bi bi-currency-pound me-2"></i>Currency
            </h5>

            <div class="mb-4">
                <label class="form-label">Payment Currency</label>
                <select name="currency" class="form-select">
                    <option value="GBP" {{ old('currency', $settings->currency) === 'GBP' ? 'selected' : '' }}>
                        GBP - British Pound
                    </option>
                    <option value="NGN" {{ old('currency', $settings->currency) === 'NGN' ? 'selected' : '' }}>
                        NGN - Nigerian Naira
                    </option>
                    <option value="USD" {{ old('currency', $settings->currency) === 'USD' ? 'selected' : '' }}>
                        USD - US Dollar
                    </option>
                    <option value="EUR" {{ old('currency', $settings->currency) === 'EUR' ? 'selected' : '' }}>
                        EUR - Euro
                    </option>
                </select>
                <div class="form-text">
                    The current booking pricing system is configured around GBP.
                    Other currencies must not be activated until pricing and
                    gateway currency support have been verified.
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
