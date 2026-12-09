<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — PMO AI</title>
    @include('partials.brand-favicon')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pmo.css') }}?v=20251212" rel="stylesheet">
</head>
<body class="pmo-app">
<section class="pmo-auth-wrap">
    <section class="pmo-auth-visual d-none d-lg-flex">
        <div class="pmo-auth-visual-brand mb-4">
            @include('partials.brand-logo', ['logoClass' => 'pmo-brand-img pmo-brand-img--auth-dark mb-0'])
        </div>
        <p class="opacity-90 lead" style="font-size:1.05rem;max-width:360px">Professional project oversight with intelligent prioritization, budget signals, and risk awareness.</p>
        <ul class="list-unstyled mt-4 small opacity-85">
            <li class="mb-2"><i class="bi bi-check-circle me-2"></i> Live portfolio dashboard</li>
            <li class="mb-2"><i class="bi bi-check-circle me-2"></i> Groq-powered recommendations</li>
            <li><i class="bi bi-check-circle me-2"></i> Built for project managers</li>
        </ul>
    </section>
    <section class="pmo-auth-panel mx-auto">
        <section class="mb-4 text-center d-lg-none">
            @include('partials.brand-logo', ['logoVariant' => 'light', 'logoClass' => 'pmo-brand-img pmo-brand-img--auth mb-3', 'logoWidth' => 260])
        </section>
        <section class="mb-4">
            <h1 class="h4 fw-bold mb-1">Welcome back</h1>
            <p class="text-muted small mb-0">Sign in to your PMO workspace</p>
        </section>
        <section class="pmo-card p-4 shadow-sm">
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('login') }}">@csrf
                <section class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control form-control-lg" style="font-size:.9rem" value="{{ old('email') }}" required autofocus placeholder="you@company.com">
                </section>
                <section class="mb-3">
                    <label class="form-label small fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control form-control-lg" style="font-size:.9rem" required placeholder="••••••••">
                </section>
                <section class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Remember me</label>
                </section>
                <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
            </form>
        </section>
        <p class="text-center mt-4 small text-muted"><a href="{{ route('landing') }}" class="text-decoration-none">← Back to website</a></p>
    </section>
</section>
</body>
</html>