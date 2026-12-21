{{-- A staff user without a permission, a shop or a trading account. Expects: heading, message --}}
@extends('cuba.layouts.master', ['breadcrumbs' => [['label' => $pageTitle]]])

@section('main_content')
    <div class="container-fluid">
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-lock fs-2 text-warning mb-3" aria-hidden="true"></i>
                <h4 class="mb-2">{{ $heading }}</h4>
                <p class="f-light mb-4">{{ $message }}</p>
                @if (($panelBackHome ?? null) === 'seller.dashboard')
                    <a href="{{ route('seller.dashboard') }}" class="btn btn-primary">Go to the dashboard</a>
                @endif
            </div>
        </div>
    </div>
@endsection
