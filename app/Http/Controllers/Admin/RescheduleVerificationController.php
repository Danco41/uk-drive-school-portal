<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Models\RescheduleRequest;
use App\Models\User;
use App\Notifications\BookingUpdateNotification;
use App\Services\InstructorAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RescheduleVerificationController extends Controller
{
    /**
     * Display rescheduling requests.
     */
    public function index(Request $request): View
    {
        $allowedStatuses = [
            'awaiting_payment',
            'payment_pending',
            'paid_pending_approval',
            'approved',
            'rejected',
            'payment_rejected',
        ];

        $validated = $request->validate([
            'status' => [
                'nullable',
                'string',
                'in:' . implode(',', $allowedStatuses),
            ],
        ]);

        $query = RescheduleRequest::query()
            ->with([
                'student',
                'session.booking',
                'session.lessonType',
                'originalInstructor',
                'paymentVerifiedBy',
                'decidedBy',
            ])
            ->latest('created_at');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $reschedules = $query->paginate(15)->withQueryString();

        return view('admin.reschedules.index', compact(
            'reschedules',
            'allowedStatuses'
        ));
    }

    /**
     * Display an individual rescheduling request.
     */
    public function show(RescheduleRequest $reschedule): View
    {
        $reschedule->load([
            'student',
            'session.booking',
            'session.lessonType',
            'session.instructor',
            'originalInstructor',
            'feeBand',
            'paymentVerifiedBy',
            'decidedBy',
        ]);

        return view('admin.reschedules.show', compact(
            'reschedule'
        ));
    }

    /**
     * Verify receipt of a manual bank transfer.
     *
     * The student's generated payment reference is preserved.
     */
    public function verifyPayment(
        Request $request,
        RescheduleRequest $reschedule
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_confirmed' => [
                'required',
                'accepted',
            ],
        ]);

        $result = DB::transaction(function () use ($reschedule, $request) {
            $lockedRequest = RescheduleRequest::query()
                ->whereKey($reschedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedRequest->status, [
                'awaiting_payment',
                'payment_pending',
            ], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This rescheduling request has already received a payment decision.',
                ]);
            }

            if ($lockedRequest->payment_verified_at) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been verified.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'paid_pending_approval',
                'payment_method' => 'manual_bank_transfer',
                'payment_provider' => 'manual',
                'payment_verified_at' => now(),
                'payment_verified_by' => $request->user()->id,
                'payment_rejection_reason' => null,
            ]);

            return [
                'request' => $lockedRequest->fresh([
                    'student',
                    'session.booking',
                ]),
            ];
        }, 3);

        $verified = $result['request'];

        $verified->student?->notify(
            new BookingUpdateNotification(
                'Rescheduling Payment Verified',
                'Your payment for rescheduling request RESCHEDULE-' .
                $verified->id .
                ' has been verified. Your proposed lesson schedule is awaiting final school approval. Your original lesson schedule remains unchanged until approval.',
                'reschedule',
                $verified->session?->booking_id
            )
        );

        return redirect()
            ->route('admin.reschedules.show', $reschedule)
            ->with(
                'success',
                'Payment verified successfully. The request is now awaiting final approval.'
            );
    }

    /**
     * Reject a rescheduling payment.
     */
    public function rejectPayment(
        Request $request,
        RescheduleRequest $reschedule
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use (
            $reschedule,
            $validated
        ) {
            $lockedRequest = RescheduleRequest::query()
                ->whereKey($reschedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedRequest->status, [
                'awaiting_payment',
                'payment_pending',
            ], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This request has already received a payment decision.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'payment_rejected',
                'payment_rejection_reason' => $validated['reason'],
                'payment_verified_at' => null,
                'payment_verified_by' => null,
            ]);

            return $lockedRequest->fresh([
                'student',
                'session.booking',
            ]);
        }, 3);

        $result->student?->notify(
            new BookingUpdateNotification(
                'Rescheduling Payment Not Approved',
                'Your payment for rescheduling request RESCHEDULE-' .
                $result->id .
                ' was not approved. Reason: ' .
                $validated['reason'] .
                ' Please contact the school for assistance. Your original lesson schedule has not been changed.',
                'reschedule',
                $result->session?->booking_id
            )
        );

        return redirect()
            ->route('admin.reschedules.show', $reschedule)
            ->with(
                'success',
                'Payment rejected. The student has been notified.'
            );
    }

    /**
     * Approve a paid rescheduling request and apply the new schedule.
     */
    public function approve(
        Request $request,
        RescheduleRequest $reschedule,
        InstructorAvailabilityService $availability
    ): RedirectResponse {
        $validated = $request->validate([
            'decision_reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use (
            $reschedule,
            $request,
            $validated,
            $availability
        ) {
            $lockedRequest = RescheduleRequest::query()
                ->whereKey($reschedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'paid_pending_approval') {
                throw ValidationException::withMessages([
                    'reschedule' => 'Only requests with verified payments can be approved.',
                ]);
            }

            if (! $lockedRequest->payment_verified_at) {
                throw ValidationException::withMessages([
                    'reschedule' => 'Payment verification is required before approval.',
                ]);
            }

            $session = BookingSession::query()
                ->whereKey($lockedRequest->booking_session_id)
                ->lockForUpdate()
                ->firstOrFail();

            $session->load('booking');

            if (! $session->booking ||
                $session->booking->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'reschedule' => 'The original booking is no longer in a paid state.',
                ]);
            }

            // Prevent applying a request against a lesson that has
            // been changed since the request was submitted.
            if (
                ! $session->starts_at->equalTo(
                    $lockedRequest->old_starts_at
                ) ||
                ! $session->ends_at->equalTo(
                    $lockedRequest->old_ends_at
                )
            ) {
                throw ValidationException::withMessages([
                    'reschedule' => 'The original lesson schedule has changed since this request was submitted. Review the request before proceeding.',
                ]);
            }

            if ($session->starts_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'reschedule' => 'The original lesson has already started or passed.',
                ]);
            }

            $newStartsAt = Carbon::parse(
                $lockedRequest->new_starts_at
            );

            $newEndsAt = Carbon::parse(
                $lockedRequest->new_ends_at
            );

            if (
                $newStartsAt->lessThanOrEqualTo(now()) ||
                $newEndsAt->lessThanOrEqualTo($newStartsAt) ||
                ! $newStartsAt->isSameDay($newEndsAt)
            ) {
                throw ValidationException::withMessages([
                    'reschedule' => 'The proposed lesson schedule is no longer valid.',
                ]);
            }

            // Do not silently change the original instructor.
            if (
                $session->instructor_id !==
                $lockedRequest->original_instructor_id
            ) {
                throw ValidationException::withMessages([
                    'reschedule' => 'The original instructor assignment has changed. Review the request before proceeding.',
                ]);
            }

            $instructor = null;

            if ($session->instructor_id) {
                $instructor = User::query()
                    ->whereKey($session->instructor_id)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $instructor ||
                    $instructor->role !== 'instructor' ||
                    ! $instructor->is_active
                ) {
                    throw ValidationException::withMessages([
                        'reschedule' => 'The original instructor is no longer active.',
                    ]);
                }

                if (! $availability->isAvailable(
                    $instructor,
                    $newStartsAt,
                    $newEndsAt,
                    $session->id
                )) {
                    throw ValidationException::withMessages([
                        'reschedule' => 'The original instructor is no longer available for the proposed schedule. The request cannot be approved.',
                    ]);
                }
            }

            // Only the schedule changes. The original instructor
            // and other lesson details are preserved.
            $session->update([
                'starts_at' => $newStartsAt,
                'ends_at' => $newEndsAt,
            ]);

            $lockedRequest->update([
                'status' => 'approved',
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_reason' => $validated['decision_reason'] ?? null,
            ]);

            return [
                'request' => $lockedRequest->fresh([
                    'student',
                    'session.booking',
                    'session.lessonType',
                    'session.instructor',
                ]),
                'instructor' => $instructor,
            ];
        }, 3);

        $approved = $result['request'];

        $lessonName = $approved->session?->lessonType?->name
            ?? 'lesson';

        $approved->student?->notify(
            new BookingUpdateNotification(
                'Lesson Rescheduling Approved',
                'Your rescheduling request RESCHEDULE-' .
                $approved->id .
                ' has been approved. Your ' . $lessonName .
                ' is now scheduled for ' .
                $approved->new_starts_at->format('d M Y, h:i A') .
                '.',
                'reschedule',
                $approved->session?->booking_id
            )
        );

        $result['instructor']?->notify(
            new BookingUpdateNotification(
                'Lesson Schedule Updated',
                'The schedule for your assigned ' . $lessonName .
                ' under BOOKING-' .
                $approved->session?->booking_id .
                ' has been changed to ' .
                $approved->new_starts_at->format('d M Y, h:i A') .
                '.',
                'reschedule',
                $approved->session?->booking_id
            )
        );

        return redirect()
            ->route('admin.reschedules.show', $reschedule)
            ->with(
                'success',
                'Rescheduling request approved. The lesson schedule has been updated and the relevant parties have been notified.'
            );
    }

    /**
     * Reject a rescheduling request after payment verification.
     */
    public function reject(
        Request $request,
        RescheduleRequest $reschedule
    ): RedirectResponse {
        $validated = $request->validate([
            'decision_reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use (
            $reschedule,
            $request,
            $validated
        ) {
            $lockedRequest = RescheduleRequest::query()
                ->whereKey($reschedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'paid_pending_approval') {
                throw ValidationException::withMessages([
                    'reschedule' => 'Only requests with verified payments can receive a final rejection decision.',
                ]);
            }

            if (! $lockedRequest->payment_verified_at) {
                throw ValidationException::withMessages([
                    'reschedule' => 'Payment verification is required before a final decision.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_reason' => $validated['decision_reason'],
            ]);

            return $lockedRequest->fresh([
                'student',
                'session.booking',
            ]);
        }, 3);

        $result->student?->notify(
            new BookingUpdateNotification(
                'Rescheduling Request Rejected',
                'Your rescheduling request RESCHEDULE-' .
                $result->id .
                ' was not approved. Reason: ' .
                $validated['decision_reason'] .
                ' Your original lesson schedule remains unchanged. Please contact the school for assistance regarding your payment.',
                'reschedule',
                $result->session?->booking_id
            )
        );

        return redirect()
            ->route('admin.reschedules.show', $reschedule)
            ->with(
                'success',
                'Rescheduling request rejected. The original lesson remains unchanged and the student has been notified.'
            );
    }
}
