<?php

namespace App\Mail;

use App\Support\SiteAsset;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The thank-you after the Silent Disco Run, sent to everyone with a ticket from Marketing > Event emails. It follows
 * the club's "We did it, Ibadan!" Instagram post: a sold-out first edition, thanks to everyone who came and to the
 * partners behind it, an invite to the free Saturday runs and a hint at a second edition.
 */
class SilentDiscoThankYouMail extends DiscoRunHolderMail
{
    /**
     * The club's thank-you post on Instagram, with the sold-out and partner slides.
     */
    public const ThankYouPostUrl = 'https://www.instagram.com/p/Dg2s3IlAB2g/';

    /**
     * A real crowd photo from the night, from the club's own photo post, in place of the event's poster banner.
     */
    public const Banner = 'images/disco-run/thank-you-hero.jpg';

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ibadan, we did it! Thank you for Friday',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.silent-disco-thank-you',
            with: [
                ...$this->sharedData(),
                'bannerUrl' => SiteAsset::url(self::Banner),
                'thankYouPostUrl' => self::ThankYouPostUrl,
                'instagramUrl' => config('lri.links.instagram'),
                'homeUrl' => route('home'),
            ],
        );
    }
}
