<footer class="footer">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6 footer-copyright">
                <p class="mb-0">&copy; {{ now()->timezone(\App\Support\IstDate::TIMEZONE)->format('Y') }}
                    {{ \App\Support\BusinessName::current() }}</p>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-0 f-light">{{ \App\Support\IstDate::dateTime(now()) }} IST</p>
            </div>
        </div>
    </div>
</footer>
