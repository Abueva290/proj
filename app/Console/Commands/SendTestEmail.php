<?php

namespace App\Console\Commands;

use App\Jobs\SendRequestEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestEmail extends Command
{
    protected $signature = 'lemongrass:test-email {address? : Recipient address, defaults to MAIL_FROM_ADDRESS}';

    protected $description = 'Send a plain test email right away using the current mail settings';

    public function handle(): int
    {
        $address = $this->argument('address') ?: config('mail.from.address');

        if (blank($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            $this->error('No valid recipient. Pass an address or set MAIL_FROM_ADDRESS in .env.');

            return self::FAILURE;
        }

        $this->line('Mailer: '.config('mail.default').' ('.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port').')');
        $this->line("Sending a test email to {$address} ...");

        try {
            Mail::raw(
                'This is a test email from the Lemongrass Buffet Inventory Management System. If you can read this, email delivery works.',
                fn ($message) => $message->to($address)->subject('Lemongrass Buffet test email'),
            );
        } catch (Throwable $e) {
            $this->error('Failed: '.SendRequestEmail::sanitize($e->getMessage()));
            $this->newLine();
            $this->line('Hints:');
            $this->line(' - Gmail needs a 16-letter App Password (2-Step Verification on), not your normal password.');
            $this->line(' - MAIL_FROM_ADDRESS must equal MAIL_USERNAME for Gmail.');
            $this->line(' - Use MAIL_HOST=smtp.gmail.com and MAIL_PORT=587.');
            $this->line(' - After editing .env run: php artisan config:clear');

            return self::FAILURE;
        }

        $this->info("Sent. Check the inbox (and spam folder) of {$address}.");

        return self::SUCCESS;
    }
}
