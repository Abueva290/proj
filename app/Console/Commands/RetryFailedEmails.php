<?php

namespace App\Console\Commands;

use App\Jobs\SendRequestEmail;
use App\Models\EmailLog;
use Illuminate\Console\Command;

class RetryFailedEmails extends Command
{
    protected $signature = 'lemongrass:retry-emails';

    protected $description = 'Queue every failed or skipped notification email again';

    public function handle(): int
    {
        $count = 0;

        foreach (EmailLog::with('user')->whereIn('status', [EmailLog::FAILED, EmailLog::SKIPPED])->orderBy('id')->get() as $log) {
            $email = $log->to_email ?: $log->user?->email;

            if (! $email) {
                continue;
            }

            $log->update(['to_email' => $email, 'status' => EmailLog::PENDING, 'last_error' => null]);
            SendRequestEmail::dispatch($log->id);
            $count++;
        }

        $this->info("{$count} email".($count === 1 ? '' : 's').' queued for another attempt.');

        return self::SUCCESS;
    }
}
