<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1e3a8a">
    <title>Welcome · Dormly</title>
    @include('partials.styles')
    <style>
        body{min-height:100vh;background:linear-gradient(135deg,#f8f9fb 0%,#edf3ff 100%)}
        .welcome-shell{max-width:1240px;margin:auto;padding:1.5rem clamp(1rem,4vw,3rem) 3rem}
        .welcome-nav{display:flex;align-items:center;justify-content:space-between;padding:.4rem 0 1.5rem}
        .welcome-brand{display:inline-flex;align-items:center;gap:.65rem;color:var(--navy-dark);font:700 1.35rem "Outfit",sans-serif;letter-spacing:-.03em}
        .welcome-brand i{font-size:1.6rem;color:var(--navy)}
        .welcome-nav-actions{display:flex;align-items:center;gap:.7rem}
        .welcome-hero{display:grid;grid-template-columns:minmax(0,.95fr) minmax(0,1.05fr);align-items:center;gap:clamp(1.5rem,4vw,4rem);min-height:min(690px,calc(100vh - 90px));padding:clamp(1rem,3vw,2.5rem) 0}
        .welcome-copy{max-width:540px;padding:1rem 0}
        .welcome-eyebrow{display:inline-flex;align-items:center;gap:.5rem;margin-bottom:1.2rem;padding:.45rem .8rem;border:1px solid #d8e1f2;border-radius:999px;background:#fff;color:var(--navy);font-size:.77rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
        .welcome-eyebrow i{font-size:.95rem}
        .welcome-title{margin:0 0 1.1rem;color:#172e6e;font:700 clamp(2.6rem,5.2vw,4.6rem)/1.04 "Outfit",sans-serif;letter-spacing:-.045em}
        .welcome-title span{color:#3157ad}
        .welcome-description{max-width:500px;margin:0 0 1.8rem;color:#59677e;font-size:1.08rem;line-height:1.8}
        .welcome-cta{display:flex;flex-wrap:wrap;align-items:center;gap:.8rem}
        .welcome-cta .btn{padding:.8rem 1.25rem}
        .welcome-note{display:flex;align-items:center;gap:.55rem;margin-top:1.3rem;color:#718096;font-size:.86rem}
        .welcome-note i{color:#3157ad}
        .welcome-art{position:relative;min-width:0}
        .welcome-art::before{position:absolute;inset:7% 2% 4% 7%;z-index:0;border-radius:2rem;background:linear-gradient(145deg,#dce8ff,#c9d8f5);content:"";transform:rotate(2deg)}
        .welcome-art img{position:relative;z-index:1;display:block;width:100%;filter:drop-shadow(0 26px 38px rgba(23,46,110,.16))}
        .welcome-caption{position:absolute;right:0;bottom:4%;z-index:2;display:flex;align-items:center;gap:.7rem;max-width:240px;padding:.85rem 1rem;border:1px solid rgba(216,225,242,.9);border-radius:1rem;background:rgba(255,255,255,.94);box-shadow:0 12px 32px rgba(23,46,110,.1);color:#172e6e;font-size:.88rem;font-weight:600}
        .welcome-caption i{font-size:1.35rem;color:#3157ad}
        @media(max-width:767.98px){.welcome-shell{padding-top:1rem}.welcome-nav{padding-bottom:.5rem}.welcome-hero{grid-template-columns:1fr;gap:1rem;min-height:unset;padding-top:2rem}.welcome-copy{padding:.5rem 0 0}.welcome-title{font-size:clamp(2.7rem,12vw,4rem)}.welcome-description{font-size:1rem}.welcome-art{max-width:600px;margin:0 auto}.welcome-caption{right:1%;bottom:3%;font-size:.8rem}.welcome-nav-actions{gap:.45rem}.welcome-nav-actions .btn{padding:.55rem .8rem}}
        @media(max-width:380px){.welcome-brand{font-size:1.15rem}.welcome-nav-actions .btn{font-size:.85rem}.welcome-caption{max-width:205px;padding:.65rem .75rem}}
    </style>
</head>
<body>
    <div class="welcome-shell">
        <header class="welcome-nav">
            <a href="{{ route('home') }}" class="welcome-brand"><i class="bi bi-house-heart-fill"></i><span>Dormly</span></a>
            <nav class="welcome-nav-actions" aria-label="Account">
                <a href="{{ route('login') }}" class="btn btn-outline-primary">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Create account</a>
            </nav>
        </header>

        <main class="welcome-hero">
            <section class="welcome-copy">
                <div class="welcome-eyebrow"><i class="bi bi-house-heart"></i> Your place to feel at home</div>
                <h1 class="welcome-title">A better place to <span>live and grow.</span></h1>
                <p class="welcome-description">Welcome to Dormly, a place to settle in, focus on your goals, and feel part of a community. Our resident portal makes it easy to keep up with your room, bills, and dorm updates in one place.</p>
                <div class="welcome-cta">
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Sign in <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg">Register as a tenant</a>
                </div>
                <div class="welcome-note"><i class="bi bi-shield-check"></i><span>Resident information and services, together in one place.</span></div>
            </section>

            <div class="welcome-art">
                <img src="{{ asset('dormitory-welcome.svg') }}" alt="Illustration of a welcoming dormitory building with windows, trees, and a front entrance">
                <div class="welcome-caption"><i class="bi bi-door-open"></i><span>A welcoming space to call home</span></div>
            </div>
        </main>
    </div>
</body>
</html>
