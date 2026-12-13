<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery - TimeWise</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v=3.9">
    <link rel="stylesheet" href="{{ asset('css/request-loading.css') }}">
</head>
<body>
    @include('components.request-loading-overlay')

    <div class="container-fluid p-0 min-vh-100">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-6 hero-panel d-none d-lg-flex flex-column justify-content-between p-5">
                <div><span class="mini-logo">Tw<span class="accent-dot">.</span></span></div>
                <div class="my-auto pe-lg-4">
                    <h1 class="brand-title text-uppercase mb-3">TimeWise</h1>
                    <p class="brand-tagline text-uppercase mb-0">Less time managing,<br>more time becoming</p>
                </div>
                <div class="hero-footer">&copy; {{ date('Y') }} TimeWise. All rights reserved.</div>
            </div>

            <div class="col-lg-6 form-panel d-flex align-items-center justify-content-center p-4 p-sm-5">
                <div class="w-100" style="max-width: 520px;">
                    <div class="card border-0 auth-card">
                        <div class="card-body p-4 p-sm-5">
                            <div class="mb-3">
                                <i class="bi bi-clock-history display-6" style="color: var(--espresso);" aria-hidden="true"></i>
                            </div>
                            <h3 class="fw-bold mb-2 text-espresso">Your account is pending deletion</h3>
                            <p class="text-taupe mb-4">
                                Your account and information are being kept during the 30-day recovery period.
                                Logging in does not restore your account automatically.
                            </p>

                            <dl class="row small mb-4">
                                <dt class="col-sm-5 text-taupe">Account email</dt>
                                <dd class="col-sm-7 fw-semibold">{{ $user->email }}</dd>

                                <dt class="col-sm-5 text-taupe">Deletion requested</dt>
                                <dd class="col-sm-7">{{ $user->deleted_at->format('F j, Y g:i A') }}</dd>

                                <dt class="col-sm-5 text-taupe">Scheduled deletion</dt>
                                <dd class="col-sm-7">{{ $scheduledDeletionAt->format('F j, Y g:i A') }}</dd>

                                <dt class="col-sm-5 text-taupe">Recovery remaining</dt>
                                <dd class="col-sm-7">{{ $remainingDays }} {{ \Illuminate\Support\Str::plural('day', $remainingDays) }}</dd>
                            </dl>

                            @if ($errors->any())
                                <div class="alert alert-danger small rounded-3" role="alert">
                                    @foreach ($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <form method="POST" action="{{ route('account.recovery.restore') }}" class="mb-3">
                                @csrf
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="confirm_restore"
                                        id="confirm_restore" value="1" required>
                                    <label class="form-check-label small text-taupe" for="confirm_restore">
                                        I confirm that I want to cancel deletion and restore my account.
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-espresso w-100 py-2 fw-semibold text-uppercase">
                                    Restore My Account
                                </button>
                            </form>

                            <form method="POST" action="{{ route('account.recovery.continue') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary w-100 py-2 fw-semibold text-uppercase">
                                    Continue With Deletion
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/request-loading.js') }}" defer></script>
</body>
</html>
