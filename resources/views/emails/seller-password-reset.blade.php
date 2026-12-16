<x-mail::message>
# Reset your vendor password

Enter this code on the vendor password reset page:

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

It is valid for **{{ $validMinutes }} minutes** and can be used once.

If you did not ask to reset your password, ignore this email — your password has
not changed. Nobody from {{ \App\Support\BusinessName::current() }} will ever ask you for this code.

<x-slot:subcopy>
This code was requested at {{ now()->timezone('Asia/Kolkata')->format('d-m-Y H:i') }} IST.
Do not forward this email.
</x-slot:subcopy>
</x-mail::message>
