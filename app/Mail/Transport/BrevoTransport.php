<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/** Sends email through Brevo over HTTPS, for hosts that block SMTP such as Render's free plan. */
class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly ?string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $response = Http::withHeaders(['api-key' => (string) $this->key])
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', array_filter([
                'sender' => $this->address($email->getFrom()[0]),
                'to' => array_map($this->address(...), $email->getTo()),
                'subject' => $email->getSubject(),
                'htmlContent' => $email->getHtmlBody(),
                'textContent' => $email->getTextBody(),
            ]));

        if ($response->failed()) {
            throw new RuntimeException("Brevo refused the email ({$response->status()}): ".($response->json('message') ?? 'no reason given'));
        }
    }

    private function address(Address $address): array
    {
        return array_filter(['email' => $address->getAddress(), 'name' => $address->getName()]);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
