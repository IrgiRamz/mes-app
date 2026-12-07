<!doctype html>
<html lang="id" data-theme="default" data-theme-colors="default" data-bs-theme="light">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <div class="auth-page-wrapper pt-5">
        <div class="auth-one-bg-position auth-one-bg">
            <div class="bg-overlay"></div>
        </div>
        <div class="auth-page-content">
            <div class="container">
                <div class="text-center mt-sm-5 mb-4 text-white">
                    <h3 class="text-white">{{ config('app.name') }}</h3>
                </div>
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6 col-xl-5">
                        <div class="card mt-4">
                            <div class="card-body p-4">
                                {{ $slot }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('layouts.partials.scripts')
</body>
</html>
