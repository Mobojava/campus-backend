<!DOCTYPE html>
<html lang="fa" dir="rtl" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f5fc">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="آراد؛ سامانهٔ امور رفاهی، اداری و دانشجویی معاونت فرهنگی دانشجویی دانشکده مهارت نیشابور برای بخشی از خدمات دانشجویان، از جمله رزرو سالن ورزشی، خوابگاه و میهمان، پیگیری درخواست‌ها و پشتیبانی. همراه با اپلیکیشن اندروید.">
    <title>آراد — سامانهٔ امور رفاهی، اداری و دانشجویی</title>

    <script>
        try {
            if (localStorage.getItem('pardis-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            // Storage can be unavailable in private modes; light remains the default.
        }
    </script>

    @php
        $downloadUrl = $latestRelease ? route('app.download.latest') : null;
        $externalDownloadUrl = $latestRelease?->external_download_url;
        $version = $latestRelease?->version_name ?? '1.0.0';
        $persianDigits = ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'];
    @endphp

    <link rel="preload" href="{{ asset('fonts/estedad/estedad-arabic-900.woff2') }}" as="font" type="font/woff2" crossorigin fetchpriority="high">
    <link rel="preload" href="{{ asset('fonts/estedad/estedad-arabic-400.woff2') }}" as="font" type="font/woff2" crossorigin fetchpriority="high">
    <link rel="stylesheet" href="{{ asset('css/estedad.css') }}?v={{ filemtime(public_path('css/estedad.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <script defer src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}"></script>
</head>
<body class="lp">
<a class="skip-link" href="#main">رفتن به محتوای اصلی</a>

<div class="aurora" aria-hidden="true">
    <span class="orb orb-a"></span>
    <span class="orb orb-b"></span>
    <span class="orb orb-c"></span>
    <span class="grid-glow"></span>
</div>

<header class="lp-nav" data-nav>
    <div class="nav-inner">
        <a class="brand" href="#top" aria-label="آراد — صفحهٔ اصلی">
            <img class="brand-logo" src="{{ asset('images/pardis-logo.png') }}" width="40" height="40" alt="لوگوی آراد">
            <span class="brand-text">
                <strong>آراد</strong>
                <small>سامانه امور رفاهی، اداری و دانشجویی</small>
                <small>دانشکده مهارت نیشابور</small>
            </span>
        </a>

        <nav class="nav-links" aria-label="پیمایش اصلی">
            <a href="#features">امکانات</a>
            <a href="#how">روش کار</a>
            <a href="#download">اپلیکیشن</a>
        </nav>

        <div class="nav-actions">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="تغییر به تم تاریک" aria-pressed="false" title="تغییر به تم تاریک">
                <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8Z"/></svg>
            </button>
            <a class="btn btn-ghost btn-sm nav-admin" href="{{ url('/admin') }}">ورود مدیریت</a>
            <a class="btn btn-primary btn-sm" href="#download">دریافت اپلیکیشن</a>
        </div>
    </div>
</header>

<main id="main">
    <section class="hero" id="top">
        <div class="hero-copy">
            <span class="badge enter" style="--delay:.05s">
                <span class="badge-dot" aria-hidden="true"></span>
                آراد؛ سامانهٔ امور رفاهی، اداری و دانشجویی
            </span>

            <p class="hero-owner enter" style="--delay:.08s"><span>معاونت فرهنگی دانشجویی</span> <strong>دانشکده مهارت نیشابور</strong></p>

            <h1 class="enter" style="--delay:.12s">
                بخشی از خدمات دانشجویی؛
                <span class="grad">سریع، مدرن و در دسترس</span>
            </h1>

            <p class="hero-lead enter" style="--delay:.2s">
                رزرو سالن ورزشی با بازه‌های بازی، مدیریت خوابگاه و میهمان، پیگیری درخواست‌ها و گفتگو با پشتیبانی؛
                این بخش از خدمات از طریق سامانه و اپلیکیشن اندرویدی آراد ارائه می‌شود.
            </p>

            <div class="hero-actions enter" style="--delay:.28s">
                @if ($downloadUrl)
                    <a class="btn btn-primary btn-lg" href="{{ $downloadUrl }}" rel="noopener">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11"/><path d="m8 11 4 4 4-4"/><path d="M5 19h14"/></svg>
                        دانلود اپلیکیشن آراد
                    </a>
                @else
                    <span class="btn btn-primary btn-lg is-disabled" aria-disabled="true">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11"/><path d="m8 11 4 4 4-4"/><path d="M5 19h14"/></svg>
                        به‌زودی منتشر می‌شود
                    </span>
                @endif
                <a class="btn btn-ghost btn-lg" href="#features">
                    کشف امکانات
                    <svg class="icon icon-flip" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>

            <dl class="hero-stats enter" style="--delay:.36s" data-stats>
                <div class="stat">
                    <dt>سالن فعال</dt>
                    <dd data-count="{{ $hallCount }}">{{ strtr((string) $hallCount, $persianDigits) }}</dd>
                </div>
                <div class="stat">
                    <dt>رشتهٔ ورزشی</dt>
                    <dd data-count="{{ $sportCount }}">{{ strtr((string) $sportCount, $persianDigits) }}</dd>
                </div>
                <div class="stat">
                    <dt>خوابگاه</dt>
                    <dd data-count="{{ $dormitoryCount }}">{{ strtr((string) $dormitoryCount, $persianDigits) }}</dd>
                </div>
                <div class="stat stat-note">
                    <dt>دسترسی</dt>
                    <dd>۲۴/۷</dd>
                </div>
            </dl>
        </div>

        <div class="hero-visual enter" style="--delay:.22s" data-hero-visual>
            <div class="phone-stage" data-phone-stage aria-hidden="true">
                <div class="phone">
                    <div class="phone-screen">
                        <div class="mock-status" aria-hidden="true">
                            <span>{{ strtr('9:41', $persianDigits) }}</span>
                            <span class="mock-status-icons"><i></i><i></i><i></i></span>
                        </div>

                        <div class="mock-appbar">
                            <img src="{{ asset('images/pardis-logo.png') }}" width="28" height="28" alt="" aria-hidden="true">
                            <strong>آراد</strong>
                            <span class="mock-dot" aria-hidden="true"></span>
                        </div>

                        <div class="mock-greeting">
                            <small>سلام، سارا</small>
                            <span>امروز چه برنامه‌ای داری؟</span>
                        </div>

                        <div class="mock-card">
                            <div class="mock-card-head">
                                <span class="mock-chip">رزرو سالن ورزشی</span>
                                <span class="mock-day">جمعه</span>
                            </div>
                            <strong>سالن مرکزی</strong>
                            <div class="mock-times">
                                <div class="mock-time is-reserved"><span>۰۹:۰۰ – ۱۰:۰۰</span><em>رزرو شد</em></div>
                                <div class="mock-time is-free"><span>۱۰:۰۰ – ۱۱:۰۰</span><em>آزاد</em></div>
                                <div class="mock-time is-mine"><span>۱۱:۰۰ – ۱۲:۰۰</span><em>رزرو من</em></div>
                            </div>
                        </div>

                        <div class="mock-cta" aria-hidden="true">رزرو بازهٔ بازی</div>

                        <div class="mock-nav" aria-hidden="true">
                            <span class="is-active"></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </div>

                <div class="float-card float-confirm">
                    <span class="float-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.2 4.2L19 7"/></svg>
                    </span>
                    <span class="float-copy"><strong>رزرو تأیید شد</strong><small>سالن مرکزی · ۱۰:۰۰</small></span>
                </div>

                <div class="float-card float-slot">
                    <span class="float-copy"><small>بازهٔ بازی</small><strong>۱۰:۰۰ تا ۱۱:۰۰</strong></span>
                    <span class="float-pill">آزاد</span>
                </div>

                <div class="float-card float-version">
                    <img src="{{ asset('images/pardis-logo.png') }}" width="26" height="26" alt="" aria-hidden="true">
                    <span class="float-copy"><strong>آراد</strong><small>نسخهٔ {{ strtr($version, $persianDigits) }}</small></span>
                </div>
            </div>
        </div>
    </section>

    <div class="strip" aria-hidden="true">
        <div class="strip-track">
            @foreach (['رزرو سالن ورزشی', 'بازه‌های بازی', 'خوابگاه و میهمان', 'درخواست‌های دانشجویی', 'پشتیبانی و تیکت', 'پیگیری وضعیت', 'اپلیکیشن آراد'] as $item)
                <span class="strip-item">{{ $item }}</span>
            @endforeach
            @foreach (['رزرو سالن ورزشی', 'بازه‌های بازی', 'خوابگاه و میهمان', 'درخواست‌های دانشجویی', 'پشتیبانی و تیکت', 'پیگیری وضعیت', 'اپلیکیشن آراد'] as $item)
                <span class="strip-item">{{ $item }}</span>
            @endforeach
        </div>
    </div>

    <section class="section" id="features">
        <div class="section-head" data-reveal>
            <span class="eyebrow">خدمات دانشجویی منتخب</span>
            <h2>بخشی از خدمات دانشجویی، <span class="grad-soft">در دسترس و قابل پیگیری</span></h2>
            <p class="lead">از رزرو یک بازهٔ بازی تا پیگیری درخواست خوابگاه؛ این سامانه بخشی از خدمات را پوشش می‌دهد و مسیرها را کوتاه، شفاف و قابل پیگیری می‌کند.</p>
        </div>

        <div class="feature-grid">
            <article class="feature" data-feature data-reveal style="--d:.02s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17"/><path d="M8 3.5v3"/><path d="M16 3.5v3"/><path d="m9.5 15 1.8 1.8 3.4-3.6"/></svg></span>
                <h3>رزرو هوشمند سالن</h3>
                <p>سانس‌ها به بازه‌های بازی تقسیم می‌شوند؛ دقیقاً همان زمانی را بردار که می‌خواهی.</p>
            </article>

            <article class="feature" data-feature data-reveal style="--d:.08s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
                <h3>وضعیت زندهٔ بازه‌ها</h3>
                <p>آزاد، رزروشده یا رزرو من؛ وضعیت هر بازه لحظه‌ای و بدون حدس‌زدن مشخص است.</p>
            </article>

            <article class="feature" data-feature data-reveal style="--d:.14s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 11 8.5-6 8.5 6"/><path d="M5.5 9.5V19h13V9.5"/><path d="M10 19v-5h4v5"/></svg></span>
                <h3>خوابگاه و میهمان</h3>
                <p>درخواست اسکان مهمان را ثبت کن و وضعیت بررسی آن را همان‌جا ببین.</p>
            </article>

            <article class="feature" data-feature data-reveal style="--d:.2s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8l4 4V20a.5.5 0 0 1-.5.5h-11A.5.5 0 0 1 6 20V3.5Z"/><path d="M14 3.5V8h4"/><path d="M9 12h6"/><path d="M9 15.5h6"/></svg></span>
                <h3>درخواست‌های دانشجویی</h3>
                <p>ثبت درخواست با کد رهگیری و پیگیری مرحله‌به‌مرحله تا رسیدن به نتیجه.</p>
            </article>

            <article class="feature" data-feature data-reveal style="--d:.26s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.5a8 8 0 0 1-11.8 7l-4.2 1 1.1-4A8 8 0 1 1 20.5 11.5Z"/><path d="M8.5 10.5h7"/><path d="M8.5 13.5h4.5"/></svg></span>
                <h3>پشتیبانی و گفتگو</h3>
                <p>تیکت بفرست، پاسخ کارشناس را در همان گفتگو بگیر و تاریخچه را نگه دار.</p>
            </article>

            <article class="feature" data-feature data-reveal style="--d:.32s">
                <span class="feature-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg></span>
                <h3>اپلیکیشن آراد</h3>
                <p>همین تجربه روی اندروید؛ سریع، سبک و طراحی‌شده برای استفادهٔ روزمره.</p>
            </article>
        </div>
    </section>

    <section class="section how" id="how">
        <div class="how-copy" data-reveal>
            <span class="eyebrow">فرآیند شفاف</span>
            <h2>از انتخاب تا رزرو، در سه گام</h2>
            <p class="lead">بدون تماس تلفنی و بدون صف؛ مسیر رزرو سالن را در چند ثانیه طی کن.</p>

            <ol class="steps" data-steps>
                <li class="step">
                    <span class="step-num">۰۱</span>
                    <div>
                        <h3>سالن و روز را انتخاب کن</h3>
                        <p>برنامهٔ هفتگی هر سالن و روزهای فعال را ببین.</p>
                    </div>
                </li>
                <li class="step">
                    <span class="step-num">۰۲</span>
                    <div>
                        <h3>بازهٔ بازی را بردار</h3>
                        <p>فقط بازه‌های آزاد قابل انتخاب‌اند؛ بقیه شفاف مشخص شده‌اند.</p>
                    </div>
                </li>
                <li class="step">
                    <span class="step-num">۰۳</span>
                    <div>
                        <h3>تأیید کن و وارد شو</h3>
                        <p>رزرو ثبت می‌شود و در «رزروهای من» قابل پیگیری و لغو است.</p>
                    </div>
                </li>
            </ol>
        </div>

        <div class="how-visual" data-reveal style="--d:.1s">
            <div class="window" data-window>
                <div class="window-bar" aria-hidden="true"><i></i><i></i><i></i><span>برنامهٔ هفتگی — سالن مرکزی</span></div>
                <div class="window-body">
                    <div class="window-rail" aria-hidden="true">
                        <span class="is-active"></span><span></span><span></span><span></span><span></span>
                    </div>
                    <div class="window-main">
                        <div class="day-tabs">
                            <span>شنبه</span><span>یکشنبه</span><span>دوشنبه</span><span>سه‌شنبه</span><span>چهارشنبه</span><span>پنجشنبه</span><span class="is-active">جمعه</span>
                        </div>
                        <div class="slot-list">
                            <div class="slot is-taken"><span>۰۹:۰۰ – ۱۰:۰۰</span><em>رزروشده</em></div>
                            <div class="slot is-selected"><span>۱۰:۰۰ – ۱۱:۰۰</span><em>آزاد · انتخاب‌شده</em></div>
                            <div class="slot is-open"><span>۱۱:۰۰ – ۱۲:۰۰</span><em>آزاد</em></div>
                            <div class="slot is-mine"><span>۱۲:۰۰ – ۱۳:۰۰</span><em>رزرو من</em></div>
                        </div>
                        <div class="window-foot">
                            <span class="window-summary">بازهٔ انتخابی: ۱۰:۰۰ تا ۱۱:۰۰</span>
                            <span class="window-btn">تأیید رزرو</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="download">
        <div class="app-panel" data-reveal>
            <div class="app-visual" data-app-visual>
                <span class="logo-ring" aria-hidden="true"></span>
                <div class="logo-stack" data-logo-stack>
                    <span class="logo-layer layer-back" aria-hidden="true"></span>
                    <span class="logo-layer layer-mid" aria-hidden="true"></span>
                    <img class="logo-layer layer-front" src="{{ asset('images/pardis-logo.png') }}" width="176" height="176" alt="لوگوی اپلیکیشن آراد">
                </div>
            </div>

            <div class="app-copy">
                <span class="eyebrow">اندروید · نسخهٔ {{ strtr($version, $persianDigits) }}</span>
                <h2>آراد را همراه داشته باش</h2>
                <p class="lead">رزرو سالن، درخواست میهمان، پیگیری درخواست‌ها و پشتیبانی؛ بخشی از خدمات دانشجویی در یک اپ سبک و روان.</p>

                <ul class="app-benefits">
                    <li><span class="check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>رزرو و لغو بازهٔ بازی در چند ثانیه</li>
                    <li><span class="check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>پیگیری درخواست‌ها و پاسخ پشتیبانی</li>
                    <li><span class="check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>وضعیت شفاف رزروها و بازه‌های آزاد</li>
                </ul>

                <div class="app-actions">
                    @if ($downloadUrl)
                        <a class="btn btn-primary btn-lg" href="{{ $downloadUrl }}" rel="noopener">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11"/><path d="m8 11 4 4 4-4"/><path d="M5 19h14"/></svg>
                            دریافت اپلیکیشن اندروید
                        </a>
                    @else
                        <span class="btn btn-primary btn-lg is-disabled" aria-disabled="true">به‌زودی منتشر می‌شود</span>
                    @endif

                    @if (filled($externalDownloadUrl))
                        <a class="btn btn-ghost btn-lg" href="{{ $externalDownloadUrl }}" rel="noopener">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 14v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h5"/></svg>
                            دانلود از نشانی جایگزین
                        </a>
                    @endif

                    <div class="app-meta">
                        <span class="meta-pill">نسخهٔ {{ strtr($version, $persianDigits) }}</span>
                        @if ($releaseDate)
                            <span class="meta-pill">انتشار {{ strtr($releaseDate, $persianDigits) }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section admin-band" data-reveal>
        <div class="band-inner">
            <div>
                <h2>مدیر یا کارشناس دانشکده مهارت نیشابور هستید؟</h2>
                <p class="lead">سالن‌ها، سانس‌ها، تنظیمات رزرو و درخواست‌ها را از پنل مدیریت اداره کنید.</p>
            </div>
            <a class="btn btn-ghost btn-lg" href="{{ url('/admin') }}">
                ورود به پنل مدیریت
                <svg class="icon icon-flip" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </a>
        </div>
    </section>
</main>

@php($developer = config('landing.developer'))
<section class="dev-credit" aria-labelledby="dev-credit-name">
    <div class="dev-credit-inner">
        <div class="dev-credit-text">
            <span class="dev-credit-eyebrow">{{ $developer['eyebrow'] }}</span>
            <h2 class="dev-credit-name" id="dev-credit-name">{{ $developer['name'] }}</h2>
            <p class="dev-credit-subtitle">{{ $developer['subtitle'] }}</p>
        </div>

        <div class="dev-credit-links">
            <a class="dev-credit-btn" href="{{ $developer['instagram_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $developer['instagram_label'] }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.2" cy="6.8" r="1.1" class="is-filled"/></svg>
                <span>{{ $developer['instagram_label'] }}</span>
            </a>
            <a class="dev-credit-btn" href="{{ $developer['github_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $developer['github_label'] }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path class="is-filled" d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.1.79-.25.79-.56v-2.17c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.68-1.28-1.68-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.23-1.28-5.23-5.68 0-1.25.45-2.28 1.19-3.08-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11 11 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.12 3.05.74.8 1.18 1.83 1.18 3.08 0 4.41-2.69 5.38-5.25 5.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/></svg>
                <span>{{ $developer['github_label'] }}</span>
            </a>
        </div>
    </div>
</section>

<footer class="lp-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <img src="{{ asset('images/pardis-logo.png') }}" width="36" height="36" alt="لوگوی آراد">
            <div>
                <strong>آراد</strong>
                <p>سامانه امور رفاهی، اداری و دانشجویی</p>
            </div>
        </div>

        <nav class="footer-links" aria-label="پیمایش پایین صفحه">
            <a href="#features">امکانات</a>
            <a href="#how">روش کار</a>
            <a href="#download">اپلیکیشن</a>
            <a href="{{ url('/admin') }}">ورود مدیریت</a>
        </nav>

        <p class="footer-copy">© {{ $jalaliYear }} آراد — دانشکده مهارت نیشابور</p>
    </div>
</footer>
</body>
</html>
