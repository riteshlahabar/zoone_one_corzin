{{-- Sent by the Send-test button on /admin/settings/mail. Plain and short on
     purpose: it exists to prove the SMTP handshake, not to be read. --}}
<x-mail::message>
# Mail is working

This is a test message from the {{ \App\Support\BusinessName::current() }} admin panel.

If you are reading it, the SMTP account saved in the panel can authenticate and
deliver, which means login codes will reach customers.

**Sent through:** {{ $host }}
**Sent at:** {{ now()->timezone('Asia/Kolkata')->format('d-m-Y H:i') }} IST

<x-slot:subcopy>
Nobody needs to reply to this. It was triggered by an administrator pressing
"Send test email" in System settings.
</x-slot:subcopy>
</x-mail::message>
