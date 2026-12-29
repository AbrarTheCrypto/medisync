<?php

namespace App\Mail;

use App\Support\SignUp;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** All mails of the app. They look the same: a title, some lines, and a code or a button (resources/views/mail/letter.blade.php). */
class Letter extends Mailable
{
    public function __construct(public string $title, public array $lines, public ?string $code = null, public array $button = [], private ?string $answerTo = null) {}

    /** The code that opens a new account */
    public static function code(string $code): self
    {
        return new self(__('Your code for :app', ['app' => config('app.name')]), [
            __('Type this code in the app to open your account. It works for :minutes minutes.', ['minutes' => num(SignUp::MINUTES)]),
            __('Did you not ask for it? Then you can delete this mail. No account is opened without the code.'),
        ], code: $code);
    }

    /** Somebody wants a new account with an address that already has one. Only the owner of the address gets to know it. */
    public static function alreadyHere(): self
    {
        return new self(__('You already have an account'), [
            __('Somebody has just tried to open an account with this email address. It already has one, so nothing was changed.'),
            __('Was it you? Then log in. The log in page also helps when the password is forgotten.'),
        ], button: [__('Log in'), route('login')]);
    }

    public static function newPassword(string $url): self
    {
        return new self(__('Set a new password'), [
            __('Press the button and choose a new password. The link works once, for one hour.'),
            __('Did you not ask for it? Then you can delete this mail. Your password stays as it is.'),
        ], button: [__('Choose a new password'), $url]);
    }

    /** For a new account that came from Google, because it gets no code */
    public static function welcome(string $name): self
    {
        return new self(__('Welcome to :app, :name', ['app' => config('app.name'), 'name' => $name]), [
            __('Your account is open. An invented family is in it, so that you can try everything. Then add your own family.'),
            __('Tip: open the settings and turn on the reminders. Then your phone rings when it is time for a medicine.'),
        ], button: [__('Open the app'), route('app')]);
    }

    /** "Write to us": it goes to the people who run the site, and "answer" in their mail program leads to whoever wrote it. */
    public static function question(string $email, string $text, bool $proven): self
    {
        return new self(config('app.name').' #'.Str::upper(Str::random(5)).': '.Str::limit(Str::squish($text), 50), [
            $text,
            __('From: :email', ['email' => $email]).'. '.($proven ? __('This address is proven.') : __('Nobody has checked if this address is right, so send nothing private.')),
        ], answerTo: $email);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->answerTo ? [new Address($this->answerTo)] : [],
            subject: $this->code ? $this->code.' '.$this->title : $this->title,       // the code can be read without opening the mail
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.letter', text: 'mail.letter-text');
    }
}
