<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescheduling Fee Payment | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f4f7fb; color:#243447; font-family:Arial,sans-serif; }
        .topbar { background:#102a43; color:white; padding:20px 0; }
        .panel { background:white; border-radius:12px; padding:25px; box-shadow:0 3px 15px rgba(0,0,0,.05); }
        .muted { color:#718096; }
        .reference { background:#eef6ff; border:1px dashed #1769aa; padding:15px; border-radius:8px; word-break:break-word; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container">
        <h4 class="mb-1">UK Drive School</h4>
        <small>Rescheduling Fee Payment</small>
    </div>
</header>

<main class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Complete Your Rescheduling Payment</h2>
        <p class="muted">Use the bank details below to pay your rescheduling fee.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="panel mb-4">
        <h5 class="fw-bold mb-3">Payment Summary</h5>

        <div class="row g-3">
            <div class="col-md-6">
                <small class="muted d-block">Rescheduling Request</small>
                <strong>#{{ $reschedule->id }}</strong>
            </div>
            <div class="col-md-6">
                <small class="muted d-block">Original Booking</small>
                <strong>#{{ $reschedule->session->booking_id }}</strong>
            </div>
            <div class="col-md-6">
                <small class="muted d-block">Original Lesson Date</small>
                <strong>{{ $reschedule->old_starts_at->format('d F Y, h:i A') }}</strong>
            </div>
            <div class="col-md-6">
                <small class="muted d-block">Requested New Date</small>
                <strong>{{ $reschedule->new_starts_at->format('d F Y, h:i A') }}</strong>
            </div>
            <div class="col-md-6">
                <small class="muted d-block">Fee Percentage</small>
                <strong>{{ number_format((float)$reschedule->fee_percentage, 2) }}%</strong>
            </div>
            <div class="col-md-6">
                <small class="muted d-block">Amount to Pay</small>
                <strong class="text-primary fs-4">
                    {{ $reschedule->currency }}
                    {{ number_format((float)$reschedule->fee_amount, 2) }}
                </strong>
            </div>
        </div>
    </div>

    <div class="panel mb-4">
        <h5 class="fw-bold mb-3">Bank Transfer Details</h5>

        <div class="mb-3">
            <small class="muted d-block">Bank Name</small>
            <strong>{{ $settings->bank_name }}</strong>
        </div>

        <div class="mb-3">
            <small class="muted d-block">Account Name</small>
            <strong>{{ $settings->account_name }}</strong>
        </div>

        <div class="mb-3">
            <small class="muted d-block">Account Number</small>
            <strong>{{ $settings->account_number }}</strong>
        </div>

        @if($settings->sort_code)
            <div class="mb-3">
                <small class="muted d-block">Sort Code</small>
                <strong>{{ $settings->sort_code }}</strong>
            </div>
        @endif

        <div class="mb-4">
            <small class="muted d-block">Exact Amount to Transfer</small>
            <strong class="fs-4">
                {{ $reschedule->currency }}
                {{ number_format((float)$reschedule->fee_amount, 2) }}
            </strong>
        </div>

        <label class="form-label fw-semibold">Payment Reference</label>

        <div class="reference d-flex justify-content-between align-items-center gap-2">
            <strong id="paymentReference">{{ $reschedule->payment_reference }}</strong>
            <button type="button" class="btn btn-sm btn-outline-primary"
                    onclick="copyReference()">
                Copy
            </button>
        </div>

        <div class="alert alert-info mt-4 mb-0">
            <strong>Important:</strong>
            Use the exact payment reference when making your transfer.
            This payment is separate from your original booking payment.
        </div>
    </div>

    @if($settings->payment_instructions)
        <div class="panel mb-4">
            <h5 class="fw-bold mb-3">Additional Payment Instructions</h5>
            <p class="mb-0">{!! nl2br(e($settings->payment_instructions)) !!}</p>
        </div>
    @endif

    <div class="panel">
        <h5 class="fw-bold mb-3">Submit Your Transfer Receipt</h5>

        <p class="muted">
            After transferring the money, send your payment receipt to the
            school's WhatsApp number for reference.
        </p>

        @php
            $message = 'Hello, I have made payment for my lesson rescheduling fee.'
                . "\nReference: " . $reschedule->payment_reference
                . "\nAmount: " . $reschedule->currency . ' '
                . number_format((float)$reschedule->fee_amount, 2)
                . "\nRescheduling Request: #" . $reschedule->id;
        @endphp

        <a href="https://wa.me/{{ preg_replace('/\D/', '', $settings->whatsapp_number) }}?text={{ urlencode($message) }}"
           target="_blank"
           rel="noopener"
           class="btn btn-success">
            Send Receipt via WhatsApp
        </a>

        <div class="alert alert-warning mt-4 mb-0">
            Sending a WhatsApp receipt does not automatically confirm payment.
            The school administrator must verify your transfer through the
            school portal before your rescheduling request can be approved.
            Your original lesson remains unchanged until final approval.
        </div>
    </div>

    <div class="mt-4">
        <a href="{{ route('student.bookings.show', $reschedule->session->booking_id) }}"
           class="btn btn-outline-primary">
            Return to Booking Details
        </a>
    </div>

</main>

<footer class="text-center py-4 muted">
    © {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

<script>
function copyReference() {
    const reference = document.getElementById('paymentReference').innerText;

    navigator.clipboard.writeText(reference)
        .then(() => alert('Payment reference copied successfully.'))
        .catch(() => alert('Unable to copy. Please copy the reference manually.'));
}
</script>

</body>
</html>
