<?php

namespace App\Jobs;

use App\Mail\RequestStatusMail;
use App\Models\EmailLog;
use App\Models\UserNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendRequestEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $emailLogId) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        $claimed = EmailLog::whereKey($this->emailLogId)
            ->whereIn('status', [EmailLog::PENDING, EmailLog::FAILED])
            ->update(['status' => EmailLog::SENDING]);

        if (! $claimed) {
            return;
        }

        $log = EmailLog::with('request')->findOrFail($this->emailLogId);
        $log->increment('attempts');

        if (! $log->to_email || ! $log->request) {
            $log->update(['status' => EmailLog::SKIPPED, 'last_error' => 'Missing recipient or request.']);

            return;
        }

        if ($problem = $this->configurationProblem()) {
            $log->update([
                'status' => EmailLog::FAILED,
                'last_error' => $problem,
            ]);

            return;
        }

        try {
            $forSupervisor = $log->event !== UserNotification::SUBMITTED
                && $log->user_id !== null
                && (int) $log->user_id !== (int) $log->request->requested_by;

            Mail::to($log->to_email)->send(new RequestStatusMail($log->request, $log->event, $log->user?->name, $forSupervisor));
            $log->update(['status' => EmailLog::SENT, 'sent_at' => now(), 'last_error' => null]);
        } catch (Throwable $e) {
            $log->update(['status' => EmailLog::FAILED, 'last_error' => $this->sanitize($e->getMessage())]);
            report($e);

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        EmailLog::whereKey($this->emailLogId)
            ->where('status', '!=', EmailLog::SENT)
            ->update(['status' => EmailLog::FAILED, 'last_error' => $this->sanitize($e->getMessage())]);
    }

    private function configurationProblem(): ?string
    {
        $smtp = config('mail.mailers.smtp');

        return match (true) {
            config('mail.default') === 'smtp' && (blank($smtp['username']) || blank($smtp['password'])) => 'Gmail SMTP is not configured. Set MAIL_USERNAME and MAIL_PASSWORD in .env, then run: php artisan lemongrass:retry-emails',
            config('mail.default') === 'brevo' && (blank(config('services.brevo.key')) || blank(config('mail.from.address'))) => 'Brevo is not configured. Set BREVO_API_KEY and MAIL_FROM_ADDRESS in the environment settings.',
            default => null,
        };
    }

    public static function sanitize(string $message): string
    {
        foreach ([config('mail.mailers.smtp.password'), config('mail.mailers.smtp.username'), config('services.brevo.key')] as $secret) {
            if (filled($secret)) {
                $message = str_replace($secret, '***', $message);
            }
        }

        return Str::limit($message, 500);
    }
}
