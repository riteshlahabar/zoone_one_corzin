{{-- Card heading and the two tabs. The tabs are links: each is its own route. --}}
<div class="cardtop">
    <div>
        <h2>{{ $active === 'login' ? 'Welcome back' : 'Join the ZOONE ONE partner network' }}</h2>
        <p>{{ $active === 'login' ? 'Sign in to manage your business on ZOONE ONE.' : 'Create your owner account to register and manage your business.' }}</p>
    </div>
    <span class="secure">♢ Secure access</span>
</div>
<div class="tabs">
    <a class="tab {{ $active === 'login' ? 'active' : '' }}" href="{{ route('seller.login') }}">Vendor Login</a>
    <a class="tab {{ $active === 'register' ? 'active' : '' }}" href="{{ route('seller.register') }}">Create Account</a>
</div>
