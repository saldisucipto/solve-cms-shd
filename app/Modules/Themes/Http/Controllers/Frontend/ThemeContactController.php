<?php

namespace App\Modules\Themes\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Themes\Http\Requests\ContactInquiryRequest;
use App\Modules\Themes\Mail\ContactInquiryMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ThemeContactController extends Controller
{
    public function __invoke(ContactInquiryRequest $request): RedirectResponse
    {
        $recipient = trim((string) theme_setting('contact.email', ''));

        if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            return back()
                ->withInput()
                ->withErrors(['contact' => 'Email tujuan formulir belum dikonfigurasi. Hubungi administrator website.']);
        }

        $inquiry = $request->validated();
        unset($inquiry['website']);

        try {
            Mail::to($recipient)->send(
                (new ContactInquiryMail($inquiry))->replyTo($inquiry['email'], $inquiry['full_name'])
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['contact' => 'Pesan belum dapat dikirim saat ini. Silakan coba kembali beberapa saat lagi.']);
        }

        return redirect('/contact')->with('status', 'Terima kasih. Pesan Anda telah diterima dan akan ditindaklanjuti.');
    }
}
