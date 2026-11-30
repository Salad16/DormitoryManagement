<script>
    // Apply the saved sidebar state before the page paints (avoids a flash).
    try { if (localStorage.getItem('dorm.sidebar') === '1') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
    :root{--navy:#1e3a8a;--navy-dark:#172e6e;--ink:#0f172a;--muted:#64748b;--line:#e5e7eb;--bg:#f8f9fb;--sb-w:280px;
        --bs-primary:#1e3a8a;--bs-primary-rgb:30,58,138;--bs-link-color:#1e3a8a;--bs-link-color-rgb:30,58,138;--bs-link-hover-color:#172e6e;
        --bs-body-bg:#f8f9fb;--bs-body-color:#0f172a;--bs-border-color:#e5e7eb;--bs-font-sans-serif:"Inter",system-ui,-apple-system,"Segoe UI",sans-serif}
    html.sidebar-collapsed{--sb-w:78px}
    body{background:var(--bg);font-family:var(--bs-font-sans-serif);color:var(--ink)}
    h1,h2,h3,h4,h5,.page-title,.section-title{font-family:"Outfit",var(--bs-font-sans-serif);color:var(--ink)}
    h3{font-weight:700;font-size:1.9rem;letter-spacing:-.01em}
    .page-title{font-weight:700;font-size:2.4rem;letter-spacing:-.015em;margin-bottom:1.5rem}
    .section-title{font-weight:600;font-size:1.3rem;margin:1.75rem 0 .75rem}
    a{text-decoration:none}

    /* buttons & forms */
    .btn{border-radius:.7rem;font-weight:500}
    .btn-primary{--bs-btn-bg:#1e3a8a;--bs-btn-border-color:#1e3a8a;--bs-btn-hover-bg:#172e6e;--bs-btn-hover-border-color:#172e6e;--bs-btn-active-bg:#12265c;--bs-btn-active-border-color:#12265c;--bs-btn-disabled-bg:#1e3a8a}
    .btn-outline-primary{--bs-btn-color:#1e3a8a;--bs-btn-border-color:#c7d2ee;--bs-btn-hover-bg:#1e3a8a;--bs-btn-hover-border-color:#1e3a8a;--bs-btn-active-bg:#1e3a8a;--bs-btn-active-border-color:#1e3a8a}
    .bg-primary{background-color:#1e3a8a!important}.text-primary{color:#1e3a8a!important}
    .form-control,.form-select{border-radius:.7rem;border-color:var(--line)}
    .form-control:focus,.form-select:focus{border-color:#93a8dd;box-shadow:0 0 0 .22rem rgba(30,58,138,.12)}
    .form-check-input:checked{background-color:#1e3a8a;border-color:#1e3a8a}
    .form-label{font-weight:500;font-size:.9rem}

    /* cards & tables */
    .card{border:1px solid var(--line);border-radius:1rem;background:#fff;box-shadow:none}
    .card-header{background:#fff;border-bottom:1px solid var(--line);font-weight:600;border-radius:1rem 1rem 0 0!important}
    .table{--bs-table-bg:transparent}
    .table thead th{background:#fff;color:var(--muted);border-bottom:1px solid var(--line);font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em}
    .table>:not(caption)>*>*{border-bottom-color:#f0f1f4}
    .table-hover tbody tr:hover{background:#f8f9fb}
    .page-link{color:#1e3a8a}.active>.page-link{background-color:#1e3a8a;border-color:#1e3a8a}

    /* soft pill badges */
    .badge{border-radius:999px;font-weight:600;font-size:.72rem;padding:.35em .75em;border:1px solid transparent}
    .badge.bg-success{background:#ecfdf5!important;color:#059669!important;border-color:#a7f3d0}
    .badge.bg-danger{background:#fef2f2!important;color:#dc2626!important;border-color:#fecaca}
    .badge.bg-warning{background:#fffbeb!important;color:#b45309!important;border-color:#fde68a}
    .badge.bg-secondary{background:#f1f5f9!important;color:#475569!important;border-color:#e2e8f0}
    .badge.bg-dark{background:#e2e8f0!important;color:#1e293b!important;border-color:#cbd5e1}
    .badge.bg-info{background:#ecfeff!important;color:#0e7490!important;border-color:#a5f3fc}
    .badge.bg-primary{background:#eff4ff!important;color:#1e3a8a!important;border-color:#c7d2ee}
    .badge.bg-light{background:#eff4ff!important;color:#1e3a8a!important;border-color:#c7d2ee}

    /* ---- sidebar ---- */
    .sidebar{width:var(--sb-w);position:fixed;top:0;bottom:0;left:0;z-index:1040;display:flex;flex-direction:column;overflow-y:auto;overflow-x:hidden;
        background:#fff;border-right:1px solid var(--line);transition:width .25s ease}
    .sidebar .brand-row{display:flex;align-items:center;justify-content:space-between;padding:1.5rem 1.25rem 1rem 1.5rem;min-height:76px}
    .sidebar .brand{font-family:"Outfit",sans-serif;font-weight:700;font-size:1.6rem;color:var(--navy);letter-spacing:-.02em;white-space:nowrap}
    .sb-toggle{display:none;border:0;background:transparent;color:var(--muted);width:36px;height:36px;border-radius:.6rem;font-size:1.15rem}
    .sb-toggle:hover{background:#f1f5f9;color:var(--navy)}
    .sidebar .section{font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:#94a3b8;padding:1.1rem 1.5rem .35rem;white-space:nowrap}
    .sidebar .nav{padding:0 .75rem}
    .sidebar .nav-link{color:#475569;display:flex;align-items:center;gap:.9rem;padding:.65rem .9rem;border-radius:.7rem;font-weight:500;margin-bottom:.1rem;white-space:nowrap}
    .sidebar .nav-link i{font-size:1.15rem;width:1.3rem;text-align:center;flex-shrink:0}
    .sidebar .nav-link:hover{background:#f1f5f9;color:var(--ink)}
    .sidebar .nav-link.active{background:#eff4ff;color:var(--navy);font-weight:600}
    .sidebar .user-box{margin-top:auto;margin:auto 1.25rem 0;padding:1rem 0;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:.5rem}
    .sidebar .user-info{display:block;min-width:0;color:var(--ink)}
    .sidebar .user-info strong{display:block;font-size:.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar .user-info small{color:var(--muted)}
    .sidebar .logout{border:0;background:transparent;color:var(--ink);font-size:1.2rem;width:36px;height:36px;border-radius:.6rem;flex-shrink:0}
    .sidebar .logout:hover{background:#f1f5f9}
    .content{margin-left:var(--sb-w);min-height:100vh;transition:margin-left .25s ease}
    .topbar{display:none}

    @media (min-width:992px){
        .sb-toggle{display:inline-grid;place-items:center}
        html.sidebar-collapsed .sidebar .brand{display:none!important}
        html.sidebar-collapsed .sidebar .label,
        html.sidebar-collapsed .sidebar .section,
        html.sidebar-collapsed .sidebar .user-info{display:none}
        html.sidebar-collapsed .sidebar .brand-row{justify-content:center;gap:.25rem;padding:1rem .25rem}
        html.sidebar-collapsed .sidebar .sb-toggle{width:30px;height:30px;flex-shrink:0}
        html.sidebar-collapsed .sidebar .nav-link{justify-content:center;padding:.7rem 0}
        html.sidebar-collapsed .sidebar .user-box{justify-content:center;margin:auto .5rem 0}
    }
    @media (max-width:991.98px){
        .sidebar{width:260px;transform:translateX(-100%);transition:transform .25s}
        .sidebar.open{transform:none;box-shadow:0 0 40px rgba(15,23,42,.25)}
        .content{margin-left:0}
        .topbar{display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:1030}
        .topbar strong{font-family:"Outfit",sans-serif;color:var(--navy);font-size:1.25rem}
        .page-title{font-size:1.9rem}
    }

    /* ---- dashboard ---- */
    .stat-card{padding:1.1rem 1.25rem;height:100%}
    .stat-label{font-size:.72rem;font-weight:500;text-transform:uppercase;letter-spacing:.06em;color:#475569}
    .stat-value{font-family:"Outfit",sans-serif;font-weight:700;font-size:2.4rem;line-height:1.15;color:var(--navy)}
    .stat-value.sm{font-size:1.7rem}
    .stat-value.warn{color:#b45309}.stat-value.bad{color:#dc2626}
    .floor-label{font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:#475569;margin:1.25rem 0 .5rem}
    .matrix{border-radius:.75rem;padding:.9rem;background-color:#fbfbfd;background-image:linear-gradient(#eceef3 1px,transparent 1px),linear-gradient(90deg,#eceef3 1px,transparent 1px);background-size:24px 24px}
    .matrix-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:.9rem}
    .room-card{display:block;background:#fff;border:1px solid var(--line);border-radius:1rem;padding:1rem 1.15rem;color:var(--ink);transition:box-shadow .15s,border-color .15s}
    .room-card:hover{border-color:#c7d2ee;box-shadow:0 4px 14px rgba(30,58,138,.08);color:var(--ink)}
    .room-no{font-family:"Outfit",sans-serif;font-weight:700;font-size:1.2rem}
    .room-people{min-height:2.7rem;margin-top:.9rem;font-weight:500}
    .room-people.empty{color:var(--muted);font-weight:400}
    .room-beds{font-size:.8rem;color:var(--muted)}
    .fab{position:fixed;right:2rem;bottom:2rem;z-index:1030;background:var(--navy);color:#fff;border-radius:999px;padding:.95rem 1.6rem;font-weight:600;
        box-shadow:0 10px 24px rgba(30,58,138,.35);display:inline-flex;gap:.6rem;align-items:center}
    .fab:hover{background:var(--navy-dark);color:#fff}

    /* small icon tiles (tenant portal) */
    .stat-icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;font-size:1.4rem;color:#fff;flex-shrink:0}
    .g-blue,.g-navy,.g-indigo{background:var(--navy)}.g-sky,.g-cyan{background:#3b82f6}
    .g-orange{background:#f59e0b}.g-red{background:#ef4444}
    .auth-bg{min-height:100vh;background:var(--bg)}
    .auth-brand{font-family:"Outfit",sans-serif;font-weight:700;font-size:2.2rem;color:var(--navy);letter-spacing:-.02em}
</style>
