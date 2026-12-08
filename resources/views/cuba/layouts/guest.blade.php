<!DOCTYPE html>
<html lang="en">

<head>
    @include('cuba.layouts.head')
    @include('cuba.layouts.css')
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row m-0">
            <div class="col-12 p-0">
                <div class="login-card login-dark">
                    <div>
                        <div>
                            @include('cuba.layouts.brand', ['href' => url('/admin/login')])
                        </div>
                        <div class="login-main">
                            @include('cuba.layouts.flash')
                            {{ $slot ?? '' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather-icon.js') }}"></script>
    <script src="{{ asset('assets/js/script.js') }}"></script>
</body>

</html>
