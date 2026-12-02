<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoApiTransport extends AbstractTransport implements TransportInterface
{
    public function __construct(
        private readonly string $apiKey,
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return sprintf('brevo+api://%s@default', substr($this->apiKey, 0, 12));
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();
        $envelope = Envelope::create($email);

        $payload = [
            'sender' => $this->formatAddress($envelope->getSender()),
            'to' => $this->formatAddresses($email->getTo() ?: $envelope->getRecipients()),
            'subject' => $email->getSubject(),
        ];

        if ($from = $email->getFrom()) {
            $payload['sender'] = $this->formatAddress($from[0]);
        }

        if ($replyTo = $email->getReplyTo()) {
            $payload['replyTo'] = $this->formatAddress($replyTo[0]);
        }

        if ($cc = $email->getCc()) {
            $payload['cc'] = $this->formatAddresses($cc);
        }

        if ($bcc = $email->getBcc()) {
            $payload['bcc'] = $this->formatAddresses($bcc);
        }

        if (($html = $email->getHtmlBody()) !== null) {
            $payload['htmlContent'] = $html;
        }

        if (($text = $email->getTextBody()) !== null) {
            $payload['textContent'] = $text;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'name' => $attachment->getName(),
                'content' => base64_encode($attachment->getBody()),
            ];
        }
        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->status() !== 201) {
            throw new \RuntimeException(sprintf(
                'Brevo API error (HTTP %d): %s',
                $response->status(),
                $response->body()
            ));
        }
    }

    private function formatAddress(Address $address): array
    {
        return array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName(),
        ]);
    }

    private function formatAddresses(array $addresses): array
    {
        return array_map(fn (Address $address) => $this->formatAddress($address), $addresses);
    }
}
