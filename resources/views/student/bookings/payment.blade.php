<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment | UK Drive School Portal</title>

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
            max-width: 850px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .payment-card {
            background: white;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 3px 15px rgba(0,0,0,.06);
            margin-bottom: 20px;
        }

        .amount {
            font-size: 2rem;
            font-weight: 700;
            color: #172554;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-value {
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .reference {
            background: #eef2ff;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.15rem;
            font-weight: 700;
            text-align: center;
        }

        @media(max-width: 576px) {
            .payment-card {
                padding: 20px;
            }

            .detail-row {
                flex-direction: column;
                gap: 4px;
            }

            .detail-value {
                text-align: left;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="container-fluid">
        <strong>
            <i class="bi bi-car-front-fill me-2"></i>
            UK Drive School Portal
        </strong>
    </div>
</header>

<main class="main-container">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-4">
        <h3><i class="bi bi-credit-card me-2"></i> Complete Your Payment</h3>
        <p class="text-muted">
            Follow the available payment instructions below.
        </p>
    </div>

    <div class="payment-card text-center">
        <p class="text-muted mb-1">Total Amount Due</p>

        <div class="amount">
            {{ $booking->currency }}
            {{ number_format((float) $booking->total_amount, 2) }}
        </div>

        <p class="text-muted mt-2 mb-0">
            Booking #{{ $booking->id }}
        </p>
    </div>

    @if($onlinePaymentAvailable)
        <div class="payment-card">
            <h5><i class="bi bi-credit-card-2-front me-2"></i> Online Payment</h5>
            <div class="alert alert-info mb-0">
                Online payment is not yet available. Please use another
                available payment method.
            </div>
        </div>
    @endif

    @if($manualPaymentAvailable)

        <div class="payment-card">

            <h5 class="mb-3">
                <i class="bi bi-bank me-2"></i> Bank Transfer Details
            </h5>

            <div class="detail-row">
                <span class="text-muted">Bank Name</span>
                <span class="detail-value">{{ $settings->bank_name }}</span>
            </div>

            <div class="detail-row">
                <span class="text-muted">Account Name</span>
                <span class="detail-value">{{ $settings->account_name }}</span>
            </div>

            <div class="detail-row">
                <span class="text-muted">Account Number</span>
                <span class="detail-value">{{ $settings->account_number }}</span>
            </div>

            @if($settings->sort_code)
                <div class="detail-row">
                    <span class="text-muted">Sort Code</span>
                    <span class="detail-value">{{ $settings->sort_code }}</span>
                </div>
            @endif

            <div class="detail-row">
                <span class="text-muted">Payment Amount</span>
                <span class="detail-value">
                    {{ $booking->currency }}
                    {{ number_format((float) $booking->total_amount, 2) }}
                </span>
            </div>

        </div>

        <div class="payment-card">

            <h5 class="mb-3">
                <i class="bi bi-receipt me-2"></i> Payment Reference
            </h5>

            <p class="text-muted">
                Use this booking reference when making your bank transfer.
            </p>

            <div class="reference">
                BOOKING-{{ $booking->id }}
            </div>

            <button
                type="button"
                class="btn btn-outline-primary btn-sm w-100 mt-3"
                onclick="copyReference()">
                <i class="bi bi-clipboard me-1"></i> Copy Reference
            </button>

        </div>

        @if($settings->payment_instructions)
            <div class="payment-card">
                <h5>Additional Instructions</h5>
                <p class="mb-0" style="white-space: pre-line;">{{ $settings->payment_instructions }}</p>
            </div>
        @endif

        <div class="payment-card">

            <h5 class="mb-3">
                <i class="bi bi-whatsapp text-success me-2"></i>
                Submit Your Payment Receipt
            </h5>

            <p>
                After making your transfer, send your payment receipt to the
                school through WhatsApp. Include your booking reference.
            </p>

            @php
                $whatsappNumber = preg_replace('/\D/', '', $settings->whatsapp_number);

                $whatsappMessage = "Hello, I have made payment for my driving lesson booking.\n"
                    . "Booking Reference: BOOKING-" . $booking->id . "\n"
                    . "Amount: " . $booking->currency . " "
                    . number_format((float) $booking->total_amount, 2)
                    . "\nPlease find my payment receipt attached.";
            @endphp

            <a
                href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($whatsappMessage) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="btn btn-success btn-lg w-100">
                <i class="bi bi-whatsapp me-2"></i>
                Send Receipt via WhatsApp
            </a>

            <div class="alert alert-warning mt-3 mb-0">
                <strong>Important:</strong>
                Sending a receipt does not automatically confirm payment.
                Your booking will only be confirmed after the school
                administrator verifies and approves your payment.
            </div>

        </div>

    @endif

    <div class="text-center mb-4">
        <a href="{{ route('student.bookings.show', $booking) }}"
           class="btn btn-outline-secondary">
            View Booking Details
        </a>
    </div>

</main>

<script>
    function copyReference() {
        navigator.clipboard.writeText('BOOKING-{{ $booking->id }}')
            .then(() => alert('Booking reference copied.'));
    }
</script>

</body>
</html>
