{{-- The sign-in code. Short on purpose: anything a customer has to read
     before finding the digits is in the way. --}}
<x-mail::message>
# Your sign-in code

Enter this code to sign in to {{ \App\Support\BusinessName::current() }}:

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

It is valid for **{{ $validMinutes }} minutes** and can be used once.

If you did not try to sign in, you can ignore this email — somebody typed your
address and nothing has happened to your account. Nobody from {{ \App\Support\BusinessName::current() }} will
ever ask you for this code.

<x-slot:subcopy>
This code was requested at {{ now()->timezone('Asia/Kolkata')->format('d-m-Y H:i') }} IST.
Do not forward this email.
</x-slot:subcopy>
</x-mail::message>
