<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\FlightAssignment;
use App\Models\FlightQuotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;
use Throwable;

class FlightDeliveryService
{
    public function customer(FlightQuotation $quotation, string $subject, string $message, string $key): void
    {
        $this->enqueue($quotation, $quotation->email, 'customer', $subject, $message, $key);
    }

    public function operator(FlightQuotation $quotation, FlightAssignment $assignment, string $subject, string $message, string $key): void
    {
        $this->enqueue($quotation, $assignment->operator->email, 'operator', $subject, $message, $key, $assignment->id);
    }

    public function administrators(FlightQuotation $quotation, string $subject, string $message, string $key): void
    {
        $recipients = User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', [UserRole::Admin->value, UserRole::SuperAdmin->value]))->pluck('email')->all();
        if (config('services.brokerage.admin_email')) {
            $recipients[] = config('services.brokerage.admin_email');
        }
        foreach (array_unique($recipients) as $email) {
            $this->enqueue($quotation, $email, 'admin', $subject, $message, $key);
        }
    }

    private function enqueue(FlightQuotation $quotation, string $recipient, string $audience, string $subject, string $message, string $key, ?int $assignmentId = null): void
    {
        DB::table('flight_deliveries')->insertOrIgnore(['flight_quotation_id' => $quotation->id, 'flight_assignment_id' => $assignmentId, 'recipient' => $recipient, 'audience' => $audience, 'subject' => $subject, 'message' => $message, 'deduplication_key' => hash('sha256', $quotation->id.'|'.$recipient.'|'.$key), 'available_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @return array{quotation:FlightQuotation,delivery:stdClass,link:string} */
    public function viewData(stdClass $delivery): array
    {
        $quotation = FlightQuotation::query()->with('service', 'revisions.aircraft.type', 'approvedRevision.assignment.operator', 'booking', 'payment')->findOrFail($delivery->flight_quotation_id);
        $assignment = $delivery->flight_assignment_id ? FlightAssignment::query()->findOrFail($delivery->flight_assignment_id) : null;
        $link = match ($delivery->audience) {
            'operator' => $assignment->reviewUrl(),
            'admin' => route('admin.flights.show', $quotation),
            default => $quotation->customerUrl(),
        };

        return compact('quotation', 'delivery', 'link');
    }

    public function deliverPending(int $limit = 50): int
    {
        $ids = DB::table('flight_deliveries')->whereNull('sent_at')->where('available_at', '<=', now())->where(function ($query): void {
            $query->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10));
        })->orderBy('id')->limit($limit)->pluck('id');
        $sent = 0;
        foreach ($ids as $id) {
            $claimed = DB::table('flight_deliveries')->where('id', $id)->whereNull('sent_at')->where(function ($query): void {
                $query->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10));
            })->update(['claimed_at' => now(), 'attempts' => DB::raw('attempts + 1')]);
            if (! $claimed) {
                continue;
            }
            $delivery = DB::table('flight_deliveries')->find($id);
            try {
                Mail::send('public.flights.email', $this->viewData($delivery), function ($mail) use ($delivery): void {
                    $mail->to($delivery->recipient)->subject($delivery->subject);
                });
                DB::table('flight_deliveries')->where('id', $id)->update(['sent_at' => now(), 'claimed_at' => null, 'last_error' => null, 'updated_at' => now()]);
                $sent++;
            } catch (Throwable $exception) {
                DB::table('flight_deliveries')->where('id', $id)->update(['claimed_at' => null, 'last_error' => mb_substr($exception->getMessage(), 0, 2000), 'available_at' => now()->addSeconds(min(86400, 60 * (2 ** min(10, $delivery->attempts)))), 'updated_at' => now()]);
                report($exception);
            }
        }

        return $sent;
    }
}
