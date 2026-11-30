<!DOCTYPE html>
<html lang="id" class="scroll-smooth overflow-x-hidden">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | KMID - Komunitas Mahasiswa Inovasi Digital</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased text-[#1F1F1F] bg-white selection:bg-[#004ADA] selection:text-white font-['Plus_Jakarta_Sans',sans-serif] overflow-x-hidden w-full">
    <div class="min-h-screen flex flex-col justify-between relative overflow-hidden bg-white w-full">
        <div class="absolute inset-0 pointer-events-none overflow-hidden select-none z-0" aria-hidden="true">
            <img src="{{ asset('images/desainKMID/Hi-fi-design/Background_auth.png') }}" alt="" class="w-full h-full object-cover object-top">
        </div>

        @include('layouts.navbar')

        <main class="flex-1 flex items-center justify-center relative z-10 px-4 sm:px-10 lg:px-16 py-6 sm:py-10 w-full overflow-hidden">
            <div class="max-w-[1240px] w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
                <div class="lg:col-span-6 flex flex-col justify-center">
                    <div class="inline-flex items-center gap-2.5 mb-4 sm:mb-6">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FEA515]"></span>
                        <span class="text-xs sm:text-sm font-bold tracking-wider text-[#004ADA] uppercase">@yield('eyebrow')</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl lg:text-[56px] font-extrabold text-[#1F1F1F] tracking-tight leading-[1.12]">
                        @yield('heading')
                    </h1>
                    <p class="mt-4 sm:mt-6 text-sm sm:text-base font-medium text-[#004ADA] max-w-md leading-relaxed">
                        @yield('description')
                    </p>
                </div>

                <div class="lg:col-span-6 flex justify-center lg:justify-end">
                    <div class="bg-white rounded-[24px] sm:rounded-3xl p-6 sm:p-10 shadow-[0_20px_50px_rgba(0,0,0,0.06)] border border-slate-100 max-w-[460px] w-full mx-auto">
                        @if (session('success'))
                            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-2.5 text-emerald-800 text-xs sm:text-sm font-medium">
                                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl flex items-start gap-2.5 text-red-700 text-xs sm:text-sm font-medium">
                                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div class="space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @yield('card')
                    </div>
                </div>
            </div>
        </main>

        <div class="h-6 sm:h-10 pointer-events-none"></div>
    </div>

    @include('layouts.footer')

    @stack('scripts')
</body>
</html>
