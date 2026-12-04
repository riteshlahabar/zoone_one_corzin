{{-- Guest shell for the seller login screen. The Cuba master layout cannot be
     reused here: its header and sidebar both need a signed-in account and a
     $panelMenu, neither of which exists yet at sign-in. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    @include('cuba.layouts.head', ['title' => $title ?? 'Seller sign in'])
    @include('cuba.layouts.css')
</head>

<body>
    {{ $slot }}

    @include('cuba.layouts.scripts')

    <script>
        // Scrolls to and highlights the first invalid field, per docs/rules/validation.md.
        document.addEventListener('crud-focus-invalid', function(event) {
            var name = event.detail && event.detail.field;
            var field = name && document.querySelector('[data-field="' + name + '"]');

            if (!field) {
                return;
            }

            field.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            field.classList.add('is-invalid');
            field.focus({
                preventScroll: true
            });
        });
    </script>
</body>

</html>
