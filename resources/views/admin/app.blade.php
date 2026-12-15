<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản trị — VELNORA DAILY</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="/assets/logo-mark.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
<style>
:root{
  --ivory:#F7F4EF; --beige:#E5DDD2; --taupe:#B6A697; --charcoal:#393630; --black:#171717; --white:#FFFFFF;
  --muted:#71665B; --border:#E3DAD0; --success:#3E7C4F; --warning:#B07D2B; --danger:#B3261E;
  --font:'Be Vietnam Pro',system-ui,sans-serif; --serif:'Playfair Display',serif;
  --sidebar:264px; --sidebar-mini:72px; --header:64px; --radius:14px;
  --shadow:0 12px 32px rgba(57,54,48,.10);
}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:var(--font);background:var(--ivory);color:var(--charcoal);font-size:15px;line-height:1.6}
button{font-family:inherit;cursor:pointer}
input{font-family:inherit}
a{color:inherit;text-decoration:none}
:focus-visible{outline:2px solid var(--taupe);outline-offset:2px}

/* ---------- Boot / skeleton ---------- */
.boot{min-height:100vh;display:grid;place-items:center;padding:24px}
.boot-card{width:min(420px,100%);background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:40px 36px;box-shadow:var(--shadow);text-align:center}
.skel{border-radius:8px;background:linear-gradient(100deg,var(--beige) 40%,#EFE9E0 50%,var(--beige) 60%);background-size:200% 100%;animation:skel 1.4s infinite}
@keyframes skel{to{background-position:-200% 0}}

/* ---------- Login ---------- */
.login-wrap{min-height:100vh;display:grid;grid-template-columns:1.05fr 1fr}
.login-art{background:var(--beige) url('/assets/editorial.jpg') center/cover no-repeat;position:relative;min-height:320px}
.login-art::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(23,23,23,.05),rgba(23,23,23,.38))}
.login-art .quote{position:absolute;left:48px;bottom:44px;z-index:1;color:#F5EBDD;max-width:420px}
.login-art .quote .serif{font-family:var(--serif);font-size:34px;line-height:1.25;font-style:italic}
.login-art .quote p{font-size:13px;letter-spacing:.14em;text-transform:uppercase;margin-top:10px}
.login-side{display:grid;place-items:center;padding:40px 24px}
.login-card{width:min(400px,100%)}
.login-card img.logo{height:44px;width:auto;display:block;margin-bottom:8px}
.eyebrow{font-size:12px;letter-spacing:.22em;text-transform:uppercase;color:var(--taupe);font-weight:600}
.login-card h1{font-family:var(--serif);font-size:32px;font-weight:600;color:var(--black);margin:6px 0 4px}
.login-card .sub{color:var(--muted);font-size:14px;margin-bottom:28px}
.field{margin-bottom:16px}
.field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
.field input{width:100%;padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:var(--white);font-size:15px;color:var(--charcoal)}
.field input:focus{border-color:var(--taupe);outline:none;box-shadow:0 0 0 3px rgba(182,166,151,.25)}
.field .err{display:none;color:var(--danger);font-size:13px;margin-top:6px}
.field.invalid input{border-color:var(--danger)}
.field.invalid .err{display:block}
.pw-wrap{position:relative}
.pw-wrap button{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);font-size:13px;padding:6px}
.remember{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--muted);margin:4px 0 20px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:1px solid transparent;border-radius:10px;padding:12px 20px;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;transition:background .2s,color .2s}
.btn-primary{background:var(--charcoal);color:var(--ivory);width:100%}
.btn-primary:hover{background:var(--black)}
.btn-primary:disabled{opacity:.55;cursor:not-allowed}
.btn-ghost{background:transparent;border-color:var(--border);color:var(--charcoal)}
.btn-ghost:hover{background:var(--beige)}
.btn-danger{background:var(--danger);color:#fff}
.alert{display:none;border-radius:10px;padding:12px 14px;font-size:14px;margin-bottom:16px}
.alert.show{display:block}
.alert-error{background:#FBEAE8;color:var(--danger);border:1px solid #F0C6C2}
.login-note{margin-top:20px;font-size:13px;color:var(--muted);text-align:center}
.login-note a{text-decoration:underline}

/* ---------- Layout ---------- */
.layout{display:none;min-height:100vh}
.layout.on{display:block}
.sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar);background:var(--white);border-right:1px solid var(--border);display:flex;flex-direction:column;z-index:40;transition:transform .25s,width .25s}
.sidebar-head{height:var(--header);display:flex;align-items:center;gap:10px;padding:0 20px;border-bottom:1px solid var(--border)}
.sidebar-head img{height:30px;width:auto}
.sidebar-head .tag{font-size:10px;letter-spacing:.24em;text-transform:uppercase;color:var(--taupe);font-weight:700;border:1px solid var(--beige);border-radius:999px;padding:3px 8px;white-space:nowrap}
.nav{flex:1;overflow-y:auto;padding:16px 12px 24px}
.nav-group{font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:var(--taupe);font-weight:700;padding:16px 10px 6px}
.nav-item{display:flex;align-items:center;gap:10px;width:100%;text-align:left;background:none;border:none;border-radius:10px;padding:9px 10px;font-size:14px;color:var(--charcoal)}
.nav-item:hover{background:var(--ivory)}
.nav-item.active{background:var(--beige);color:var(--black);font-weight:600}
.nav-item .ic{width:18px;text-align:center;flex:none;color:var(--muted)}
.nav-item .phase{margin-left:auto;font-size:10px;color:var(--muted);background:var(--ivory);border:1px solid var(--border);border-radius:999px;padding:1px 7px;white-space:nowrap}
.nav-empty{padding:12px 10px;color:var(--muted);font-size:13px}
.sidebar-foot{border-top:1px solid var(--border);padding:14px 20px;font-size:12px;color:var(--muted)}
.main{margin-left:var(--sidebar);min-height:100vh;display:flex;flex-direction:column;transition:margin .25s}
.topbar{height:var(--header);position:sticky;top:0;z-index:30;background:rgba(247,244,239,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:16px;padding:0 28px}
.hamburger{display:none;background:none;border:1px solid var(--border);border-radius:10px;width:40px;height:40px;font-size:18px}
.crumb{font-size:13px;color:var(--muted);white-space:nowrap}
.crumb b{color:var(--black);font-weight:600}
.search{margin-left:auto;position:relative}
.search input{width:260px;max-width:38vw;padding:10px 14px 10px 36px;border:1px solid var(--border);border-radius:999px;background:var(--white);font-size:14px}
.search input:focus{border-color:var(--taupe);outline:none;box-shadow:0 0 0 3px rgba(182,166,151,.25)}
.search .ic{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--muted)}
.icon-btn{position:relative;width:40px;height:40px;border-radius:50%;border:1px solid var(--border);background:var(--white);font-size:17px;display:grid;place-items:center}
.icon-btn .dot{position:absolute;top:9px;right:10px;width:8px;height:8px;border-radius:50%;background:var(--danger);display:none}
.user-chip{display:flex;align-items:center;gap:10px;background:none;border:none;text-align:left;padding:4px;border-radius:12px}
.avatar{width:38px;height:38px;border-radius:50%;background:var(--charcoal);color:var(--ivory);display:grid;place-items:center;font-weight:700;font-size:14px;flex:none}
.user-chip .who{line-height:1.3}
.user-chip .who b{display:block;font-size:14px;color:var(--black);max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.user-chip .who span{font-size:12px;color:var(--muted)}
.dropdown{position:absolute;top:calc(var(--header) - 6px);right:28px;width:min(380px,92vw);max-height:80vh;overflow-y:auto;background:var(--white);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);padding:10px;display:none;z-index:50}
.dropdown.on{display:block}
.dropdown h3{font-size:13px;letter-spacing:.12em;text-transform:uppercase;color:var(--taupe);padding:6px 10px}
.dropdown .empty{padding:14px 10px;color:var(--muted);font-size:14px}
.dropdown button,.dropdown a{display:flex;width:100%;align-items:center;gap:10px;background:none;border:none;text-align:left;padding:10px;border-radius:10px;font-size:14px;color:var(--charcoal)}
.dropdown button:hover,.dropdown a:hover{background:var(--ivory)}
.content{flex:1;padding:32px 28px 48px;max-width:1280px;width:100%;margin:0 auto}
.page-head{margin-bottom:24px}
.page-head h1{font-family:var(--serif);font-size:34px;font-weight:600;color:var(--black);line-height:1.2}
.page-head p{color:var(--muted);margin-top:4px;max-width:720px}
.card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:28px;box-shadow:0 2px 10px rgba(57,54,48,.04)}
.card h2{font-family:var(--serif);font-size:22px;color:var(--black);margin-bottom:8px}
.card p{color:var(--muted)}
.phase-badge{display:inline-block;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--warning);background:#FBF3E2;border:1px solid #EBD9B4;border-radius:999px;padding:4px 10px;margin-bottom:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:16px}
.mini-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px}
.mini-card h3{font-size:15px;color:var(--black);margin-bottom:4px}
.mini-card p{font-size:13.5px;color:var(--muted)}
.kv{display:grid;grid-template-columns:180px 1fr;gap:10px 20px;margin-top:8px}
.kv dt{color:var(--muted);font-size:13.5px}
.kv dd{font-weight:500;word-break:break-word}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{font-size:12px;background:var(--ivory);border:1px solid var(--border);border-radius:999px;padding:3px 10px}
.overlay{display:none;position:fixed;inset:0;background:rgba(23,23,23,.45);z-index:35}
.overlay.on{display:block}

/* ---------- Toast / modal ---------- */
.toasts{position:fixed;right:20px;bottom:20px;z-index:80;display:flex;flex-direction:column;gap:10px}
.toast{background:var(--charcoal);color:var(--ivory);border-radius:12px;padding:13px 18px;font-size:14px;box-shadow:var(--shadow);max-width:min(360px,90vw)}
.toast.error{background:var(--danger)}
.modal-wrap{display:none;position:fixed;inset:0;z-index:70;background:rgba(23,23,23,.45);place-items:center;padding:20px}
.modal-wrap.on{display:grid}
.modal{background:var(--white);border-radius:var(--radius);padding:28px;width:min(420px,100%);box-shadow:var(--shadow)}
.modal h2{font-family:var(--serif);font-size:22px;color:var(--black);margin-bottom:8px}
.modal p{color:var(--muted);margin-bottom:22px}
.modal .actions{display:flex;gap:10px;justify-content:flex-end}
.modal .btn{width:auto}


/* ---------- Dashboard (Giai đoạn 2) ---------- */
.dash-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:18px}
.dash-filters .spacer{flex:1}
.preset-btn{border:1px solid var(--border);background:var(--white);border-radius:999px;padding:8px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.preset-btn.active{background:var(--charcoal);color:var(--ivory);border-color:var(--charcoal)}
.dash-filters input[type=date]{border:1px solid var(--border);border-radius:10px;padding:8px 10px;background:var(--white);font-size:13px}
.dash-updated{font-size:12.5px;color:var(--muted)}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:16px}
.stat-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:18px}
.stat-card .lbl{font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);font-weight:700;display:flex;justify-content:space-between}
.stat-card .val{font-family:var(--serif);font-size:27px;color:var(--black);margin:6px 0 2px;line-height:1.2;word-break:break-word}
.stat-card .sub{font-size:12.5px;color:var(--muted)}
.delta{font-weight:700;font-size:12.5px}
.delta.up{color:var(--success)} .delta.down{color:var(--danger)} .delta.flat{color:var(--muted)}
.dash-grid{display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-bottom:16px}
.dash-grid.eq{grid-template-columns:1fr 1fr}
.panel{background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:22px;min-width:0}
.panel-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.panel-head h2{font-family:var(--serif);font-size:20px;color:var(--black)}
.panel-head .spacer{flex:1}
.panel-head select{border:1px solid var(--border);border-radius:10px;padding:7px 10px;background:var(--white);font-size:13px}
.seg{display:inline-flex;border:1px solid var(--border);border-radius:999px;overflow:hidden}
.seg button{border:none;background:var(--white);padding:7px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.seg button.active{background:var(--charcoal);color:var(--ivory)}
.chart-wrap{overflow-x:auto}
.chart-wrap svg{min-width:520px;width:100%;height:auto;display:block}
.status-row{display:grid;grid-template-columns:130px 1fr 64px;gap:10px;align-items:center;width:100%;background:none;border:none;padding:7px 6px;border-radius:10px;text-align:left;font-size:13.5px}
.status-row:hover{background:var(--ivory)}
.status-bar{height:10px;background:var(--beige);border-radius:999px;overflow:hidden}
.status-bar i{display:block;height:100%;border-radius:999px}
.tbl-wrap{overflow-x:auto}
table.tbl{width:100%;border-collapse:collapse;font-size:13.5px;min-width:560px}
.tbl th{text-align:left;color:var(--muted);font-size:11.5px;letter-spacing:.08em;text-transform:uppercase;padding:8px 10px;border-bottom:1px solid var(--border);white-space:nowrap}
.tbl td{padding:9px 10px;border-bottom:1px solid var(--ivory);vertical-align:middle}
.tbl tr:last-child td{border-bottom:none}
.tbl .num{text-align:right;white-space:nowrap}
.tbl th.num{text-align:right}
.prod-cell{display:flex;align-items:center;gap:10px;min-width:180px}
.prod-cell img{width:40px;height:48px;object-fit:cover;border-radius:8px;background:var(--beige);flex:none}
.prod-cell b{color:var(--black);font-weight:600;display:block;line-height:1.35}
.prod-cell span{color:var(--muted);font-size:12px}
.pill{display:inline-block;font-size:11.5px;font-weight:700;border-radius:999px;padding:2px 9px;white-space:nowrap}
.pill.ok{background:#E7F2EA;color:var(--success)} .pill.warn{background:#FBF3E2;color:var(--warning)}
.pill.bad{background:#FBEAE8;color:var(--danger)} .pill.mut{background:var(--ivory);color:var(--muted);border:1px solid var(--border)}
.empty-box{padding:26px 10px;text-align:center;color:var(--muted);font-size:14px}
.kv2{display:grid;grid-template-columns:1fr auto;gap:8px 16px;font-size:14px}
.kv2 dt{color:var(--muted)} .kv2 dd{font-weight:600;color:var(--black);text-align:right}
.link-btn{background:none;border:none;color:var(--charcoal);font-weight:600;text-decoration:underline;font-size:13.5px;padding:0}
@media (max-width:1024px){.dash-grid,.dash-grid.eq{grid-template-columns:1fr}}


/* ---------- Product Management (Giai đoạn 3) ---------- */
.toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px}
.toolbar .spacer{flex:1}
.input,select.input,textarea.input{border:1px solid var(--border);border-radius:10px;padding:10px 12px;background:var(--white);font-size:14px;color:var(--charcoal);font-family:inherit}
.input:focus{border-color:var(--taupe);outline:none;box-shadow:0 0 0 3px rgba(182,166,151,.25)}
.toolbar input[type=search]{min-width:220px}
.btn-sm{padding:8px 14px;font-size:12px;width:auto}
.btn[disabled]{opacity:.55;cursor:not-allowed}
.bulk-bar{display:none;flex-wrap:wrap;gap:10px;align-items:center;background:var(--beige);border:1px solid var(--border);border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:14px}
.bulk-bar.on{display:flex}
.pager{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:16px;font-size:14px;color:var(--muted)}
.pager .spacer{flex:1}
.row-actions{display:flex;gap:6px;flex-wrap:wrap}
.icon-act{border:1px solid var(--border);background:var(--white);border-radius:8px;padding:6px 10px;font-size:12.5px;font-weight:600;color:var(--charcoal)}
.icon-act:hover{background:var(--ivory)}
.icon-act.danger{color:var(--danger)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-grid .full{grid-column:1/-1}
.f-field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
.f-field .input{width:100%}
.f-field .hint{font-size:12.5px;color:var(--muted);margin-top:4px}
.f-field .err{color:var(--danger);font-size:12.5px;margin-top:4px}
.checks{display:flex;flex-wrap:wrap;gap:8px}
.checks label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--border);border-radius:999px;padding:6px 12px;font-size:13px;font-weight:500;background:var(--white);cursor:pointer}
.section-title{font-family:var(--serif);font-size:20px;color:var(--black);margin:26px 0 12px}
.img-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px}
.img-card{border:1px solid var(--border);border-radius:12px;padding:10px;background:var(--white)}
.img-card img{width:100%;height:150px;object-fit:cover;border-radius:8px;background:var(--beige)}
.img-card .input{width:100%;margin-top:8px;padding:7px 9px;font-size:13px}
.img-card .acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.drop{border:1.5px dashed var(--taupe);border-radius:12px;padding:22px;text-align:center;color:var(--muted);background:var(--ivory);margin-bottom:14px}
.var-table input,.var-table select{width:100%;min-width:96px}
@media (max-width:768px){.form-grid{grid-template-columns:1fr}.toolbar input[type=search]{min-width:0;flex:1}}


/* ---------- Order Management (Giai đoạn 6) ---------- */
.tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.tab-btn{border:1px solid var(--border);background:var(--white);border-radius:999px;padding:8px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.tab-btn:hover{background:var(--ivory)}
.tab-btn.active{background:var(--charcoal);color:var(--ivory);border-color:var(--charcoal)}
.tab-count{font-size:11.5px;background:var(--beige);color:var(--charcoal);border-radius:999px;padding:1px 7px;margin-left:4px}
.tab-btn.active .tab-count{background:rgba(247,244,239,.25);color:var(--ivory)}
.sub-title{font-size:13px;letter-spacing:.1em;text-transform:uppercase;color:var(--taupe);font-weight:700;margin-bottom:10px}
.timeline{list-style:none;margin-top:6px}
.timeline li{position:relative;padding:8px 0 8px 22px;border-left:2px solid var(--beige);font-size:14px}
.timeline li::before{content:'';position:absolute;left:-6px;top:15px;width:10px;height:10px;border-radius:50%;background:var(--taupe)}
.timeline li span{color:var(--muted);font-size:13px}
@media print{
  .sidebar,.topbar,.overlay,.toasts,.modal-wrap,.no-print{display:none!important}
  .main{margin-left:0}
  .content{padding:0;max-width:none}
  body{background:#fff}
  .panel{border:none;box-shadow:none;padding:12px 0}
}

/* ---------- Responsive ---------- */
@media (max-width:1024px){
  .sidebar{width:var(--sidebar-mini)}
  .sidebar-head{justify-content:center;padding:0 8px}
  .sidebar-head img,.sidebar-head .tag,.nav-group,.nav-item .label,.nav-item .phase,.sidebar-foot{display:none}
  .nav-item{justify-content:center;padding:12px 0}
  .main{margin-left:var(--sidebar-mini)}
  .login-wrap{grid-template-columns:1fr}
  .login-art{min-height:220px}
  .login-art .quote{left:28px;bottom:24px}
  .login-art .quote .serif{font-size:26px}
}
@media (max-width:768px){
  .sidebar{width:var(--sidebar);transform:translateX(-100%)}
  .sidebar.open{transform:none;box-shadow:var(--shadow)}
  .sidebar-head{justify-content:flex-start;padding:0 20px}
  .sidebar-head img,.sidebar-head .tag,.nav-group,.nav-item .label,.nav-item .phase,.sidebar-foot{display:block}
  .nav-item{justify-content:flex-start;padding:9px 10px}
  .main{margin-left:0}
  .hamburger{display:grid;place-items:center}
  .topbar{padding:0 16px;gap:10px}
  .crumb{display:none}
  .search input{width:150px}
  .user-chip .who{display:none}
  .content{padding:24px 16px 40px}
  .kv{grid-template-columns:1fr;gap:2px 0}
  .kv dd{margin-bottom:8px}
}
</style>
</head>
<body>

<div id="boot" class="boot" aria-live="polite">
  <div class="boot-card">
    <div class="skel" style="height:36px;width:180px;margin:0 auto 18px"></div>
    <div class="skel" style="height:14px;margin-bottom:10px"></div>
    <div class="skel" style="height:14px;width:70%;margin:0 auto"></div>
    <p style="margin-top:18px;color:var(--muted);font-size:14px">Đang kiểm tra phiên đăng nhập quản trị…</p>
  </div>
</div>

<div id="login" style="display:none">
  <div class="login-wrap">
    <div class="login-art" aria-hidden="true">
      <div class="quote">
        <div class="serif">Simplicity is the New Elegance.</div>
        <p>VelNora Daily — Everyday Style</p>
      </div>
    </div>
    <div class="login-side">
      <form class="login-card" id="login-form" novalidate>
        <img class="logo" src="/assets/logo-wordmark.png" alt="VELNORA DAILY">
        <div class="eyebrow">Khu vực quản trị</div>
        <h1>Đăng nhập Admin</h1>
        <p class="sub">Chỉ tài khoản nhân sự được cấp quyền mới truy cập được hệ thống quản trị.</p>
        <div class="alert alert-error" id="login-alert" role="alert"></div>
        <div class="field" id="f-login">
          <label for="login-id">Email hoặc số điện thoại</label>
          <input id="login-id" name="login" type="text" autocomplete="username" placeholder="admin@velnoradaily.vn">
          <div class="err">Vui lòng nhập email hợp lệ hoặc số điện thoại gồm 10 chữ số.</div>
        </div>
        <div class="field" id="f-password">
          <label for="login-password">Mật khẩu</label>
          <div class="pw-wrap">
            <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="••••••••">
            <button type="button" id="pw-toggle" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
          </div>
          <div class="err">Vui lòng nhập mật khẩu.</div>
        </div>
        <label class="remember"><input type="checkbox" id="login-remember"> Ghi nhớ đăng nhập (30 ngày)</label>
        <button class="btn btn-primary" id="login-submit" type="submit">Đăng nhập</button>
        <p class="login-note">Khách hàng mua sắm tại <a href="/">trang cửa hàng</a>. Quên mật khẩu: dùng chức năng quên mật khẩu ở trang cửa hàng.</p>
      </form>
    </div>
  </div>
</div>

<div id="layout" class="layout">
  <aside class="sidebar" id="sidebar" aria-label="Điều hướng quản trị">
    <div class="sidebar-head">
      <img src="/assets/logo-wordmark.png" alt="VELNORA DAILY">
      <span class="tag">Quản trị</span>
    </div>
    <nav class="nav" id="nav"></nav>
    <div class="sidebar-foot">VELNORA DAILY Admin<br>Quản trị hệ thống</div>
  </aside>
  <div class="overlay" id="overlay"></div>

  <div class="main">
    <header class="topbar">
      <button class="hamburger" id="hamburger" aria-label="Mở menu quản trị">☰</button>
      <nav class="crumb" aria-label="Breadcrumb">Quản trị / <b id="crumb-current">Tổng quan</b></nav>
      <div class="search">
        <span class="ic" aria-hidden="true">⌕</span>
        <input id="menu-search" type="search" placeholder="Tìm chức năng…" aria-label="Tìm chức năng quản trị">
      </div>
      <button class="icon-btn" id="bell" aria-label="Thông báo">🔔<span class="dot"></span></button>
      <button class="user-chip" id="user-chip" aria-haspopup="menu">
        <span class="avatar" id="avatar">V</span>
        <span class="who"><b id="user-name">—</b><span id="user-role">—</span></span>
      </button>
      <div class="dropdown" id="bell-menu" role="menu">
        <h3>Thông báo</h3>
        <div class="empty">Đang tải thông báo…</div>
      </div>
      <div class="dropdown" id="user-menu" role="menu">
        <h3>Tài khoản</h3>
        <button type="button" data-go="profile">Hồ sơ cá nhân</button>
        <a href="/">Về trang cửa hàng</a>
        <button type="button" id="logout-btn">Đăng xuất</button>
      </div>
    </header>
    <main class="content" id="content" tabindex="-1"></main>
  </div>
</div>

<div class="modal-wrap" id="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <div class="modal">
    <h2 id="modal-title">Đăng xuất?</h2>
    <p>Phiên đăng nhập quản trị trên thiết bị này sẽ bị thu hồi ngay lập tức.</p>
    <div class="actions">
      <button class="btn btn-ghost" id="modal-cancel" type="button">Hủy</button>
      <button class="btn btn-danger" id="modal-confirm" type="button">Đăng xuất</button>
    </div>
  </div>
</div>
<div class="toasts" id="toasts" aria-live="polite"></div>

<script>
(function(){
'use strict';
var TOKEN_KEY='velnora_admin_token';
var state={user:null,permissions:[],route:'dashboard',query:''};

/* Menu theo Master Prompt; perm = quyền backend yêu cầu, phase = giai đoạn triển khai UI. */
var MENU=[
 {group:'Tổng quan',items:[
   {id:'dashboard',label:'Dashboard',icon:'▦',perm:'dashboard.view',phase:2}]},
 {group:'Kinh doanh',items:[
   {id:'orders',label:'Đơn hàng',icon:'▤',perm:'orders.view',phase:6},
   {id:'customers',label:'Khách hàng',icon:'◎',perm:'customers.view',phase:7},
   {id:'payments',label:'Thanh toán',icon:'▣',perm:'payments.view',phase:6},
   {id:'shipping',label:'Vận chuyển',icon:'➤',perm:'shipping.manage',phase:6},
   {id:'coupons',label:'Mã giảm giá',icon:'%',perm:'coupons.manage',phase:6},
   {id:'reviews',label:'Đánh giá',icon:'★',perm:'reviews.moderate',phase:6}]},
 {group:'Sản phẩm',items:[
   {id:'products',label:'Danh sách sản phẩm',icon:'▥',perm:'products.view',phase:3},
   {id:'product-create',label:'Thêm sản phẩm',icon:'＋',perm:'products.create',phase:3},
   {id:'categories',label:'Danh mục',icon:'☰',perm:'categories.manage',phase:4},
   {id:'brands',label:'Thương hiệu',icon:'◆',perm:'brands.manage',phase:4},
   {id:'colors',label:'Màu sắc',icon:'●',perm:'colors.manage',phase:4},
   {id:'sizes',label:'Kích thước',icon:'↔',perm:'sizes.manage',phase:4},
   {id:'collections',label:'Bộ sưu tập',icon:'❖',perm:'collections.manage',phase:4},
   {id:'inventory',label:'Tồn kho',icon:'▦',perm:'inventory.view',phase:5}]},
 {group:'Quản lý',items:[
   {id:'staff',label:'Nhân viên',icon:'◎',perm:'users.manage',phase:8},
   {id:'roles',label:'Vai trò',icon:'⚑',perm:'roles.manage',phase:8},
   {id:'permissions',label:'Phân quyền',icon:'⚿',perm:'roles.manage',phase:8},
   {id:'accounts',label:'Tài khoản',icon:'◉',perm:'users.manage',phase:8}]},
 {group:'Báo cáo',items:[
   {id:'report-revenue',label:'Báo cáo doanh thu',icon:'↗',perm:'reports.view',phase:9},
   {id:'report-orders',label:'Báo cáo đơn hàng',icon:'▤',perm:'reports.view',phase:9},
   {id:'report-products',label:'Báo cáo sản phẩm',icon:'▥',perm:'reports.view',phase:9},
   {id:'report-inventory',label:'Báo cáo tồn kho',icon:'▦',perm:'reports.view',phase:9}]},
 {group:'Hệ thống',items:[
   {id:'notifications',label:'Thông báo',icon:'🔔',perm:'dashboard.view',phase:9},
   {id:'audit-logs',label:'Nhật ký kiểm toán',icon:'☰',perm:'audit.view',phase:9},
   {id:'settings',label:'Cài đặt',icon:'⚙',perm:'settings.manage',phase:9},
   {id:'content',label:'Nội dung',icon:'▤',perm:'content.manage',phase:9},
   {id:'profile',label:'Hồ sơ cá nhân',icon:'◎',perm:null,phase:1},
   {id:'logout',label:'Đăng xuất',icon:'⎋',perm:null,phase:1}]}
];
var ALL_ITEMS=[]; MENU.forEach(function(g){g.items.forEach(function(i){i.group=g.group;ALL_ITEMS.push(i);});});

function $(id){return document.getElementById(id);}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function toast(msg,isError){
  var t=document.createElement('div');t.className='toast'+(isError?' error':'');t.textContent=msg;
  $('toasts').appendChild(t);setTimeout(function(){t.remove();},4200);
}
function token(){return localStorage.getItem(TOKEN_KEY);}
function api(path,opts){
  opts=opts||{};var headers={'Accept':'application/json','Content-Type':'application/json'};
  if(token())headers['Authorization']='Bearer '+token();
  return fetch('/api/v1'+path,{method:opts.method||'GET',headers:headers,body:opts.body?JSON.stringify(opts.body):undefined})
    .then(function(r){return r.json().catch(function(){return {};}).then(function(j){return {status:r.status,body:j};});});
}
function can(perm){return !perm||state.permissions.indexOf(perm)>-1;}
function visibleItems(){return ALL_ITEMS.filter(function(i){return can(i.perm);});}

function showLogin(message){
  state.user=null;state.permissions=[];
  $('boot').style.display='none';$('layout').classList.remove('on');$('login').style.display='block';
  if(message){var a=$('login-alert');a.textContent=message;a.classList.add('show');}
  $('login-id').focus();
}
function showLayout(){
  $('boot').style.display='none';$('login').style.display='none';$('layout').classList.add('on');
  var u=state.user;
  $('user-name').textContent=u.name;
  $('user-role').textContent=(u.roles&&u.roles[0])||'Nhân sự';
  $('avatar').textContent=(u.name||'V').trim().split(/\s+/).map(function(w){return w[0];}).slice(-2).join('').toUpperCase();
  renderNav();renderPage();loadNotifications();
}
function renderNav(){
  var q=state.query.trim().toLowerCase(),html='',any=false;
  MENU.forEach(function(g){
    var items=g.items.filter(function(i){return can(i.perm)&&(!q||i.label.toLowerCase().indexOf(q)>-1);});
    if(!items.length)return;any=true;
    html+='<div class="nav-group">'+esc(g.group)+'</div>';
    items.forEach(function(i){
      html+='<button type="button" class="nav-item'+(state.route===i.id?' active':'')+'" data-route="'+i.id+'" title="'+esc(i.label)+'">'
        +'<span class="ic" aria-hidden="true">'+i.icon+'</span><span class="label">'+esc(i.label)+'</span>'
        +(i.phase>9?'<span class="phase">GĐ '+i.phase+'</span>':'')+'</button>';
    });
  });
  $('nav').innerHTML=any?html:'<div class="nav-empty">Không có chức năng nào khớp tìm kiếm hoặc quyền của bạn.</div>';
  Array.prototype.forEach.call($('nav').querySelectorAll('[data-route]'),function(b){
    b.addEventListener('click',function(){go(b.getAttribute('data-route'));});
  });
}
function go(route){
  if(route==='logout'){openLogout();return;}
  var internal=['product-edit','product-detail'].indexOf(route)>-1&&can('products.view');
  if(!internal&&!visibleItems().some(function(i){return i.id===route;})){toast('Bạn không có quyền truy cập chức năng này.',true);return;}
  if(route==='customers'&&typeof cus!=='undefined'){cus.view='list';cus.editing=false;}
  if(route==='staff'&&typeof stf!=='undefined'){stf.view='list';stf.form=null;stf.detail=null;}
  state.route=route;
  if(location.hash!=='#/'+route)history.replaceState(null,'','#/'+route);
  closeSidebar();renderNav();renderPage();$('content').focus();
}
function pageHead(item,desc){
  $('crumb-current').textContent=item?item.label:'Tổng quan';
  return '<div class="page-head"><div class="eyebrow">'+esc(item?item.group:'Tổng quan')+'</div><h1>'+esc(item?item.label:'Tổng quan')+'</h1><p>'+esc(desc)+'</p></div>';
}
/* ---------- Dashboard (Giai đoạn 2): dữ liệu thật từ /admin/dashboard ---------- */
var dash={preset:'30d',from:'',to:'',chart:'line',top:5,data:null,loading:false,error:null,updated:null,orderStatus:null};
var PRESETS=[['today','Hôm nay'],['7d','7 ngày'],['30d','30 ngày'],['month','Tháng này'],['last_month','Tháng trước'],['year','Năm nay'],['custom','Tùy chọn']];
var STATUS_COLORS={pending:'#B07D2B',confirmed:'#7A8B6F',processing:'#A58B72',shipping:'#5B7C99',delivered:'#3E7C4F',completed:'#2F5D3A',cancelled:'#B3261E',delivery_failed:'#C05A2E',returned:'#71665B'};
function fmtMoney(v){return v==null?'—':new Intl.NumberFormat('vi-VN').format(Math.round(v))+'₫';}
function fmtNum(v){return new Intl.NumberFormat('vi-VN').format(v||0);}
function deltaHTML(pct){
  if(pct==null)return '<span class="delta flat">kỳ trước: 0</span>';
  var cls=pct>0?'up':(pct<0?'down':'flat'),arrow=pct>0?'▲':(pct<0?'▼':'■');
  return '<span class="delta '+cls+'">'+arrow+' '+Math.abs(pct).toLocaleString('vi-VN')+'%</span> <span class="sub">so với kỳ trước</span>';
}
function loadDashboard(){
  dash.loading=true;dash.error=null;renderDashboard();
  var qs='?preset='+encodeURIComponent(dash.preset)+'&top_limit='+dash.top;
  if(dash.preset==='custom')qs+='&from='+encodeURIComponent(dash.from)+'&to='+encodeURIComponent(dash.to);
  api('/admin/dashboard'+qs).then(function(res){
    dash.loading=false;
    if(res.status===200&&res.body.data){dash.data=res.body.data;dash.updated=new Date();}
    else if(res.status===401||res.status===403){localStorage.removeItem(TOKEN_KEY);showLogin('Phiên đăng nhập đã hết hạn hoặc không còn quyền quản trị.');return;}
    else dash.error=(res.body&&res.body.message)||'Không tải được dữ liệu Dashboard.';
    if(state.route==='dashboard')renderDashboard();
  }).catch(function(){
    dash.loading=false;dash.error='Không kết nối được máy chủ.';
    if(state.route==='dashboard')renderDashboard();
  });
}
function chartSVG(series,mode){
  if(!series.length)return '<div class="empty-box">Chưa có dữ liệu doanh thu trong kỳ.</div>';
  var W=760,H=280,pl=64,pr=16,pt=16,pb=34,iw=W-pl-pr,ih=H-pt-pb;
  var max=0;series.forEach(function(d){max=Math.max(max,d.net);});
  if(max<=0)max=1;
  var y=function(v){return pt+ih-(v/max)*ih;};
  var step=iw/Math.max(series.length,1);
  var out='<svg viewBox="0 0 '+W+' '+H+'" role="img" aria-label="Biểu đồ doanh thu">';
  for(var g=0;g<=4;g++){
    var gv=max*g/4,gy=y(gv);
    out+='<line x1="'+pl+'" y1="'+gy+'" x2="'+(W-pr)+'" y2="'+gy+'" stroke="#E3DAD0" stroke-width="1"/>'
      +'<text x="'+(pl-8)+'" y="'+(gy+4)+'" text-anchor="end" font-size="11" fill="#71665B">'+esc(new Intl.NumberFormat('vi-VN',{notation:'compact'}).format(gv))+'</text>';
  }
  var labelEvery=Math.ceil(series.length/8);
  series.forEach(function(d,i){
    if(i%labelEvery===0||i===series.length-1){
      var lx=pl+step*i+step/2;
      out+='<text x="'+lx+'" y="'+(H-10)+'" text-anchor="middle" font-size="11" fill="#71665B">'+esc(d.label.slice(5))+'</text>';
    }
  });
  if(mode==='bar'){
    var bw=Math.max(3,step*0.62);
    series.forEach(function(d,i){
      var x=pl+step*i+(step-bw)/2,h=Math.max(0,(d.net/max)*ih);
      out+='<rect x="'+x+'" y="'+(pt+ih-h)+'" width="'+bw+'" height="'+h+'" rx="3" fill="#A58B72"><title>'+esc(d.label)+': '+esc(fmtMoney(d.net))+' ('+d.orders+' đơn)</title></rect>';
    });
  }else{
    var pts=series.map(function(d,i){return [pl+step*i+step/2,y(Math.max(d.net,0))];});
    var line=pts.map(function(p,i){return (i?'L':'M')+p[0].toFixed(1)+' '+p[1].toFixed(1);}).join(' ');
    out+='<path d="'+line+' L'+pts[pts.length-1][0].toFixed(1)+' '+(pt+ih)+' L'+pts[0][0].toFixed(1)+' '+(pt+ih)+' Z" fill="rgba(182,166,151,.28)"/>'
      +'<path d="'+line+'" fill="none" stroke="#393630" stroke-width="2.4" stroke-linejoin="round"/>';
    pts.forEach(function(p,i){
      out+='<circle cx="'+p[0]+'" cy="'+p[1]+'" r="3.2" fill="#F7F4EF" stroke="#393630" stroke-width="2"><title>'+esc(series[i].label)+': '+esc(fmtMoney(series[i].net))+' ('+series[i].orders+' đơn)</title></circle>';
    });
  }
  return out+'</svg>';
}
function statCard(label,value,sub){
  return '<div class="stat-card"><div class="lbl"><span>'+esc(label)+'</span></div><div class="val">'+value+'</div><div class="sub">'+sub+'</div></div>';
}
function renderDashboard(){
  var item=ALL_ITEMS[0],c=$('content');
  var filters='<div class="dash-filters" role="group" aria-label="Bộ lọc thời gian">'
    +PRESETS.map(function(p){return '<button type="button" class="preset-btn'+(dash.preset===p[0]?' active':'')+'" data-preset="'+p[0]+'">'+p[1]+'</button>';}).join('')
    +(dash.preset==='custom'
      ?'<input type="date" id="dash-from" value="'+esc(dash.from)+'" aria-label="Từ ngày"><span>→</span><input type="date" id="dash-to" value="'+esc(dash.to)+'" aria-label="Đến ngày"><button type="button" class="preset-btn active" id="dash-apply">Áp dụng</button>'
      :'')
    +'<span class="spacer"></span>'
    +(dash.updated?'<span class="dash-updated">Cập nhật lúc '+dash.updated.toLocaleTimeString('vi-VN')+'</span>':'')
    +'<button type="button" class="preset-btn" id="dash-refresh">↻ Làm mới</button></div>';

  var head=pageHead(item,'Số liệu kinh doanh thật từ MySQL theo kỳ đã chọn (múi giờ Việt Nam). Doanh thu chỉ ghi nhận đơn đã giao/hoàn tất, trừ hoàn tiền đã hoàn tất, không cộng phí giao.');

  if(dash.loading&&!dash.data){
    c.innerHTML=head+filters+'<div class="stat-grid">'
      +[1,2,3,4,5,6].map(function(){return '<div class="stat-card"><div class="skel" style="height:14px;width:60%;margin-bottom:12px"></div><div class="skel" style="height:30px;width:80%"></div></div>';}).join('')
      +'</div><div class="panel"><div class="skel" style="height:240px"></div></div>';
    bindDashFilters();return;
  }
  if(dash.error&&!dash.data){
    c.innerHTML=head+filters+'<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(dash.error)+'</p>'
      +'<button type="button" class="btn btn-ghost" id="dash-retry" style="width:auto">Thử lại</button></div></div>';
    bindDashFilters();
    $('dash-retry').addEventListener('click',loadDashboard);
    return;
  }
  var d=dash.data;if(!d){loadDashboard();return;}
  var cards=d.overview.cards,revVisible=d.overview.revenue_visible;
  var html=head+filters;
  if(dash.error)html+='<div class="alert alert-error show">'+esc(dash.error)+' Đang hiển thị dữ liệu lần tải trước.</div>';
  if(dash.loading)html+='<p class="dash-updated" style="margin-bottom:10px">Đang cập nhật số liệu…</p>';

  html+='<div class="stat-grid">';
  if(revVisible&&cards.revenue)html+=statCard('Doanh thu ròng kỳ',fmtMoney(cards.revenue.value),
    deltaHTML(cards.revenue.change_pct)+'<br>Gộp '+fmtMoney(cards.revenue.gross)+' · Hoàn tiền '+fmtMoney(cards.revenue.refunds)+' · '+fmtNum(cards.revenue.orders)+' đơn ghi nhận');
  html+=statCard('Đơn hàng kỳ',fmtNum(cards.orders.value),deltaHTML(cards.orders.change_pct));
  html+=statCard('Khách hàng',fmtNum(cards.customers.value),
    'Mới trong kỳ: '+fmtNum(cards.customers.new_in_period)+' · '+deltaHTML(cards.customers.change_pct));
  html+=statCard('Sản phẩm',fmtNum(cards.products.value),'Đang bán: '+fmtNum(cards.products.published));
  html+=statCard('Đơn đang xử lý',fmtNum(cards.processing_orders),'Chờ xác nhận → đang giao (hiện tại)');
  html+=statCard('SKU sắp hết hàng',fmtNum(cards.low_stock_skus),'Tồn khả dụng ≤ ngưỡng cảnh báo');
  html+='</div>';

  /* Doanh thu + trạng thái đơn */
  html+='<div class="dash-grid">';
  if(revVisible&&d.revenue){
    html+='<section class="panel"><div class="panel-head"><h2>Doanh thu ròng</h2><span class="spacer"></span>'
      +'<span class="sub" style="color:var(--muted);font-size:13px">'+fmtMoney(d.revenue.total.net)+' · '+deltaHTML(d.revenue.change_pct)+'</span>'
      +'<span class="seg" role="group" aria-label="Kiểu biểu đồ"><button type="button" data-chart="line" class="'+(dash.chart==='line'?'active':'')+'">Đường</button><button type="button" data-chart="bar" class="'+(dash.chart==='bar'?'active':'')+'">Cột</button></span></div>'
      +'<div class="chart-wrap">'+chartSVG(d.revenue.series,dash.chart)+'</div></section>';
  }else{
    html+='<section class="panel"><div class="panel-head"><h2>Doanh thu</h2></div><div class="empty-box">Tài khoản của bạn chưa có quyền xem doanh thu (dashboard.view_revenue).</div></section>';
  }
  html+='<section class="panel"><div class="panel-head"><h2>Đơn hàng theo trạng thái</h2><span class="spacer"></span><span style="color:var(--muted);font-size:13px">Tổng '+fmtNum(d.orders.total)+' đơn kỳ</span></div>';
  if(d.orders.total===0)html+='<div class="empty-box">Chưa có đơn hàng nào trong kỳ đã chọn.</div>';
  else html+=d.orders.statuses.map(function(s){
    return '<button type="button" class="status-row" data-status="'+esc(s.status)+'" title="Xem đơn '+esc(s.label)+' (Giai đoạn 6)">'
      +'<span>'+esc(s.label)+'</span><span class="status-bar"><i style="width:'+s.pct+'%;background:'+(STATUS_COLORS[s.status]||'#B6A697')+'"></i></span>'
      +'<span style="text-align:right"><b>'+fmtNum(s.count)+'</b> · '+s.pct.toLocaleString('vi-VN')+'%</span></button>';
  }).join('')+'<p style="color:var(--muted);font-size:12.5px;margin-top:8px">Bấm một trạng thái để lọc danh sách đơn (giao diện đơn hàng ở Giai đoạn 6).</p>';
  html+='</section></div>';

  /* Khách hàng + Top sản phẩm */
  html+='<div class="dash-grid eq">';
  var cu=d.customers;
  html+='<section class="panel"><div class="panel-head"><h2>Khách hàng</h2></div><dl class="kv2">'
    +'<dt>Tổng khách hàng</dt><dd>'+fmtNum(cu.total)+'</dd>'
    +'<dt>Khách mới trong kỳ</dt><dd>'+fmtNum(cu.new_in_period)+'</dd>'
    +'<dt>Khách quay lại trong kỳ</dt><dd>'+fmtNum(cu.returning_in_period)+'</dd>'
    +'<dt>Đã từng mua hàng</dt><dd>'+fmtNum(cu.purchased)+'</dd>'
    +'<dt>Chưa mua hàng</dt><dd>'+fmtNum(cu.not_purchased)+'</dd>'
    +'<dt>Tỷ lệ quay lại / đã mua</dt><dd>'+cu.repeat_rate_pct.toLocaleString('vi-VN')+'%</dd></dl>';
  if(revVisible&&cu.top_customers.length){
    html+='<h3 style="margin:18px 0 8px;font-size:14px;color:var(--black)">Top khách chi tiêu trong kỳ</h3><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Khách hàng</th><th class="num">Đơn ghi nhận</th><th class="num">Chi tiêu ròng</th></tr></thead><tbody>'
      +cu.top_customers.map(function(t){return '<tr><td><b>'+esc(t.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(t.email||'')+'</span></td><td class="num">'+fmtNum(t.orders)+'</td><td class="num">'+fmtMoney(t.spent)+'</td></tr>';}).join('')
      +'</tbody></table></div>';
  }
  html+='</section>';

  html+='<section class="panel"><div class="panel-head"><h2>Sản phẩm bán chạy</h2><span class="spacer"></span>'
    +'<label style="font-size:13px;color:var(--muted)">Top <select id="dash-top" aria-label="Số sản phẩm bán chạy">'
    +[5,10,20].map(function(n){return '<option value="'+n+'"'+(dash.top===n?' selected':'')+'>'+n+'</option>';}).join('')
    +'</select></label></div>';
  if(!d.top_products.length)html+='<div class="empty-box">Chưa có sản phẩm nào được giao thành công trong kỳ.</div>';
  else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm</th><th class="num">Đã bán</th>'+(revVisible?'<th class="num">Doanh thu</th>':'')+'<th class="num">Tồn khả dụng</th></tr></thead><tbody>'
    +d.top_products.map(function(t){
      return '<tr><td><div class="prod-cell">'+(t.image?'<img src="'+esc(t.image)+'" alt="">':'<img alt="">')
        +'<div><b>'+esc(t.name)+'</b><span>'+esc(t.sku||'')+' · '+fmtNum(t.orders)+' đơn</span></div></div></td>'
        +'<td class="num"><b>'+fmtNum(t.quantity_sold)+'</b></td>'
        +(revVisible?'<td class="num">'+fmtMoney(t.revenue)+'</td>':'')
        +'<td class="num">'+(t.stock_available==null?'—':fmtNum(t.stock_available))+'</td></tr>';
    }).join('')+'</tbody></table></div>'
    +'<p style="color:var(--muted);font-size:12.5px;margin-top:8px">Chỉ tính đơn đã giao/hoàn tất trong kỳ; quản lý sản phẩm ở Giai đoạn 3.</p>';
  html+='</section></div>';

  /* Sắp hết hàng + Đơn gần đây */
  html+='<div class="dash-grid eq">';
  html+='<section class="panel"><div class="panel-head"><h2>Sắp hết hàng theo SKU</h2><span class="spacer"></span><span style="color:var(--muted);font-size:13px">'+fmtNum(d.low_stock.total)+' SKU cảnh báo</span></div>';
  if(!d.low_stock.items.length)html+='<div class="empty-box">Không có SKU nào dưới ngưỡng cảnh báo.</div>';
  else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm / SKU</th><th class="num">Khả dụng</th><th class="num">Ngưỡng</th><th>Trạng thái</th></tr></thead><tbody>'
    +d.low_stock.items.map(function(t){
      return '<tr><td><div class="prod-cell">'+(t.image?'<img src="'+esc(t.image)+'" alt="">':'<img alt="">')
        +'<div><b>'+esc(t.name)+'</b><span>'+esc(t.sku)+' · '+esc(t.color||'—')+' / '+esc(t.size||'—')+' · giữ chỗ '+fmtNum(t.reserved)+'</span></div></div></td>'
        +'<td class="num"><b>'+fmtNum(t.available)+'</b></td><td class="num">'+fmtNum(t.reorder_point)+'</td>'
        +'<td><span class="pill '+(t.status==='out_of_stock'?'bad':'warn')+'">'+(t.status==='out_of_stock'?'Hết hàng':'Sắp hết')+'</span></td></tr>';
    }).join('')+'</tbody></table></div>'
    +'<p style="margin-top:10px"><button type="button" class="link-btn" data-go-alerts="1">Xem cảnh báo tồn kho →</button></p>';
  html+='</section>';

  html+='<section class="panel"><div class="panel-head"><h2>Đơn hàng gần đây</h2><span class="spacer"></span>'
    +'<button type="button" class="link-btn" data-go-dash="orders">Tất cả đơn hàng →</button></div>';
  if(!d.recent_orders.length)html+='<div class="empty-box">Chưa có đơn hàng nào trong kỳ đã chọn.</div>';
  else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th class="num">Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody>'
    +d.recent_orders.map(function(o){
      var when=o.placed_at?new Date(o.placed_at).toLocaleString('vi-VN',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'}):'—';
      return '<tr><td><b>'+esc(o.order_number)+'</b><br><span style="color:var(--muted);font-size:12px">'+when+' · '+fmtNum(o.items_count)+' sản phẩm</span></td>'
        +'<td>'+esc(o.customer_name)+'<br><span style="color:var(--muted);font-size:12px">'+esc(o.payment_method||'')+' · '+esc(o.payment_status)+'</span></td>'
        +'<td class="num"><b>'+fmtMoney(o.grand_total)+'</b></td>'
        +'<td><span class="pill mut">'+esc(o.order_status_label)+'</span></td></tr>';
    }).join('')+'</tbody></table></div>';
  html+='</section></div>';

  c.innerHTML=html;
  bindDashFilters();
  Array.prototype.forEach.call(c.querySelectorAll('[data-chart]'),function(b){
    b.addEventListener('click',function(){dash.chart=b.getAttribute('data-chart');renderDashboard();});
  });
  Array.prototype.forEach.call(c.querySelectorAll('[data-status]'),function(b){
    b.addEventListener('click',function(){dash.orderStatus=b.getAttribute('data-status');go('orders');});
  });
  Array.prototype.forEach.call(c.querySelectorAll('[data-go-dash]'),function(b){
    b.addEventListener('click',function(){go(b.getAttribute('data-go-dash'));});
  });
  Array.prototype.forEach.call(c.querySelectorAll('[data-go-alerts]'),function(b){
    b.addEventListener('click',function(){inv.view='list';inv.alerts=true;inv.page=1;inv.op=null;go('inventory');});
  });
  var topSel=$('dash-top');
  if(topSel)topSel.addEventListener('change',function(){dash.top=parseInt(topSel.value,10);loadDashboard();});
}
function bindDashFilters(){
  Array.prototype.forEach.call(document.querySelectorAll('[data-preset]'),function(b){
    b.addEventListener('click',function(){
      dash.preset=b.getAttribute('data-preset');
      if(dash.preset==='custom'){
        if(!dash.from){var t=new Date();dash.to=t.toISOString().slice(0,10);dash.from=new Date(t-29*864e5).toISOString().slice(0,10);}
        renderDashboard();
      }else loadDashboard();
    });
  });
  var apply=$('dash-apply');
  if(apply)apply.addEventListener('click',function(){
    dash.from=$('dash-from').value;dash.to=$('dash-to').value;
    if(!dash.from||!dash.to||dash.from>dash.to){toast('Khoảng ngày không hợp lệ.',true);return;}
    loadDashboard();
  });
  var refresh=$('dash-refresh');
  if(refresh)refresh.addEventListener('click',loadDashboard);
}

/* ---------- Product Management (Giai đoạn 3) ---------- */
var prod={page:1,per:20,keyword:'',category:'',brand:'',status:'',min:'',max:'',sort:'newest',trashed:'',
  items:[],meta:null,loading:false,error:null,selected:{},tax:null,taxLoading:false};
var pform={mode:'create',id:null,data:null,variants:[],images:[],pending:[],errors:{},saving:false,loading:false,error:null};
var PSTATUS={draft:['Nháp','mut'],active:['Đang bán','ok'],inactive:['Ngừng bán','warn'],archived:['Lưu trữ','mut']};
function apiForm(path,formData,method){
  var headers={'Accept':'application/json'};
  if(token())headers['Authorization']='Bearer '+token();
  return fetch('/api/v1'+path,{method:method||'POST',headers:headers,body:formData})
    .then(function(r){return r.json().catch(function(){return {};}).then(function(j){return {status:r.status,body:j};});});
}
function apiDownload(path,filename){
  var headers={'Accept':'text/csv'};
  if(token())headers['Authorization']='Bearer '+token();
  return fetch('/api/v1'+path,{headers:headers}).then(function(r){
    if(!r.ok)throw new Error('export');
    return r.blob();
  }).then(function(blob){
    var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=filename;
    document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(a.href);},4000);
  });
}
var confirmCb=null;
function openConfirm(title,text,label,cb,danger){
  $('modal-title').textContent=title;
  document.querySelector('#modal-wrap .modal p').textContent=text;
  var btn=$('modal-confirm');btn.textContent=label;
  btn.className='btn '+(danger?'btn-danger':'btn-primary');
  confirmCb=cb;$('modal-wrap').classList.add('on');btn.focus();
}
function slugify(s){
  return String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').replace(/Đ/g,'D')
    .toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
}
function loadTaxonomy(cb){
  if(prod.tax){cb&&cb();return;}
  if(prod.taxLoading)return;
  prod.taxLoading=true;
  Promise.all([
    api('/admin/categories?per_page=100'),api('/admin/brands?per_page=100'),
    api('/admin/collections?per_page=100'),api('/colors'),api('/sizes')
  ]).then(function(rs){
    prod.taxLoading=false;
    prod.tax={categories:(rs[0].body.data||[]),brands:(rs[1].body.data||[]),
      collections:(rs[2].body.data||[]),colors:(rs[3].body.data||[]),sizes:(rs[4].body.data||[])};
    cb&&cb();
  }).catch(function(){prod.taxLoading=false;prod.tax={categories:[],brands:[],collections:[],colors:[],sizes:[]};cb&&cb();});
}
function prodQuery(){
  var q=new URLSearchParams();
  q.set('page',prod.page);q.set('per_page',prod.per);q.set('sort',prod.sort);
  if(prod.keyword)q.set('keyword',prod.keyword);
  if(prod.category)q.set('category_id',prod.category);
  if(prod.brand)q.set('brand_id',prod.brand);
  if(prod.status)q.set('status',prod.status);
  if(prod.min!=='')q.set('min_price',prod.min);
  if(prod.max!=='')q.set('max_price',prod.max);
  if(prod.trashed)q.set('trashed',prod.trashed);
  return q.toString();
}
function loadProducts(){
  prod.loading=true;prod.error=null;renderProducts();
  api('/admin/products?'+prodQuery()).then(function(res){
    prod.loading=false;
    if(res.status===200){prod.items=res.body.data||[];prod.meta=res.body.meta||null;}
    else if(res.status===401){localStorage.removeItem(TOKEN_KEY);showLogin('Phiên đăng nhập đã hết hạn.');return;}
    else prod.error=(res.body&&res.body.message)||'Không tải được danh sách sản phẩm.';
    if(state.route==='products')renderProducts();
  }).catch(function(){prod.loading=false;prod.error='Không kết nối được máy chủ.';
    if(state.route==='products')renderProducts();});
}
function selectedIds(){return Object.keys(prod.selected).filter(function(k){return prod.selected[k];}).map(Number);}
function renderProducts(){
  var item=ALL_ITEMS.filter(function(i){return i.id==='products';})[0],c=$('content');
  var tax=prod.tax||{categories:[],brands:[]};
  var sel=selectedIds();
  var html=pageHead(item,'Quản lý sản phẩm, biến thể và hình ảnh từ dữ liệu thật. Tồn kho chỉ hiển thị; điều chỉnh tồn thuộc Giai đoạn 5.');
  html+='<div class="toolbar">'
    +'<input type="search" id="p-kw" class="input" placeholder="Tìm tên, slug, SKU…" value="'+esc(prod.keyword)+'" aria-label="Tìm sản phẩm">'
    +'<select id="p-cat" class="input" aria-label="Lọc danh mục"><option value="">Mọi danh mục</option>'
    +tax.categories.map(function(x){return '<option value="'+x.id+'"'+(String(prod.category)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select>'
    +'<select id="p-brand" class="input" aria-label="Lọc thương hiệu"><option value="">Mọi thương hiệu</option>'
    +tax.brands.map(function(x){return '<option value="'+x.id+'"'+(String(prod.brand)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select>'
    +'<select id="p-status" class="input" aria-label="Lọc trạng thái"><option value="">Mọi trạng thái</option>'
    +Object.keys(PSTATUS).map(function(s){return '<option value="'+s+'"'+(prod.status===s?' selected':'')+'>'+PSTATUS[s][0]+'</option>';}).join('')+'</select>'
    +'<input type="number" id="p-min" class="input" placeholder="Giá từ" min="0" style="width:110px" value="'+esc(prod.min)+'">'
    +'<input type="number" id="p-max" class="input" placeholder="Giá đến" min="0" style="width:110px" value="'+esc(prod.max)+'">'
    +'<select id="p-trashed" class="input" aria-label="Lọc đã xóa"><option value=""'+(!prod.trashed?' selected':'')+'>Chưa xóa</option><option value="only"'+(prod.trashed==='only'?' selected':'')+'>Đã xóa</option><option value="with"'+(prod.trashed==='with'?' selected':'')+'>Tất cả</option></select>'
    +'<select id="p-sort" class="input" aria-label="Sắp xếp">'
    +[['newest','Mới nhất'],['oldest','Cũ nhất'],['name_asc','Tên A–Z'],['name_desc','Tên Z–A'],['price_asc','Giá tăng'],['price_desc','Giá giảm']]
      .map(function(s){return '<option value="'+s[0]+'"'+(prod.sort===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>'
    +'<span class="spacer"></span>'
    +(can('products.view')?'<button type="button" class="btn btn-ghost btn-sm" id="p-export">Xuất CSV</button>':'')
    +(can('products.create')?'<button type="button" class="btn btn-primary btn-sm" id="p-create">+ Thêm sản phẩm</button>':'')
    +'</div>';
  /* Bulk bar */
  html+='<div class="bulk-bar'+(sel.length?' on':'')+'" id="p-bulk"><b>Đã chọn '+sel.length+' sản phẩm</b>'
    +(can('products.update')?'<select id="bulk-status" class="input" aria-label="Trạng thái áp dụng hàng loạt">'+Object.keys(PSTATUS).map(function(s){return '<option value="'+s+'">'+PSTATUS[s][0]+'</option>';}).join('')+'</select><button type="button" class="btn btn-ghost btn-sm" id="bulk-status-btn">Đổi trạng thái</button>'
      +'<select id="bulk-cat" class="input" aria-label="Danh mục gán hàng loạt"><option value="">Chọn danh mục…</option>'+tax.categories.map(function(x){return '<option value="'+x.id+'">'+esc(x.name)+'</option>';}).join('')+'</select><button type="button" class="btn btn-ghost btn-sm" id="bulk-cat-btn">Gán danh mục</button>':'')
    +(can('products.delete')?'<button type="button" class="btn btn-danger btn-sm" id="bulk-del">Xóa đã chọn</button>':'')
    +'<button type="button" class="link-btn" id="bulk-clear">Bỏ chọn</button></div>';
  if(prod.loading&&!prod.items.length){
    html+='<div class="panel">'+[1,2,3,4,5].map(function(){return '<div class="skel" style="height:52px;margin-bottom:10px"></div>';}).join('')+'</div>';
  }else if(prod.error&&!prod.items.length){
    html+='<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(prod.error)+'</p><button type="button" class="btn btn-ghost" id="p-retry" style="width:auto">Thử lại</button></div></div>';
  }else if(!prod.items.length){
    html+='<div class="panel"><div class="empty-box">Không có sản phẩm nào khớp bộ lọc hiện tại.</div></div>';
  }else{
    if(prod.error)html+='<div class="alert alert-error show">'+esc(prod.error)+'</div>';
    if(prod.loading)html+='<p class="dash-updated" style="margin-bottom:10px">Đang cập nhật danh sách…</p>';
    html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:980px"><thead><tr>'
      +'<th><input type="checkbox" id="p-check-all" aria-label="Chọn tất cả trang này"></th><th>Sản phẩm</th><th>SKU</th><th>Danh mục</th><th>Thương hiệu</th>'
      +'<th class="num">Giá bán</th><th class="num">Giá gốc</th><th class="num">Biến thể</th><th class="num">Tồn khả dụng</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>'
      +prod.items.map(function(p){
        var st=PSTATUS[p.status]||[p.status,'mut'];
        var img=p.primary_image&&p.primary_image.url;
        return '<tr><td><input type="checkbox" class="p-check" data-id="'+p.id+'" '+(prod.selected[p.id]?'checked':'')+' aria-label="Chọn '+esc(p.name)+'"></td>'
          +'<td><div class="prod-cell">'+(img?'<img src="'+esc(img)+'" alt="">':'<img alt="">')
          +'<div><b>'+esc(p.name)+'</b><span>'+esc(p.slug)+(p.is_featured?' · ★ Nổi bật':'')+(p.deleted_at?' · Đã xóa':'')+'</span></div></div></td>'
          +'<td>'+esc(p.sku||p.representative_sku||'—')+'</td>'
          +'<td>'+esc((p.categories||[]).map(function(x){return x.name;}).join(', ')||'—')+'</td>'
          +'<td>'+esc(p.brand?p.brand.name:'—')+'</td>'
          +'<td class="num"><b>'+fmtMoney(parseFloat(p.price))+'</b></td>'
          +'<td class="num">'+(p.compare_at_price?fmtMoney(parseFloat(p.compare_at_price)):'—')+'</td>'
          +'<td class="num">'+fmtNum(p.variants_count)+'</td>'
          +'<td class="num">'+(p.stock_available==null?'—':fmtNum(p.stock_available))+'</td>'
          +'<td><span class="pill '+st[1]+'">'+st[0]+'</span></td>'
          +'<td>'+(p.created_at?new Date(p.created_at).toLocaleDateString('vi-VN'):'—')+'</td>'
          +'<td><div class="row-actions">'
          +'<button type="button" class="icon-act" data-act="view" data-id="'+p.id+'">Xem</button>'
          +(can('products.update')&&!p.deleted_at?'<button type="button" class="icon-act" data-act="edit" data-id="'+p.id+'">Sửa</button>':'')
          +(can('products.restore')&&p.deleted_at?'<button type="button" class="icon-act" data-act="restore" data-id="'+p.id+'">Khôi phục</button>':'')
          +(can('products.delete')&&!p.deleted_at?'<button type="button" class="icon-act danger" data-act="del" data-id="'+p.id+'" data-name="'+esc(p.name)+'">Xóa</button>':'')
          +'</div></td></tr>';
      }).join('')
      +'</tbody></table></div></div>';
    var m=prod.meta||{};
    html+='<div class="pager"><span>Hiển thị '+(m.from||0)+'–'+(m.to||0)+' / '+fmtNum(m.total||0)+' sản phẩm</span><span class="spacer"></span>'
      +'<label>Mỗi trang <select id="p-per" class="input" style="padding:7px 9px">'+[10,20,50].map(function(n){return '<option value="'+n+'"'+(prod.per===n?' selected':'')+'>'+n+'</option>';}).join('')+'</select></label>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="p-prev" '+(prod.page<=1?'disabled':'')+'>← Trước</button>'
      +'<span>Trang '+prod.page+' / '+(m.last_page||1)+'</span>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="p-next" '+(prod.page>=(m.last_page||1)?'disabled':'')+'>Sau →</button></div>'
      +'<p style="color:var(--muted);font-size:12.5px;margin-top:10px">Nhập danh sách sản phẩm (import) chưa triển khai ở giai đoạn này để tránh ghi dữ liệu hàng loạt chưa kiểm chứng; xuất CSV theo bộ lọc hiện tại đã sẵn sàng.</p>';
  }
  c.innerHTML=html;
  bindProductList();
}
function reloadProducts(page){if(page)prod.page=page;loadProducts();}
function bindProductList(){
  var kw=$('p-kw'),timer=null;
  if(kw)kw.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){prod.keyword=kw.value.trim();reloadProducts(1);},350);});
  [['p-cat','category'],['p-brand','brand'],['p-status','status'],['p-trashed','trashed'],['p-sort','sort']].forEach(function(pair){
    var el=$(pair[0]);if(el)el.addEventListener('change',function(){prod[pair[1]]=el.value;reloadProducts(1);});
  });
  [['p-min','min'],['p-max','max']].forEach(function(pair){
    var el=$(pair[0]);if(el)el.addEventListener('change',function(){prod[pair[1]]=el.value;reloadProducts(1);});
  });
  var retry=$('p-retry');if(retry)retry.addEventListener('click',loadProducts);
  var create=$('p-create');if(create)create.addEventListener('click',function(){openProductForm('create');});
  var exp=$('p-export');
  if(exp)exp.addEventListener('click',function(){
    exp.disabled=true;
    apiDownload('/admin/products/export?'+prodQuery(),'velnora-products.csv')
      .then(function(){toast('Đã xuất danh sách sản phẩm (CSV).');})
      .catch(function(){toast('Xuất CSV thất bại.',true);})
      .then(function(){exp.disabled=false;});
  });
  var all=$('p-check-all');
  if(all)all.addEventListener('change',function(){
    prod.items.forEach(function(p){prod.selected[p.id]=all.checked;});renderProducts();
  });
  Array.prototype.forEach.call(document.querySelectorAll('.p-check'),function(ch){
    ch.addEventListener('change',function(){prod.selected[ch.getAttribute('data-id')]=ch.checked;renderProducts();});
  });
  var clear=$('bulk-clear');
  if(clear)clear.addEventListener('click',function(){prod.selected={};renderProducts();});
  function bulk(action,extra,confirmTitle,confirmText){
    var ids=selectedIds();if(!ids.length)return;
    openConfirm(confirmTitle,confirmText,'Xác nhận',function(){
      var body={action:action,ids:ids};Object.keys(extra||{}).forEach(function(k){body[k]=extra[k];});
      api('/admin/products/bulk',{method:'POST',body:body}).then(function(res){
        if(res.status===200){toast(res.body.message);prod.selected={};loadProducts();}
        else toast((res.body&&res.body.message)||'Thao tác hàng loạt thất bại.',true);
      }).catch(function(){toast('Không kết nối được máy chủ.',true);});
    },action==='delete');
  }
  var bs=$('bulk-status-btn');
  if(bs)bs.addEventListener('click',function(){bulk('status',{status:$('bulk-status').value},'Đổi trạng thái hàng loạt?','Áp dụng trạng thái đã chọn cho '+selectedIds().length+' sản phẩm.');});
  var bc=$('bulk-cat-btn');
  if(bc)bc.addEventListener('click',function(){
    if(!$('bulk-cat').value){toast('Vui lòng chọn danh mục cần gán.',true);return;}
    bulk('assign_category',{category_id:parseInt($('bulk-cat').value,10)},'Gán danh mục hàng loạt?','Gán thêm danh mục đã chọn cho '+selectedIds().length+' sản phẩm (không gỡ danh mục hiện có).');
  });
  var bd=$('bulk-del');
  if(bd)bd.addEventListener('click',function(){bulk('delete',{},'Xóa các sản phẩm đã chọn?','Xóa mềm '+selectedIds().length+' sản phẩm. Có thể khôi phục từ bộ lọc Đã xóa.');});
  Array.prototype.forEach.call(document.querySelectorAll('[data-act]'),function(b){
    b.addEventListener('click',function(){
      var id=parseInt(b.getAttribute('data-id'),10),act=b.getAttribute('data-act');
      if(act==='view')openProductDetail(id);
      else if(act==='edit')openProductForm('edit',id);
      else if(act==='restore'){
        api('/admin/products/'+id+'/restore',{method:'POST'}).then(function(res){
          if(res.status===200){toast('Đã khôi phục sản phẩm.');loadProducts();}
          else toast((res.body&&res.body.message)||'Khôi phục thất bại.',true);
        });
      }else if(act==='del'){
        openConfirm('Xóa sản phẩm?','Xóa mềm “'+b.getAttribute('data-name')+'”. Có thể khôi phục từ bộ lọc Đã xóa.','Xóa',function(){
          api('/admin/products/'+id,{method:'DELETE'}).then(function(res){
            if(res.status===200){toast('Đã xóa sản phẩm.');loadProducts();}
            else toast((res.body&&res.body.message)||'Xóa thất bại.',true);
          });
        },true);
      }
    });
  });
  var prev=$('p-prev'),next=$('p-next'),per=$('p-per');
  if(prev)prev.addEventListener('click',function(){reloadProducts(prod.page-1);});
  if(next)next.addEventListener('click',function(){reloadProducts(prod.page+1);});
  if(per)per.addEventListener('change',function(){prod.per=parseInt(per.value,10);reloadProducts(1);});
}

/* ----- Chi tiết ----- */
function openProductDetail(id){
  state.route='product-detail';history.replaceState(null,'','#/product-detail');
  renderNav();
  var c=$('content');
  c.innerHTML=pageHead({group:'Sản phẩm',label:'Chi tiết sản phẩm'},'Đang tải…')
    +'<div class="panel"><div class="skel" style="height:200px"></div></div>';
  api('/admin/products/'+id).then(function(res){
    if(state.route!=='product-detail')return;
    if(res.status!==200){c.innerHTML=pageHead({group:'Sản phẩm',label:'Chi tiết sản phẩm'},'')
      +'<div class="panel"><div class="empty-box">'+esc((res.body&&res.body.message)||'Không tải được sản phẩm.')
      +'<br><br><button type="button" class="btn btn-ghost" id="pd-back" style="width:auto">← Danh sách sản phẩm</button></div></div>';
      $('pd-back').addEventListener('click',function(){go('products');});return;}
    var p=res.body.data,st=PSTATUS[p.status]||[p.status,'mut'];
    var html=pageHead({group:'Sản phẩm',label:p.name},'Chi tiết sản phẩm từ dữ liệu thật.')
      +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="pd-back">← Danh sách</button><span class="spacer"></span>'
      +(can('products.update')&&!p.deleted_at?'<button type="button" class="btn btn-primary btn-sm" id="pd-edit">Chỉnh sửa</button>':'')+'</div>'
      +'<div class="dash-grid eq"><section class="panel"><h2 style="font-family:var(--serif);margin-bottom:10px">Thông tin</h2><dl class="kv">'
      +'<dt>SKU</dt><dd>'+esc(p.sku||'—')+'</dd><dt>Slug</dt><dd>'+esc(p.slug)+'</dd>'
      +'<dt>Trạng thái</dt><dd><span class="pill '+st[1]+'">'+st[0]+'</span>'+(p.deleted_at?' <span class="pill bad">Đã xóa</span>':'')+'</dd>'
      +'<dt>Giá bán</dt><dd>'+fmtMoney(parseFloat(p.price))+'</dd>'
      +'<dt>Giá gốc</dt><dd>'+(p.compare_at_price?fmtMoney(parseFloat(p.compare_at_price)):'—')+'</dd>'
      +'<dt>Thương hiệu</dt><dd>'+esc(p.brand?p.brand.name:'—')+'</dd>'
      +'<dt>Danh mục</dt><dd>'+esc((p.categories||[]).map(function(x){return x.name;}).join(', ')||'—')+'</dd>'
      +'<dt>Bộ sưu tập</dt><dd>'+esc((p.collections||[]).map(function(x){return x.name;}).join(', ')||'—')+'</dd>'
      +'<dt>Chất liệu</dt><dd>'+esc(p.material||'—')+'</dd>'
      +'<dt>Nổi bật</dt><dd>'+(p.is_featured?'Có':'Không')+'</dd>'
      +'<dt>Mô tả ngắn</dt><dd>'+esc(p.short_description||'—')+'</dd>'
      +'<dt>Mô tả</dt><dd>'+esc(p.description||'—')+'</dd>'
      +'<dt>Bảo quản</dt><dd>'+esc(p.care_instructions||'—')+'</dd></dl></section>'
      +'<section class="panel"><h2 style="font-family:var(--serif);margin-bottom:10px">Hình ảnh ('+(p.images||[]).length+')</h2>'
      +((p.images||[]).length?'<div class="img-grid">'+p.images.map(function(im){
          return '<div class="img-card"><img src="'+esc(im.url||'')+'" alt="'+esc(im.alt_text||'')+'">'
            +'<div style="font-size:12.5px;color:var(--muted);margin-top:6px">'+esc(im.alt_text||'Chưa có alt text')+(im.is_primary?' · <b>Ảnh chính</b>':'')+'</div></div>';
        }).join('')+'</div>':'<div class="empty-box">Chưa có hình ảnh.</div>')
      +'</section></div>'
      +'<section class="panel"><div class="panel-head"><h2>Biến thể ('+(p.variants||[]).length+')</h2></div>'
      +((p.variants||[]).length?'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>SKU</th><th>Màu</th><th>Size</th><th class="num">Giá</th><th class="num">Tồn khả dụng</th><th>Trạng thái</th></tr></thead><tbody>'
        +p.variants.map(function(v){
          return '<tr><td><b>'+esc(v.sku)+'</b>'+(v.deleted_at?' <span class="pill bad">Đã xóa</span>':'')+'</td><td>'+esc(v.color?v.color.name:'—')+'</td><td>'+esc(v.size?v.size.name:'—')+'</td>'
            +'<td class="num">'+fmtMoney(parseFloat(v.price))+'</td><td class="num">'+(v.quantity_available==null?'—':fmtNum(v.quantity_available))+'</td>'
            +'<td><span class="pill '+(v.status==='active'?'ok':'mut')+'">'+(v.status==='active'?'Đang bán':'Ngừng bán')+'</span></td></tr>';
        }).join('')+'</tbody></table></div>':'<div class="empty-box">Chưa có biến thể.</div>')
      +'</section>';
    c.innerHTML=html;
    $('pd-back').addEventListener('click',function(){go('products');});
    var ed=$('pd-edit');if(ed)ed.addEventListener('click',function(){openProductForm('edit',p.id);});
  }).catch(function(){toast('Không kết nối được máy chủ.',true);});
}

/* ----- Form thêm / sửa ----- */
function openProductForm(mode,id){
  pform={mode:mode,id:id||null,data:null,variants:[],images:[],pending:[],errors:{},saving:false,loading:mode==='edit',error:null};
  state.route=mode==='create'?'product-create':'product-edit';
  history.replaceState(null,'','#/'+state.route);
  renderNav();renderProductForm();
  loadTaxonomy(function(){if(state.route==='product-create'||state.route==='product-edit')renderProductForm();});
  if(mode==='edit'){
    api('/admin/products/'+id).then(function(res){
      pform.loading=false;
      if(res.status===200){
        pform.data=res.body.data;
        pform.variants=(res.body.data.variants||[]).map(function(v){
          return {id:v.id,sku:v.sku,color_id:v.color_id||'',size_id:v.size_id||'',price:parseFloat(v.price)||0,
            compare_at_price:v.compare_at_price?parseFloat(v.compare_at_price):'',barcode:v.barcode||'',
            weight_grams:v.weight_grams||'',status:v.status,quantity_available:v.quantity_available,
            deleted:!!v.deleted_at,remove:false};
        });
        pform.images=res.body.data.images||[];
      }else pform.error=(res.body&&res.body.message)||'Không tải được sản phẩm.';
      if(state.route==='product-edit')renderProductForm();
    }).catch(function(){pform.loading=false;pform.error='Không kết nối được máy chủ.';renderProductForm();});
  }
}
function fieldErr(name){return pform.errors[name]?'<div class="err">'+esc(pform.errors[name][0])+'</div>':'';}

function captureDraft(){
  if(!$('pf-name'))return;
  function checked(name){return Array.prototype.map.call(document.querySelectorAll('input[name="'+name+'"]:checked'),function(x){return parseInt(x.value,10);});}
  pform.draft={name:$('pf-name').value,slug:$('pf-slug').value,sku:$('pf-sku').value,
    brand_id:$('pf-brand').value?parseInt($('pf-brand').value,10):null,
    status:$('pf-status').value,is_featured:$('pf-featured').checked,
    price:$('pf-price').value,compare_at_price:$('pf-compare').value,
    material:$('pf-material').value,short_description:$('pf-short').value,
    description:$('pf-desc').value,care_instructions:$('pf-care').value,
    meta_title:$('pf-meta-title').value,
    category_ids:checked('pf-cats'),collection_ids:checked('pf-cols')};
  var cost=$('pf-cost');if(cost)pform.draft.cost_price=cost.value;
}
function renderProductForm(){
  var c=$('content'),isEdit=pform.mode==='edit',p=Object.assign({},pform.data||{},pform.draft||{});
  var tax=prod.tax||{categories:[],brands:[],collections:[],colors:[],sizes:[]};
  var title=isEdit?'Chỉnh sửa sản phẩm':'Thêm sản phẩm';
  if(pform.loading){
    c.innerHTML=pageHead({group:'Sản phẩm',label:title},'Đang tải dữ liệu sản phẩm…')
      +'<div class="panel"><div class="skel" style="height:320px"></div></div>';return;
  }
  if(pform.error){
    c.innerHTML=pageHead({group:'Sản phẩm',label:title},'')
      +'<div class="panel"><div class="empty-box">'+esc(pform.error)+'<br><br><button type="button" class="btn btn-ghost" id="pf-back" style="width:auto">← Danh sách sản phẩm</button></div></div>';
    $('pf-back').addEventListener('click',function(){go('products');});return;
  }
  var catIds=p.category_ids||(p.categories||[]).map(function(x){return x.id;});
  var colIds=p.collection_ids||(p.collections||[]).map(function(x){return x.id;});
  function checks(name,items,selected){
    return '<div class="checks">'+items.map(function(x){
      return '<label><input type="checkbox" name="'+name+'" value="'+x.id+'"'+(selected.indexOf(x.id)>-1?' checked':'')+'> '+esc(x.name)+'</label>';
    }).join('')+(items.length?'':'<span style="color:var(--muted)">Chưa có dữ liệu.</span>')+'</div>';
  }
  var html=pageHead({group:'Sản phẩm',label:title},
      isEdit?'Cập nhật thông tin, biến thể và hình ảnh. Tồn kho chỉ hiển thị, điều chỉnh ở Giai đoạn 5.'
            :'Tạo sản phẩm mới kèm biến thể và hình ảnh. Biến thể mới khởi tạo tồn kho 0; nhập kho ở Giai đoạn 5.')
    +'<form id="pf-form" novalidate><div class="panel"><div class="form-grid">'
    +'<div class="f-field full"><label for="pf-name">Tên sản phẩm *</label><input class="input" id="pf-name" value="'+esc(p.name||'')+'" maxlength="255">'+fieldErr('name')+'</div>'
    +'<div class="f-field"><label for="pf-slug">Slug</label><input class="input" id="pf-slug" value="'+esc(p.slug||'')+'" placeholder="Tự đề xuất từ tên"><div class="hint">Để trống sẽ tự sinh; trùng sẽ thêm hậu tố.</div>'+fieldErr('slug')+'</div>'
    +'<div class="f-field"><label for="pf-sku">SKU sản phẩm</label><input class="input" id="pf-sku" value="'+esc(p.sku||'')+'" placeholder="VD: VDN-AO01">'+fieldErr('sku')+'</div>'
    +'<div class="f-field"><label for="pf-brand">Thương hiệu</label><select class="input" id="pf-brand"><option value="">— Không chọn —</option>'
    +tax.brands.map(function(x){return '<option value="'+x.id+'"'+(((p.brand_id||(p.brand&&p.brand.id)))===x.id?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select></div>'
    +'<div class="f-field"><label for="pf-status">Trạng thái</label><select class="input" id="pf-status">'
    +Object.keys(PSTATUS).map(function(s){return '<option value="'+s+'"'+((p.status||'draft')===s?' selected':'')+'>'+PSTATUS[s][0]+'</option>';}).join('')+'</select>'
    +'<div class="hint">Đang bán = published trên cửa hàng.</div></div>'
    +'<div class="f-field full"><label>Danh mục</label>'+checks('pf-cats',tax.categories,catIds)+'</div>'
    +'<div class="f-field full"><label>Bộ sưu tập</label>'+checks('pf-cols',tax.collections,colIds)+'</div>'
    +'<div class="f-field"><label for="pf-price">Giá bán (VNĐ) *</label><input class="input" id="pf-price" type="number" min="0" step="1000" value="'+(p.price!=null&&p.price!==''?parseFloat(p.price):'')+'">'+fieldErr('price')+'</div>'
    +'<div class="f-field"><label for="pf-compare">Giá gốc gạch ngang (VNĐ)</label><input class="input" id="pf-compare" type="number" min="0" step="1000" value="'+(p.compare_at_price?parseFloat(p.compare_at_price):'')+'"><div class="hint">Database chỉ có giá bán + giá gốc; không có trường giá khuyến mãi riêng.</div>'+fieldErr('compare_at_price')+'</div>'
    +(can('inventory.view')?'<div class="f-field"><label for="pf-cost">Giá vốn (VNĐ)</label><input class="input" id="pf-cost" type="number" min="0" step="1000" value="'+(p.cost_price?parseFloat(p.cost_price):'')+'"></div>':'')
    +'<div class="f-field"><label for="pf-material">Chất liệu</label><input class="input" id="pf-material" value="'+esc(p.material||'')+'"></div>'
    +'<div class="f-field full"><label for="pf-short">Mô tả ngắn</label><textarea class="input" id="pf-short" rows="2">'+esc(p.short_description||'')+'</textarea></div>'
    +'<div class="f-field full"><label for="pf-desc">Mô tả chi tiết</label><textarea class="input" id="pf-desc" rows="5">'+esc(p.description||'')+'</textarea></div>'
    +'<div class="f-field full"><label for="pf-care">Hướng dẫn bảo quản</label><textarea class="input" id="pf-care" rows="2">'+esc(p.care_instructions||'')+'</textarea></div>'
    +'<div class="f-field"><label for="pf-meta-title">Meta title (SEO)</label><input class="input" id="pf-meta-title" value="'+esc(p.meta_title||'')+'"></div>'
    +'<div class="f-field"><label><input type="checkbox" id="pf-featured" '+(p.is_featured?'checked':'')+'> Sản phẩm nổi bật</label>'
    +'<div class="hint">Tags chưa có trong database nên không hiển thị trường giả.</div></div>'
    +'</div></div>';

  /* Biến thể */
  html+='<h2 class="section-title">Biến thể màu × size</h2><div class="panel" style="padding:8px 14px">'
    +(can('products.manage_variants')
      ?'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="var-add">+ Thêm biến thể</button>'
       +'<span style="color:var(--muted);font-size:13px">SKU tự đề xuất từ SKU sản phẩm + màu + size, sửa được; hệ thống chống trùng SKU và tổ hợp màu/size. Tồn chỉ đọc.</span></div>'
      :'<p style="color:var(--muted);padding:14px 6px">Bạn không có quyền quản lý biến thể (products.manage_variants).</p>')
    +'<div class="tbl-wrap"><table class="tbl var-table" style="min-width:900px"><thead><tr><th>SKU *</th><th>Màu</th><th>Size</th><th>Giá riêng</th><th>Giá gốc</th><th>Barcode</th><th>Trạng thái</th><th class="num">Tồn khả dụng</th><th></th></tr></thead><tbody id="var-body">'
    +pform.variants.map(function(v,i){return variantRow(v,i,tax);}).join('')
    +'</tbody></table></div>'
    +(pform.variants.length?'':'<div class="empty-box">Chưa có biến thể nào.</div>')
    +'</div>';

  /* Hình ảnh */
  html+='<h2 class="section-title">Hình ảnh</h2><div class="panel">';
  if(can('products.manage_images')){
    html+='<div class="drop"><p style="margin-bottom:10px">Tải ảnh thật JPG/PNG/WebP, tối đa 5MB/ảnh, tối đa 20 ảnh mỗi lần.</p>'
      +'<input type="file" id="pf-files" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple aria-label="Chọn ảnh sản phẩm">'
      +'<div class="hint" style="margin-top:8px">'+(isEdit?'Ảnh chọn sẽ tải lên ngay.':'Ảnh chọn sẽ tải lên sau khi tạo sản phẩm.')+' Dùng nút ← → để sắp xếp thứ tự.</div></div>';
  }
  var allImgs=pform.images.map(function(im){return {existing:im};})
    .concat(pform.pending.map(function(f){return {pending:f};}));
  if(allImgs.length){
    html+='<div class="img-grid">'+allImgs.map(function(entry,i){
      if(entry.existing){
        var im=entry.existing;
        return '<div class="img-card"><img src="'+esc(im.url||'')+'" alt="'+esc(im.alt_text||'')+'">'
          +'<input class="input img-alt" data-id="'+im.id+'" value="'+esc(im.alt_text||'')+'" placeholder="Alt text" '+(can('products.manage_images')?'':'disabled')+'>'
          +'<div class="acts">'
          +(im.is_primary?'<span class="pill ok">Ảnh chính</span>'
            :(can('products.manage_images')?'<button type="button" class="icon-act" data-img="primary" data-id="'+im.id+'">Đặt chính</button>':''))
          +(can('products.manage_images')?'<button type="button" class="icon-act" data-img="left" data-i="'+i+'">←</button><button type="button" class="icon-act" data-img="right" data-i="'+i+'">→</button>'
            +'<button type="button" class="icon-act danger" data-img="del" data-id="'+im.id+'">Xóa</button>':'')
          +'</div></div>';
      }
      return '<div class="img-card"><img src="'+entry.pending.preview+'" alt="">'
        +'<div style="font-size:12.5px;color:var(--muted);margin-top:6px">'+esc(entry.pending.file.name)+' (chờ tải lên)</div>'
        +'<div class="acts"><button type="button" class="icon-act danger" data-img="del-pending" data-i="'+i+'">Bỏ ảnh</button></div></div>';
    }).join('')+'</div>';
  }else html+='<div class="empty-box">Chưa có hình ảnh.</div>';
  html+='</div>';

  html+='<div class="toolbar" style="margin-top:22px"><button type="button" class="btn btn-ghost" id="pf-cancel" style="width:auto">Hủy</button><span class="spacer"></span>'
    +'<button type="submit" class="btn btn-primary" id="pf-save" style="width:auto" '+(pform.saving?'disabled':'')+'>'
    +(pform.saving?'Đang lưu…':(isEdit?'Lưu thay đổi':'Tạo sản phẩm'))+'</button></div></form>';
  c.innerHTML=html;
  bindProductForm(tax);
}
function variantRow(v,i,tax){
  var dis=can('products.manage_variants')?'':'disabled';
  return '<tr data-var="'+i+'"'+(v.remove||v.deleted?' style="opacity:.45"':'')+'>'
    +'<td><input class="input v-sku" value="'+esc(v.sku||'')+'" placeholder="SKU" '+dis+'></td>'
    +'<td><select class="input v-color" '+dis+'><option value="">—</option>'
    +tax.colors.map(function(x){return '<option value="'+x.id+'"'+(String(v.color_id)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select></td>'
    +'<td><select class="input v-size" '+dis+'><option value="">—</option>'
    +tax.sizes.map(function(x){return '<option value="'+x.id+'"'+(String(v.size_id)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select></td>'
    +'<td><input class="input v-price" type="number" min="0" step="1000" value="'+(v.price!==''&&v.price!=null?v.price:'')+'" '+dis+'></td>'
    +'<td><input class="input v-compare" type="number" min="0" step="1000" value="'+(v.compare_at_price||'')+'" '+dis+'></td>'
    +'<td><input class="input v-barcode" value="'+esc(v.barcode||'')+'" '+dis+'></td>'
    +'<td><select class="input v-status" '+dis+'><option value="active"'+(v.status==='active'?' selected':'')+'>Đang bán</option><option value="inactive"'+(v.status==='inactive'?' selected':'')+'>Ngừng bán</option></select>'
    +(v.deleted?'<span class="pill bad">Đã xóa</span>':'')+'</td>'
    +'<td class="num">'+(v.id?(v.quantity_available==null?'—':fmtNum(v.quantity_available)):'0 (mới)')+'</td>'
    +'<td>'+(can('products.manage_variants')
      ?(v.deleted
        ?'<button type="button" class="icon-act" data-var-act="restore" data-i="'+i+'">Khôi phục</button>'
        :'<button type="button" class="icon-act danger" data-var-act="remove" data-i="'+i+'">'+(v.remove?'Hoàn tác':'Xóa')+'</button>')
      :'')+'</td></tr>';
}
function syncVariantsFromDOM(){
  Array.prototype.forEach.call(document.querySelectorAll('#var-body tr[data-var]'),function(tr){
    var v=pform.variants[parseInt(tr.getAttribute('data-var'),10)];if(!v)return;
    v.sku=tr.querySelector('.v-sku').value.trim();
    v.color_id=tr.querySelector('.v-color').value;
    v.size_id=tr.querySelector('.v-size').value;
    v.price=tr.querySelector('.v-price').value;
    v.compare_at_price=tr.querySelector('.v-compare').value;
    v.barcode=tr.querySelector('.v-barcode').value.trim();
    v.status=tr.querySelector('.v-status').value;
  });
}
function suggestVariantSku(v,tax){
  var base=($('pf-sku')&&$('pf-sku').value.trim())||slugify($('pf-name')?$('pf-name').value:'').toUpperCase().slice(0,12)||'VDN';
  var color=tax.colors.filter(function(x){return String(x.id)===String(v.color_id);})[0];
  var size=tax.sizes.filter(function(x){return String(x.id)===String(v.size_id);})[0];
  return [base,color?slugify(color.name).toUpperCase():'',size?String(size.code||size.name).toUpperCase():'']
    .filter(Boolean).join('-');
}
function bindProductForm(tax){
  var name=$('pf-name'),slug=$('pf-slug');
  if(name&&slug&&pform.mode==='create'){
    name.addEventListener('input',function(){if(!slug.dataset.touched)slug.value=slugify(name.value);});
    slug.addEventListener('input',function(){slug.dataset.touched='1';});
  }
  var cancel=$('pf-cancel');
  if(cancel)cancel.addEventListener('click',function(){go('products');});
  var add=$('var-add');
  if(add)add.addEventListener('click',function(){
    syncVariantsFromDOM();captureDraft();
    pform.variants.push({id:null,sku:'',color_id:'',size_id:'',price:$('pf-price').value||'',compare_at_price:'',barcode:'',status:'active',remove:false});
    renderProductForm();
  });
  Array.prototype.forEach.call(document.querySelectorAll('#var-body tr[data-var]'),function(tr){
    var i=parseInt(tr.getAttribute('data-var'),10);
    ['.v-color','.v-size'].forEach(function(sel){
      var el=tr.querySelector(sel);
      if(el)el.addEventListener('change',function(){
        syncVariantsFromDOM();captureDraft();
        var v=pform.variants[i];
        if(!v.id)v.sku=suggestVariantSku(v,tax);
        renderProductForm();
      });
    });
  });
  Array.prototype.forEach.call(document.querySelectorAll('[data-var-act]'),function(b){
    b.addEventListener('click',function(){
      syncVariantsFromDOM();captureDraft();
      var v=pform.variants[parseInt(b.getAttribute('data-i'),10)];
      if(b.getAttribute('data-var-act')==='restore'){
        api('/admin/products/'+pform.id+'/variants/'+v.id+'/restore',{method:'POST'}).then(function(res){
          if(res.status===200){toast('Đã khôi phục biến thể.');openProductForm('edit',pform.id);}
          else toast((res.body&&res.body.message)||'Khôi phục thất bại.',true);
        });
      }else{
        if(!v.id){pform.variants.splice(parseInt(b.getAttribute('data-i'),10),1);}
        else v.remove=!v.remove;
        renderProductForm();
      }
    });
  });
  var files=$('pf-files');
  if(files)files.addEventListener('change',function(){
    var chosen=Array.prototype.slice.call(files.files);
    var bad=chosen.filter(function(f){return f.size>5*1024*1024||!/image\/(jpeg|png|webp)/.test(f.type);});
    if(bad.length){toast('Có ảnh không đúng định dạng JPG/PNG/WebP hoặc vượt 5MB.',true);files.value='';return;}
    if(pform.mode==='edit'){
      var fd=new FormData();
      chosen.forEach(function(f){fd.append('images[]',f);});
      apiForm('/admin/products/'+pform.id+'/images',fd).then(function(res){
        if(res.status===201){toast('Đã tải lên '+chosen.length+' ảnh.');openProductForm('edit',pform.id);}
        else toast((res.body&&res.body.message)||'Tải ảnh thất bại.',true);
      }).catch(function(){toast('Không kết nối được máy chủ.',true);});
    }else{
      captureDraft();chosen.forEach(function(f){pform.pending.push({file:f,preview:URL.createObjectURL(f)});});
      renderProductForm();
    }
  });
  Array.prototype.forEach.call(document.querySelectorAll('.img-alt'),function(inp){
    inp.addEventListener('change',function(){
      api('/admin/products/'+pform.id+'/images/'+inp.getAttribute('data-id'),
        {method:'PATCH',body:{alt_text:inp.value}}).then(function(res){
        if(res.status===200)toast('Đã cập nhật alt text.');
        else toast((res.body&&res.body.message)||'Cập nhật alt text thất bại.',true);
      });
    });
  });
  Array.prototype.forEach.call(document.querySelectorAll('[data-img]'),function(b){
    b.addEventListener('click',function(){
      var act=b.getAttribute('data-img');
      if(act==='del-pending'){
        var idx=parseInt(b.getAttribute('data-i'),10)-pform.images.length;
        captureDraft();pform.pending.splice(idx,1);renderProductForm();return;
      }
      if(act==='primary'){
        api('/admin/products/'+pform.id+'/images/'+b.getAttribute('data-id')+'/primary',{method:'POST'})
          .then(function(res){
            if(res.status===200){toast('Đã đặt ảnh chính.');openProductForm('edit',pform.id);}
            else toast((res.body&&res.body.message)||'Thao tác thất bại.',true);
          });
      }else if(act==='del'){
        openConfirm('Xóa hình ảnh?','Ảnh sẽ bị xóa khỏi sản phẩm và tệp tải lên sẽ bị xóa khỏi hệ thống.','Xóa',function(){
          api('/admin/products/'+pform.id+'/images/'+b.getAttribute('data-id'),{method:'DELETE'})
            .then(function(res){
              if(res.status===200){toast('Đã xóa hình ảnh.');openProductForm('edit',pform.id);}
              else toast((res.body&&res.body.message)||'Xóa ảnh thất bại.',true);
            });
        },true);
      }else if(act==='left'||act==='right'){
        var i=parseInt(b.getAttribute('data-i'),10),j=act==='left'?i-1:i+1;
        if(j<0||j>=pform.images.length)return;
        var ids=pform.images.map(function(im){return im.id;});
        var tmp=ids[i];ids[i]=ids[j];ids[j]=tmp;
        api('/admin/products/'+pform.id+'/images/reorder',{method:'PUT',body:{image_ids:ids}})
          .then(function(res){
            if(res.status===200)openProductForm('edit',pform.id);
            else toast((res.body&&res.body.message)||'Sắp xếp ảnh thất bại.',true);
          });
      }
    });
  });
  var form=$('pf-form');
  if(form)form.addEventListener('submit',function(e){e.preventDefault();saveProduct();});
}
function collectProductBody(){
  function checked(name){
    return Array.prototype.map.call(document.querySelectorAll('input[name="'+name+'"]:checked'),
      function(x){return parseInt(x.value,10);});
  }
  var body={
    name:$('pf-name').value.trim(),
    slug:$('pf-slug').value.trim()||null,
    sku:$('pf-sku').value.trim()||null,
    brand_id:$('pf-brand').value?parseInt($('pf-brand').value,10):null,
    status:$('pf-status').value,
    is_featured:$('pf-featured').checked,
    price:$('pf-price').value===''?null:parseFloat($('pf-price').value),
    compare_at_price:$('pf-compare').value===''?null:parseFloat($('pf-compare').value),
    material:$('pf-material').value.trim()||null,
    short_description:$('pf-short').value.trim()||null,
    description:$('pf-desc').value.trim()||null,
    care_instructions:$('pf-care').value.trim()||null,
    meta_title:$('pf-meta-title').value.trim()||null,
    category_ids:checked('pf-cats'),
    collection_ids:checked('pf-cols')
  };
  var cost=$('pf-cost');
  if(cost)body.cost_price=cost.value===''?null:parseFloat(cost.value);
  return body;
}
function variantBody(v){
  return {sku:v.sku,color_id:v.color_id?parseInt(v.color_id,10):null,
    size_id:v.size_id?parseInt(v.size_id,10):null,
    price:v.price===''?0:parseFloat(v.price),
    compare_at_price:v.compare_at_price===''?null:parseFloat(v.compare_at_price),
    barcode:v.barcode||null,status:v.status};
}
function showFormErrors(res){
  pform.errors=(res.body&&res.body.errors)||{};
  toast((res.body&&res.body.message)||'Lưu sản phẩm thất bại.',true);
  renderProductForm();
}
function saveProduct(){
  if(pform.saving)return;
  syncVariantsFromDOM();
  var body=collectProductBody();
  if(!body.name||body.price==null){toast('Vui lòng nhập tên sản phẩm và giá bán.',true);return;}
  var activeVariants=pform.variants.filter(function(v){return !v.remove&&!v.deleted;});
  if(activeVariants.some(function(v){return !v.sku;})){toast('Mọi biến thể phải có SKU.',true);return;}
  pform.saving=true;pform.errors={};renderProductForm();
  var done=function(){pform.saving=false;};

  if(pform.mode==='create'){
    if(can('products.manage_variants')&&activeVariants.length)
      body.variants=activeVariants.map(variantBody);
    api('/admin/products',{method:'POST',body:body}).then(function(res){
      if(res.status!==201){done();showFormErrors(res);return;}
      var id=res.body.data.id;
      var finish=function(){done();toast('Đã tạo sản phẩm.');go('products');loadProducts();};
      if(pform.pending.length&&can('products.manage_images')){
        var fd=new FormData();
        pform.pending.forEach(function(x){fd.append('images[]',x.file);});
        apiForm('/admin/products/'+id+'/images',fd).then(function(r2){
          if(r2.status!==201)toast('Sản phẩm đã tạo nhưng tải ảnh thất bại: '+((r2.body&&r2.body.message)||''),true);
          finish();
        }).catch(finish);
      }else finish();
    }).catch(function(){done();toast('Không kết nối được máy chủ.',true);renderProductForm();});
    return;
  }

  /* Sửa: sản phẩm trước, rồi từng biến thể (tạo/sửa/xóa) tuần tự. */
  api('/admin/products/'+pform.id,{method:'PUT',body:body}).then(function(res){
    if(res.status!==200){done();showFormErrors(res);return;}
    var jobs=[];
    if(can('products.manage_variants')){
      pform.variants.forEach(function(v){
        if(v.deleted)return;
        if(v.remove&&v.id)jobs.push(api('/admin/products/'+pform.id+'/variants/'+v.id,{method:'DELETE'}));
        else if(v.id)jobs.push(api('/admin/products/'+pform.id+'/variants/'+v.id,{method:'PUT',body:variantBody(v)}));
        else if(!v.remove)jobs.push(api('/admin/products/'+pform.id+'/variants',{method:'POST',body:variantBody(v)}));
      });
    }
    Promise.all(jobs).then(function(results){
      done();
      var failed=results.filter(function(r){return r.status>=400;});
      if(failed.length){
        toast('Sản phẩm đã lưu nhưng '+failed.length+' biến thể lỗi: '+((failed[0].body&&failed[0].body.message)||''),true);
        openProductForm('edit',pform.id);
      }else{
        toast('Đã lưu sản phẩm.');
        go('products');loadProducts();
      }
    });
  }).catch(function(){done();toast('Không kết nối được máy chủ.',true);renderProductForm();});
}

/* ---------- Catalog Management (Giai đoạn 4) ---------- */
var CATALOG={
 categories:{label:'Danh mục',perm:'categories.manage',soft:true,desc:'Cây danh mục cha/con của cửa hàng. Không xóa được danh mục còn sản phẩm hoặc danh mục con.',
  statuses:[['active','Đang hoạt động'],['inactive','Ngừng hoạt động']]},
 brands:{label:'Thương hiệu',perm:'brands.manage',soft:true,desc:'Thương hiệu gắn với sản phẩm. Không xóa được thương hiệu còn sản phẩm liên kết.',
  statuses:[['active','Đang hoạt động'],['inactive','Ngừng hoạt động']]},
 colors:{label:'Màu sắc',perm:'colors.manage',soft:false,desc:'Bảng màu dùng cho biến thể. Không xóa được màu đang được biến thể sử dụng.',
  statuses:[['1','Đang hoạt động'],['0','Ngừng hoạt động']]},
 sizes:{label:'Kích thước',perm:'sizes.manage',soft:false,desc:'Bảng size dùng cho biến thể (schema hiện tại chưa có nhóm kích thước). Không xóa được size đang được biến thể sử dụng.',
  statuses:[['1','Đang hoạt động'],['0','Ngừng hoạt động']]},
 collections:{label:'Bộ sưu tập',perm:'collections.manage',soft:true,desc:'Bộ sưu tập thương hiệu VELNORA DAILY và sản phẩm thuộc từng bộ sưu tập.',
  statuses:[['active','Đang hoạt động'],['draft','Nháp'],['inactive','Ngừng hoạt động']]}
};
var cat={type:'categories',page:1,per:20,keyword:'',status:'',trashed:'',sort:'sort_order',
 items:[],meta:null,loading:false,error:null,allCats:[],
 form:null,colProducts:null,colSearch:[],colKw:''};
function catCfg(){return CATALOG[cat.type];}
function catStatusPill(x){
 if(cat.type==='colors'||cat.type==='sizes')
  return x.is_active?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill mut">Ngừng hoạt động</span>';
 var map={active:['Đang hoạt động','ok'],inactive:['Ngừng hoạt động','warn'],draft:['Nháp','mut']};
 var m=map[x.status]||[x.status,'mut'];
 return '<span class="pill '+m[1]+'">'+esc(m[0])+'</span>';
}
function catQuery(){
 var q=new URLSearchParams();
 q.set('page',cat.page);q.set('per_page',cat.per);q.set('sort',cat.sort);
 if(cat.keyword)q.set('keyword',cat.keyword);
 if(cat.status!==''){
   if(cat.type==='colors'||cat.type==='sizes')q.set('is_active',cat.status);
   else q.set('status',cat.status);
 }
 if(catCfg().soft&&cat.trashed)q.set('trashed',cat.trashed);
 return q.toString();
}
function loadCatalog(){
 cat.loading=true;cat.error=null;renderCatalog();
 var jobs=[api('/admin/'+cat.type+'?'+catQuery())];
 if(cat.type==='categories')jobs.push(api('/admin/categories?per_page=100&trashed=with'));
 Promise.all(jobs).then(function(rs){
  cat.loading=false;var res=rs[0];
  if(res.status===200){cat.items=res.body.data||[];cat.meta=res.body.meta||null;}
  else if(res.status===401){localStorage.removeItem(TOKEN_KEY);showLogin('Phiên đăng nhập đã hết hạn.');return;}
  else cat.error=(res.body&&res.body.message)||'Không tải được dữ liệu.';
  if(rs[1]&&rs[1].status===200)cat.allCats=rs[1].body.data||[];
  if(state.route===cat.type&&!cat.form)renderCatalog();
 }).catch(function(){cat.loading=false;cat.error='Không kết nối được máy chủ.';
  if(state.route===cat.type&&!cat.form)renderCatalog();});
}
function catDepth(x,byId){
 var d=0,cur=x,guard=0;
 while(cur&&cur.parent_id&&byId[cur.parent_id]&&guard++<20){d++;cur=byId[cur.parent_id];}
 return d;
}
function catRow(x,byId){
 var cfg=catCfg(),deleted=!!x.deleted_at;
 var nameCell='';
 if(cat.type==='categories'){
   var indent=catDepth(x,byId)*22;
   nameCell='<div style="padding-left:'+indent+'px"><b>'+(indent?'↳ ':'')+esc(x.name)+'</b>'
     +'<br><span style="color:var(--muted);font-size:12px">'+esc(x.slug)+'</span></div>';
 }else if(cat.type==='colors'){
   nameCell='<div style="display:flex;gap:10px;align-items:center"><span aria-hidden="true" style="width:26px;height:26px;border-radius:50%;border:1px solid var(--border);background:'+esc(x.hex_code)+'"></span>'
     +'<div><b>'+esc(x.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(x.hex_code)+' · '+esc(x.slug)+'</span></div></div>';
 }else if(cat.type==='sizes'){
   nameCell='<b>'+esc(x.name)+'</b><br><span style="color:var(--muted);font-size:12px">Mã '+esc(x.code)+'</span>';
 }else{
   var img=x.image_url||x.logo_url;
   nameCell='<div class="prod-cell">'+(img?'<img src="'+esc(img)+'" alt="">':'<img alt="">')
     +'<div><b>'+esc(x.name)+'</b><span>'+esc(x.slug)+'</span></div></div>';
 }
 var count=(cat.type==='colors'||cat.type==='sizes')?(x.variants_count||0):(x.products_count||0);
 var countLabel=(cat.type==='colors'||cat.type==='sizes')?'biến thể':'sản phẩm';
 var extra='';
 if(cat.type==='categories')extra='<td class="num">'+fmtNum(x.children_count||0)+'</td>';
 var acts='<div class="row-actions">';
 if(deleted){
   acts+='<button type="button" class="icon-act" data-cat="restore" data-id="'+x.id+'">Khôi phục</button>';
 }else{
   acts+='<button type="button" class="icon-act" data-cat="edit" data-id="'+x.id+'">Sửa</button>'
     +'<button type="button" class="icon-act" data-cat="toggle" data-id="'+x.id+'">'
     +(((cat.type==='colors'||cat.type==='sizes')?x.is_active:x.status==='active')?'Tắt':'Bật')+'</button>'
     +'<button type="button" class="icon-act danger" data-cat="del" data-id="'+x.id+'">Xóa</button>';
 }
 acts+='</div>';
 return '<tr><td>'+nameCell+'</td>'+extra
  +'<td class="num"><b>'+fmtNum(count)+'</b> '+countLabel+'</td>'
  +'<td class="num">'+fmtNum(x.sort_order||0)+'</td>'
  +'<td>'+(deleted?'<span class="pill bad">Đã xóa</span>':catStatusPill(x))+'</td>'
  +'<td>'+acts+'</td></tr>';
}
function renderCatalog(){
 var cfg=catCfg(),item=ALL_ITEMS.filter(function(i){return i.id===cat.type;})[0],c=$('content');
 if(cat.form){renderCatalogForm();return;}
 var html=pageHead(item,cfg.desc);
 html+='<div class="toolbar">'
  +'<input type="search" id="cat-kw" class="input" placeholder="Tìm '+esc(cfg.label.toLowerCase())+'…" value="'+esc(cat.keyword)+'" aria-label="Tìm kiếm">'
  +'<select id="cat-status" class="input" aria-label="Lọc trạng thái"><option value="">Mọi trạng thái</option>'
  +cfg.statuses.map(function(s){return '<option value="'+s[0]+'"'+(cat.status===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>'
  +(cfg.soft?'<select id="cat-trashed" class="input" aria-label="Lọc đã xóa"><option value="">Chưa xóa</option>'
    +'<option value="only"'+(cat.trashed==='only'?' selected':'')+'>Đã xóa</option>'
    +'<option value="with"'+(cat.trashed==='with'?' selected':'')+'>Tất cả</option></select>':'')
  +'<select id="cat-sort" class="input" aria-label="Sắp xếp">'
  +[['sort_order','Thứ tự hiển thị'],['name','Tên A–Z'],['-name','Tên Z–A'],['newest','Mới nhất'],['oldest','Cũ nhất']]
    .concat(cfg.soft?[['products','Nhiều sản phẩm nhất']]:[])
    .map(function(s){return '<option value="'+s[0]+'"'+(cat.sort===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>'
  +'<span class="spacer"></span>'
  +'<button type="button" class="btn btn-primary btn-sm" id="cat-add">＋ Thêm '+esc(cfg.label.toLowerCase())+'</button></div>';

 if(cat.loading&&!cat.items.length){
   html+='<div class="panel"><div class="skel" style="height:22px;margin-bottom:12px"></div>'
     +'<div class="skel" style="height:22px;margin-bottom:12px"></div><div class="skel" style="height:22px"></div></div>';
 }else if(cat.error){
   html+='<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(cat.error)+'</p>'
     +'<button type="button" class="btn btn-ghost btn-sm" id="cat-retry">Thử lại</button></div></div>';
 }else if(!cat.items.length){
   html+='<div class="panel"><div class="empty-box">Chưa có '+esc(cfg.label.toLowerCase())+' nào khớp bộ lọc.</div></div>';
 }else{
   var byId={};cat.allCats.forEach(function(x){byId[x.id]=x;});
   cat.items.forEach(function(x){byId[x.id]=x;});
   html+='<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>'+esc(cfg.label)+'</th>'
     +(cat.type==='categories'?'<th class="num">Danh mục con</th>':'')
     +'<th class="num">Liên kết</th><th class="num">Thứ tự</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
     +cat.items.map(function(x){return catRow(x,byId);}).join('')
     +'</tbody></table></div>';
   if(cat.meta){
     html+='<div class="pager"><span>Hiển thị '+fmtNum(cat.items.length)+' / '+fmtNum(cat.meta.total)+' mục · Trang '+cat.meta.current_page+'/'+cat.meta.last_page+'</span>'
       +'<span class="spacer"></span>'
       +'<label>Mỗi trang <select id="cat-per" class="input" style="padding:6px 8px">'
       +[10,20,50].map(function(n){return '<option value="'+n+'"'+(cat.per===n?' selected':'')+'>'+n+'</option>';}).join('')+'</select></label>'
       +'<button type="button" class="icon-act" id="cat-prev" '+(cat.meta.current_page<=1?'disabled':'')+'>← Trước</button>'
       +'<button type="button" class="icon-act" id="cat-next" '+(cat.meta.current_page>=cat.meta.last_page?'disabled':'')+'>Sau →</button></div>';
   }
   html+='</section>';
 }
 c.innerHTML=html;
 bindCatalogList();
}
function bindCatalogList(){
 var kw=$('cat-kw'),timer=null;
 if(kw)kw.addEventListener('input',function(){
   clearTimeout(timer);timer=setTimeout(function(){cat.keyword=kw.value.trim();cat.page=1;loadCatalog();},350);
 });
 var st=$('cat-status');if(st)st.addEventListener('change',function(){cat.status=st.value;cat.page=1;loadCatalog();});
 var tr=$('cat-trashed');if(tr)tr.addEventListener('change',function(){cat.trashed=tr.value;cat.page=1;loadCatalog();});
 var so=$('cat-sort');if(so)so.addEventListener('change',function(){cat.sort=so.value;cat.page=1;loadCatalog();});
 var per=$('cat-per');if(per)per.addEventListener('change',function(){cat.per=parseInt(per.value,10);cat.page=1;loadCatalog();});
 var prev=$('cat-prev');if(prev)prev.addEventListener('click',function(){cat.page--;loadCatalog();});
 var next=$('cat-next');if(next)next.addEventListener('click',function(){cat.page++;loadCatalog();});
 var retry=$('cat-retry');if(retry)retry.addEventListener('click',loadCatalog);
 var add=$('cat-add');if(add)add.addEventListener('click',function(){openCatalogForm('create',null);});
 Array.prototype.forEach.call(document.querySelectorAll('[data-cat]'),function(b){
   b.addEventListener('click',function(){
     var id=parseInt(b.getAttribute('data-id'),10),act=b.getAttribute('data-cat');
     var x=cat.items.filter(function(i){return i.id===id;})[0];
     if(act==='edit')openCatalogForm('edit',x);
     else if(act==='toggle')toggleCatalog(x);
     else if(act==='restore'){
       api('/admin/'+cat.type+'/'+id+'/restore',{method:'POST'}).then(function(res){
         if(res.status===200){toast('Đã khôi phục '+catCfg().label.toLowerCase()+'.');loadCatalog();}
         else toast((res.body&&res.body.message)||'Khôi phục thất bại.',true);
       });
     }else if(act==='del'){
       openConfirm('Xóa '+catCfg().label.toLowerCase()+'?',
         '“'+(x?x.name:'')+'” sẽ bị xóa'+(catCfg().soft?' mềm (khôi phục được)':' hẳn')+'. Hệ thống sẽ chặn nếu còn dữ liệu liên kết đang dùng.',
         'Xóa',function(){
           api('/admin/'+cat.type+'/'+id,{method:'DELETE'}).then(function(res){
             if(res.status===200){toast('Đã xóa '+catCfg().label.toLowerCase()+'.');loadCatalog();}
             else toast(firstError(res)||'Xóa thất bại.',true);
           });
         },true);
     }
   });
 });
}
function firstError(res){
 var e=res.body&&res.body.errors;
 if(e){var k=Object.keys(e)[0];if(k&&e[k]&&e[k][0])return e[k][0];}
 return res.body&&res.body.message;
}
function toggleCatalog(x){
 var body;
 if(cat.type==='colors'||cat.type==='sizes')body={is_active:!x.is_active};
 else body={status:x.status==='active'?'inactive':'active'};
 api('/admin/'+cat.type+'/'+x.id,{method:'PATCH',body:body}).then(function(res){
   if(res.status===200){toast('Đã cập nhật trạng thái.');loadCatalog();}
   else toast(firstError(res)||'Cập nhật trạng thái thất bại.',true);
 });
}
function openCatalogForm(mode,x){
 cat.form={mode:mode,id:x?x.id:null,data:x||{},errors:{},saving:false};
 cat.colProducts=null;cat.colSearch=[];cat.colKw='';
 if(cat.type==='categories'&&!cat.allCats.length){
   api('/admin/categories?per_page=100&trashed=with').then(function(res){
     if(res.status===200)cat.allCats=res.body.data||[];
     if(cat.form)renderCatalogForm();
   });
 }
 if(cat.type==='collections'&&mode==='edit')loadCollectionProducts();
 renderCatalogForm();
}
function catFieldErr(name){
 var e=cat.form.errors[name];
 return e&&e[0]?'<div class="err">'+esc(e[0])+'</div>':'';
}
function textField(id,label,value,opts){
 opts=opts||{};
 return '<div class="f-field'+(opts.full?' full':'')+'"><label for="'+id+'">'+esc(label)+'</label>'
  +(opts.area
    ?'<textarea class="input" id="'+id+'" rows="'+(opts.rows||3)+'">'+esc(value||'')+'</textarea>'
    :'<input class="input" id="'+id+'" type="'+(opts.type||'text')+'" value="'+esc(value==null?'':value)+'"'+(opts.ph?' placeholder="'+esc(opts.ph)+'"':'')+'>')
  +(opts.hint?'<div class="hint">'+esc(opts.hint)+'</div>':'')
  +catFieldErr(opts.err||id.replace('cf-',''))+'</div>';
}
function statusField(current){
 var opts=catCfg().statuses;
 return '<div class="f-field"><label for="cf-status">Trạng thái</label><select class="input" id="cf-status">'
  +opts.map(function(s){return '<option value="'+s[0]+'"'+(String(current)===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')
  +'</select>'+catFieldErr('status')+'</div>';
}
function imageField(path,label){
 return '<div class="f-field full"><label>'+esc(label)+'</label>'
  +'<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">'
  +(path?'<img id="cf-img-preview" src="'+esc(path)+'" alt="" style="width:96px;height:72px;object-fit:cover;border-radius:10px;border:1px solid var(--border)">'
        :'<img id="cf-img-preview" alt="" style="display:none;width:96px;height:72px;object-fit:cover;border-radius:10px;border:1px solid var(--border)">')
  +'<input class="input" id="cf-image-path" type="text" value="'+esc(path||'')+'" placeholder="/assets/… hoặc đường dẫn ảnh đã tải" style="flex:1;min-width:220px">'
  +'<label class="btn btn-ghost btn-sm" style="cursor:pointer">Tải ảnh lên<input type="file" id="cf-image-file" accept=".jpg,.jpeg,.png,.webp" hidden></label>'
  +'</div><div class="hint">JPG/PNG/WebP tối đa 5 MB. Ảnh tải lên được lưu thật vào hệ thống.</div>'
  +catFieldErr('image_path')+catFieldErr('logo_path')+'</div>';
}
function descendantIds(id){
 var out={},changed=true;
 while(changed){changed=false;
   cat.allCats.forEach(function(x){
     if(x.parent_id&&(x.parent_id===id||out[x.parent_id])&&!out[x.id]){out[x.id]=true;changed=true;}
   });
 }
 return out;
}
function renderCatalogForm(){
 var cfg=catCfg(),f=cat.form,d=f.data,item=ALL_ITEMS.filter(function(i){return i.id===cat.type;})[0],c=$('content');
 var title=(f.mode==='create'?'Thêm ':'Chỉnh sửa ')+cfg.label.toLowerCase();
 var html=pageHead(item,cfg.desc);
 html+='<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="cf-back">← Danh sách</button>'
  +'<span class="spacer"></span><b style="color:var(--black)">'+esc(title)+'</b></div>';
 html+='<form id="cf-form" novalidate><section class="panel"><div class="form-grid">';
 html+=textField('cf-name','Tên '+cfg.label.toLowerCase()+' *',d.name,{ph:'Nhập tên…'});
 if(cat.type==='sizes'){
   html+=textField('cf-code','Mã kích thước *',d.code,{ph:'VD: M, XL, 38',hint:'Chữ in hoa/số, duy nhất trong hệ thống.'});
 }else{
   html+=textField('cf-slug','Slug',d.slug,{ph:'tu-dong-tu-ten',hint:'Để trống sẽ tự tạo từ tên.'});
 }
 if(cat.type==='categories'){
   var banned=f.id?descendantIds(f.id):{};
   html+='<div class="f-field"><label for="cf-parent">Danh mục cha</label><select class="input" id="cf-parent">'
     +'<option value="">— Danh mục gốc —</option>'
     +cat.allCats.filter(function(x){return !x.deleted_at&&x.id!==f.id&&!banned[x.id];})
       .map(function(x){return '<option value="'+x.id+'"'+(String(d.parent_id)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')
     +'</select>'+catFieldErr('parent_id')+'</div>';
 }
 if(cat.type==='colors'){
   html+='<div class="f-field"><label for="cf-hex">Mã màu HEX *</label>'
     +'<div style="display:flex;gap:10px;align-items:center">'
     +'<input type="color" id="cf-hex-picker" value="'+esc(/^#[0-9A-Fa-f]{6}$/.test(d.hex_code||'')?d.hex_code:'#F7F4EF')+'" aria-label="Chọn màu" style="width:52px;height:42px;border:1px solid var(--border);border-radius:10px;background:var(--white);padding:4px">'
     +'<input class="input" id="cf-hex" type="text" value="'+esc(d.hex_code||'')+'" placeholder="#F7F4EF" style="flex:1"></div>'
     +catFieldErr('hex_code')+'</div>';
 }
 if(cat.type==='categories'||cat.type==='brands'||cat.type==='collections'){
   html+=textField('cf-desc','Mô tả',d.description,{area:true,full:true});
   html+=imageField(cat.type==='brands'?d.logo_path:d.image_path,cat.type==='brands'?'Logo thương hiệu':'Hình ảnh');
 }
 html+=statusField((cat.type==='colors'||cat.type==='sizes')?(d.is_active===false?'0':'1'):(d.status||'active'));
 html+=textField('cf-sort','Thứ tự hiển thị',d.sort_order==null?0:d.sort_order,{type:'number'});
 if(cat.type==='collections'){
   html+=textField('cf-starts','Ngày bắt đầu',(d.starts_at||'').slice(0,10),{type:'date'});
   html+=textField('cf-ends','Ngày kết thúc',(d.ends_at||'').slice(0,10),{type:'date'});
 }
 if(cat.type==='categories'||cat.type==='collections'){
   html+=textField('cf-meta-title','Meta title',d.meta_title);
   html+=textField('cf-meta-desc','Meta description',d.meta_description,{area:true,rows:2});
 }
 html+='</div>';
 html+='<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px">'
  +'<button type="button" class="btn btn-ghost btn-sm" id="cf-cancel">Hủy</button>'
  +'<button type="submit" class="btn btn-primary btn-sm" id="cf-save" '+(f.saving?'disabled':'')+'>'
  +(f.saving?'Đang lưu…':'Lưu '+cfg.label.toLowerCase())+'</button></div>';
 html+='</section></form>';

 if(cat.type==='collections'&&f.mode==='edit'){
   html+='<section class="panel" style="margin-top:16px"><div class="panel-head"><h2>Sản phẩm trong bộ sưu tập</h2></div>';
   if(cat.colProducts===null)html+='<div class="skel" style="height:60px"></div>';
   else if(!cat.colProducts.length)html+='<div class="empty-box">Chưa có sản phẩm nào trong bộ sưu tập này.</div>';
   else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm</th><th>SKU</th><th class="num">Giá</th><th>Thao tác</th></tr></thead><tbody>'
     +cat.colProducts.map(function(p){
       var img=p.images&&p.images[0]?(p.images[0].image_url||p.images[0].url):null;
       return '<tr><td><div class="prod-cell">'+(img?'<img src="'+esc(img)+'" alt="">':'<img alt="">')
         +'<div><b>'+esc(p.name)+'</b><span>'+esc(p.slug||'')+'</span></div></div></td>'
         +'<td>'+esc(p.sku||p.representative_sku||'—')+'</td><td class="num">'+fmtMoney(p.price)+'</td>'
         +'<td><button type="button" class="icon-act danger" data-detach="'+p.id+'">Gỡ</button></td></tr>';
     }).join('')+'</tbody></table></div>';
   html+='<div class="toolbar" style="margin-top:16px"><input type="search" id="col-kw" class="input" placeholder="Tìm sản phẩm để gắn…" value="'+esc(cat.colKw)+'" aria-label="Tìm sản phẩm để gắn">'
     +'<button type="button" class="btn btn-ghost btn-sm" id="col-search">Tìm</button></div>';
   if(cat.colSearch.length){
     var attached={};(cat.colProducts||[]).forEach(function(p){attached[p.id]=true;});
     html+='<div class="tbl-wrap"><table class="tbl"><tbody>'
       +cat.colSearch.map(function(p){
         return '<tr><td><b>'+esc(p.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(p.slug||'')+'</span></td>'
           +'<td class="num">'+fmtMoney(p.price)+'</td>'
           +'<td style="text-align:right">'+(attached[p.id]
             ?'<span class="pill ok">Đã gắn</span>'
             :'<button type="button" class="icon-act" data-attach="'+p.id+'">Gắn vào bộ sưu tập</button>')+'</td></tr>';
       }).join('')+'</tbody></table></div>';
   }
   html+='</section>';
 }
 c.innerHTML=html;
 bindCatalogForm();
}
function loadCollectionProducts(){
 api('/admin/collections/'+cat.form.id+'/products?per_page=100').then(function(res){
   cat.colProducts=res.status===200?(res.body.data||[]):[];
   if(cat.form&&state.route==='collections')renderCatalogForm();
 }).catch(function(){cat.colProducts=[];if(cat.form)renderCatalogForm();});
}
function bindCatalogForm(){
 var back=function(){cat.form=null;renderCatalog();loadCatalog();};
 $('cf-back').addEventListener('click',back);
 $('cf-cancel').addEventListener('click',back);
 var name=$('cf-name'),slug=$('cf-slug');
 if(name&&slug&&cat.form.mode==='create'){
   name.addEventListener('input',function(){if(!slug.dataset.touched)slug.value=slugify(name.value);});
   slug.addEventListener('input',function(){slug.dataset.touched='1';});
 }
 var picker=$('cf-hex-picker'),hex=$('cf-hex');
 if(picker&&hex){
   picker.addEventListener('input',function(){hex.value=picker.value.toUpperCase();});
   hex.addEventListener('input',function(){if(/^#[0-9A-Fa-f]{6}$/.test(hex.value))picker.value=hex.value;});
 }
 var file=$('cf-image-file');
 if(file)file.addEventListener('change',function(){
   if(!file.files.length)return;
   var fd=new FormData();fd.append('image',file.files[0]);
   toast('Đang tải ảnh lên…');
   apiForm('/admin/catalog/images',fd).then(function(res){
     if(res.status===201){
       $('cf-image-path').value=res.body.data.image_path;
       var pv=$('cf-img-preview');pv.src=res.body.data.image_url;pv.style.display='block';
       toast('Đã tải ảnh lên.');
     }else toast(firstError(res)||'Tải ảnh thất bại.',true);
   }).catch(function(){toast('Không kết nối được máy chủ.',true);});
 });
 $('cf-form').addEventListener('submit',function(e){e.preventDefault();saveCatalog();});
 Array.prototype.forEach.call(document.querySelectorAll('[data-detach]'),function(b){
   b.addEventListener('click',function(){
     api('/admin/collections/'+cat.form.id+'/products',{method:'DELETE',body:{product_ids:[parseInt(b.getAttribute('data-detach'),10)]}})
       .then(function(res){
         if(res.status===200){toast('Đã gỡ sản phẩm khỏi bộ sưu tập.');loadCollectionProducts();}
         else toast(firstError(res)||'Gỡ sản phẩm thất bại.',true);
       });
   });
 });
 var search=$('col-search');
 if(search)search.addEventListener('click',function(){
   cat.colKw=$('col-kw').value.trim();
   api('/admin/products?per_page=20&keyword='+encodeURIComponent(cat.colKw)).then(function(res){
     cat.colSearch=res.status===200?(res.body.data||[]):[];
     if(cat.form)renderCatalogForm();
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-attach]'),function(b){
   b.addEventListener('click',function(){
     api('/admin/collections/'+cat.form.id+'/products',{method:'POST',body:{product_ids:[parseInt(b.getAttribute('data-attach'),10)]}})
       .then(function(res){
         if(res.status===200){toast('Đã gắn sản phẩm vào bộ sưu tập.');loadCollectionProducts();}
         else toast(firstError(res)||'Gắn sản phẩm thất bại.',true);
       });
   });
 });
}
function saveCatalog(){
 var f=cat.form;if(!f||f.saving)return;
 var body={name:$('cf-name').value.trim(),sort_order:parseInt($('cf-sort').value||'0',10)};
 if(cat.type==='sizes')body.code=$('cf-code').value.trim().toUpperCase();
 else body.slug=$('cf-slug').value.trim()||null;
 if(cat.type==='categories')body.parent_id=$('cf-parent').value?parseInt($('cf-parent').value,10):null;
 if(cat.type==='colors')body.hex_code=$('cf-hex').value.trim().toUpperCase();
 if(cat.type==='categories'||cat.type==='brands'||cat.type==='collections'){
   body.description=$('cf-desc').value.trim()||null;
   if(cat.type==='brands')body.logo_path=$('cf-image-path').value.trim()||null;
   else body.image_path=$('cf-image-path').value.trim()||null;
 }
 if(cat.type==='colors'||cat.type==='sizes')body.is_active=$('cf-status').value==='1';
 else body.status=$('cf-status').value;
 if(cat.type==='collections'){
   body.starts_at=$('cf-starts').value||null;
   body.ends_at=$('cf-ends').value||null;
 }
 if(cat.type==='categories'||cat.type==='collections'){
   body.meta_title=$('cf-meta-title').value.trim()||null;
   body.meta_description=$('cf-meta-desc').value.trim()||null;
 }
 if(!body.name){toast('Vui lòng nhập tên.',true);return;}
 f.saving=true;f.errors={};renderCatalogForm();
 var req=f.mode==='create'
   ?api('/admin/'+cat.type,{method:'POST',body:body})
   :api('/admin/'+cat.type+'/'+f.id,{method:'PUT',body:body});
 req.then(function(res){
   f.saving=false;
   if(res.status===200||res.status===201){
     toast((f.mode==='create'?'Đã tạo ':'Đã lưu ')+catCfg().label.toLowerCase()+'.');
     prod.tax=null; /* taxonomy trong form sản phẩm nạp lại ở lần mở sau */
     cat.form=null;loadCatalog();
   }else{
     f.errors=(res.body&&res.body.errors)||{};
     f.data=Object.assign({},f.data,body);
     toast(firstError(res)||'Lưu thất bại.',true);
     renderCatalogForm();
   }
 }).catch(function(){f.saving=false;toast('Không kết nối được máy chủ.',true);renderCatalogForm();});
}


/* ---------- Inventory Management (Giai đoạn 5) ---------- */
var inv={view:'list',page:1,per:20,keyword:'',warehouse:'',category:'',brand:'',color:'',size:'',
 stock:'',sort:'sku_asc',alerts:false,items:[],meta:null,dash:null,warehouses:[],
 loading:false,error:null,detail:null,tx:[],txMeta:null,txPage:1,rec:null,op:null,whForm:null,saving:false};
var INV_OPS={
 import:{label:'Nhập hàng',perm:'inventory.manage',sign:1},
 export:{label:'Xuất hàng',perm:'inventory.manage',sign:-1},
 damage:{label:'Hàng hỏng',perm:'inventory.manage',sign:-1},
 return:{label:'Hàng trả về',perm:'inventory.manage',sign:1},
 adjustment:{label:'Điều chỉnh / kiểm kê',perm:'inventory.adjust',sign:0},
 transfer:{label:'Chuyển kho',perm:'inventory.transfer',sign:-1},
 reorder:{label:'Ngưỡng cảnh báo',perm:'inventory.manage',sign:0}
};
var TX_LABEL={IMPORT:'Nhập kho',EXPORT:'Xuất kho',DAMAGE:'Hàng hỏng',ADJUSTMENT:'Điều chỉnh',
 ORDER_RESERVED:'Giữ chỗ đơn',ORDER_RELEASED:'Giải phóng giữ chỗ',ORDER_FULFILLED:'Giao đơn',
 RETURN:'Hàng trả về',TRANSFER_OUT:'Chuyển kho đi',TRANSFER_IN:'Chuyển kho đến'};
function invStockPill(s){
 return s==='out_of_stock'?'<span class="pill bad">Hết hàng</span>'
  :s==='low_stock'?'<span class="pill warn">Sắp hết</span>':'<span class="pill ok">Còn hàng</span>';
}
function invQuery(){
 var q=new URLSearchParams();
 q.set('page',inv.page);q.set('per_page',inv.per);q.set('sort',inv.sort);
 if(inv.keyword)q.set('keyword',inv.keyword);
 if(inv.warehouse)q.set('warehouse_id',inv.warehouse);
 if(inv.category)q.set('category_id',inv.category);
 if(inv.brand)q.set('brand_id',inv.brand);
 if(inv.color)q.set('color_id',inv.color);
 if(inv.size)q.set('size_id',inv.size);
 if(inv.stock&&!inv.alerts)q.set('stock_status',inv.stock);
 return q.toString();
}
function loadInventory(){
 inv.loading=true;inv.error=null;renderInventory();
 Promise.all([
  api('/admin/inventory/dashboard'+(inv.warehouse?'?warehouse_id='+inv.warehouse:'')),
  api('/admin/inventory'+(inv.alerts?'/alerts':'')+'?'+invQuery()),
  api('/admin/inventory/warehouses?per_page=100&sort=name_asc')
 ]).then(function(rs){
  inv.loading=false;
  if(rs[1].status===401){localStorage.removeItem(TOKEN_KEY);showLogin('Phiên đăng nhập đã hết hạn.');return;}
  if(rs[0].status===200)inv.dash=rs[0].body.data;
  if(rs[1].status===200){inv.items=rs[1].body.data||[];inv.meta=rs[1].body.meta||null;}
  else inv.error=(rs[1].body&&rs[1].body.message)||'Không tải được dữ liệu tồn kho.';
  if(rs[2].status===200)inv.warehouses=rs[2].body.data||[];
  if(state.route==='inventory'&&inv.view==='list')renderInventory();
 }).catch(function(){inv.loading=false;inv.error='Không kết nối được máy chủ.';
  if(state.route==='inventory')renderInventory();});
}
function invTabs(){
 return '<div class="dash-filters" role="group" aria-label="Khu vực tồn kho">'
  +'<button type="button" class="preset-btn'+(inv.view==='list'&&!inv.alerts?' active':'')+'" data-inv-tab="list">Tồn kho theo SKU</button>'
  +'<button type="button" class="preset-btn'+(inv.view==='list'&&inv.alerts?' active':'')+'" data-inv-tab="alerts">Cảnh báo sắp hết / hết hàng</button>'
  +'<button type="button" class="preset-btn'+(inv.view==='warehouses'?' active':'')+'" data-inv-tab="warehouses">Kho hàng</button>'
  +'<span class="spacer"></span><button type="button" class="preset-btn" id="inv-refresh">↻ Làm mới</button></div>';
}
function invOpButtons(r){
 var acts='<button type="button" class="icon-act" data-inv="detail" data-vid="'+r.product_variant_id+'">Chi tiết</button>';
 Object.keys(INV_OPS).forEach(function(t){
  if(can(INV_OPS[t].perm))acts+='<button type="button" class="icon-act" data-inv-op="'+t+'" data-id="'+r.id+'">'+INV_OPS[t].label+'</button>';
 });
 return '<div class="row-actions">'+acts+'</div>';
}
function findInvRow(id){
 var rows=inv.view==='detail'&&inv.detail?(inv.detail.inventory||[]):inv.items;
 return rows.filter(function(r){return r.id===id;})[0];
}
function openInvOp(type,row){
 inv.op={type:type,row:row,qty:'',value:'',mode:'delta',reason:'',
  toWarehouse:'',key:'adm-'+Date.now().toString(36)+'-'+Math.random().toString(36).slice(2,10),errors:{}};
 renderInventory();
 var f=$('inv-op-qty')||$('inv-op-value');if(f)f.focus();
}
function invOpPanel(){
 if(!inv.op)return '';
 var o=inv.op,r=o.row,cfg=INV_OPS[o.type];
 var whOpts=inv.warehouses.filter(function(w){return w.id!==r.warehouse_id;})
  .map(function(w){return '<option value="'+w.id+'"'+(String(o.toWarehouse)===String(w.id)?' selected':'')+'>'+esc(w.name)+' ('+esc(w.code)+')'+(w.status!=='active'?' — ngừng hoạt động':'')+'</option>';}).join('');
 var qtyField='';
 if(o.type==='reorder'){
  qtyField='<div class="f-field"><label for="inv-op-value">Ngưỡng cảnh báo mới (hiện tại '+fmtNum(r.reorder_point)+')</label>'
   +'<input class="input" id="inv-op-value" type="number" min="0" step="1" value="'+esc(o.value)+'"></div>';
 }else if(o.type==='adjustment'){
  qtyField='<div class="f-field"><label for="inv-op-mode">Cách điều chỉnh</label><select class="input" id="inv-op-mode">'
   +'<option value="delta"'+(o.mode==='delta'?' selected':'')+'>Tăng/giảm theo chênh lệch (delta)</option>'
   +'<option value="set"'+(o.mode==='set'?' selected':'')+'>Kiểm kê về số đếm thực (tồn vật lý)</option></select></div>'
   +'<div class="f-field"><label for="inv-op-value">'+(o.mode==='set'?'Tồn vật lý đếm được':'Chênh lệch (+ nhập thêm / − giảm)')+'</label>'
   +'<input class="input" id="inv-op-value" type="number" step="1" value="'+esc(o.value)+'">'
   +'<div class="hint">Tồn vật lý hiện tại '+fmtNum(r.quantity_on_hand)+', đang giữ chỗ '+fmtNum(r.quantity_reserved)+' — không giảm xuống dưới giữ chỗ.</div></div>';
 }else{
  qtyField='<div class="f-field"><label for="inv-op-qty">Số lượng</label>'
   +'<input class="input" id="inv-op-qty" type="number" min="1" step="1" value="'+esc(o.qty)+'">'
   +(cfg.sign<0?'<div class="hint">Tối đa khả dụng: '+fmtNum(r.quantity_available)+' (vật lý '+fmtNum(r.quantity_on_hand)+' − giữ chỗ '+fmtNum(r.quantity_reserved)+').</div>':'')
   +'</div>';
  if(o.type==='transfer')qtyField+='<div class="f-field"><label for="inv-op-to">Kho đích</label>'
   +'<select class="input" id="inv-op-to"><option value="">— Chọn kho đích —</option>'+whOpts+'</select></div>';
 }
 return '<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'+esc(cfg.label)+'</h2>'
  +'<span style="color:var(--muted);font-size:13px">'+esc(r.product?r.product.name:'')+' · '+esc(r.variant?r.variant.sku:'')
  +' · '+esc(r.variant&&r.variant.color?r.variant.color.name:'—')+' / '+esc(r.variant&&r.variant.size?r.variant.size.name:'—')
  +' · '+esc(r.warehouse?r.warehouse.name:'')+'</span><span class="spacer"></span>'
  +'<button type="button" class="icon-act" id="inv-op-close">Đóng</button></div>'
  +'<div class="form-grid">'+qtyField
  +'<div class="f-field full"><label for="inv-op-reason">Lý do (bắt buộc)</label>'
  +'<input class="input" id="inv-op-reason" maxlength="200" value="'+esc(o.reason)+'" placeholder="Ví dụ: Nhập đợt hàng tháng 12, phiếu NK-001"></div></div>'
  +'<p style="color:var(--muted);font-size:12.5px;margin:12px 0">Mọi thay đổi đi qua Inventory Service, ghi sổ cái bất biến kèm người thực hiện. Gửi lại cùng thao tác không bị cộng/trừ hai lần.</p>'
  +'<button type="button" class="btn btn-primary btn-sm" id="inv-op-submit" '+(inv.saving?'disabled':'')+'>Xác nhận '+esc(cfg.label.toLowerCase())+'</button></section>';
}
function bindInvOp(){
 if(!inv.op)return;
 var close=$('inv-op-close');if(close)close.addEventListener('click',function(){inv.op=null;renderInventory();});
 var mode=$('inv-op-mode');
 if(mode)mode.addEventListener('change',function(){captureInvOp();inv.op.mode=mode.value;renderInventory();});
 var submit=$('inv-op-submit');
 if(submit)submit.addEventListener('click',function(){
  captureInvOp();var o=inv.op,r=o.row;
  if(!o.reason.trim()){toast('Vui lòng nhập lý do thao tác tồn kho.',true);$('inv-op-reason').focus();return;}
  var body,path,method='POST',summary='';
  if(o.type==='reorder'){
   var rp=parseInt(o.value,10);
   if(isNaN(rp)||rp<0){toast('Ngưỡng cảnh báo phải là số nguyên ≥ 0.',true);return;}
   path='/admin/inventory/'+r.id+'/reorder-point';method='PATCH';body={reorder_point:rp};
   summary='Đặt ngưỡng cảnh báo SKU '+(r.variant?r.variant.sku:'')+' thành '+fmtNum(rp)+'?';
  }else if(o.type==='adjustment'){
   var v=parseInt(o.value,10);
   if(isNaN(v)||(o.mode==='delta'&&v===0)||(o.mode==='set'&&v<0)){toast('Giá trị điều chỉnh không hợp lệ.',true);return;}
   path='/admin/inventory/adjustment';
   body={product_variant_id:r.product_variant_id,warehouse_id:r.warehouse_id,reason:o.reason.trim(),idempotency_key:o.key};
   if(o.mode==='delta')body.delta=v;else body.set_on_hand=v;
   summary='Điều chỉnh tồn SKU '+(r.variant?r.variant.sku:'')+' tại '+(r.warehouse?r.warehouse.name:'')
    +(o.mode==='delta'?' '+(v>0?'+':'')+fmtNum(v):' về tồn vật lý '+fmtNum(v))+'? Lý do: '+o.reason.trim();
  }else{
   var qty=parseInt(o.qty,10);
   if(isNaN(qty)||qty<1){toast('Số lượng phải là số nguyên ≥ 1.',true);return;}
   if(INV_OPS[o.type].sign<0&&qty>r.quantity_available){
    toast('Số lượng vượt tồn khả dụng '+fmtNum(r.quantity_available)+' (đang giữ chỗ '+fmtNum(r.quantity_reserved)+').',true);return;}
   path='/admin/inventory/'+o.type;
   if(o.type==='transfer'){
    if(!o.toWarehouse){toast('Vui lòng chọn kho đích.',true);return;}
    body={product_variant_id:r.product_variant_id,from_warehouse_id:r.warehouse_id,
     to_warehouse_id:parseInt(o.toWarehouse,10),quantity:qty,reason:o.reason.trim(),idempotency_key:o.key};
   }else body={product_variant_id:r.product_variant_id,warehouse_id:r.warehouse_id,
    quantity:qty,reason:o.reason.trim(),idempotency_key:o.key};
   summary=INV_OPS[o.type].label+' '+fmtNum(qty)+' × SKU '+(r.variant?r.variant.sku:'')
    +' tại '+(r.warehouse?r.warehouse.name:'')+'? Lý do: '+o.reason.trim();
  }
  openConfirm('Xác nhận '+INV_OPS[o.type].label.toLowerCase()+'?',summary,'Xác nhận',function(){
   if(inv.saving)return;inv.saving=true;renderInventory();
   api(path,{method:method,body:body}).then(function(res){
    inv.saving=false;
    if(res.status===200||res.status===201){
     toast(res.body.message||'Đã cập nhật tồn kho.');
     inv.op=null;
     if(inv.view==='detail')loadInvDetail(r.product_variant_id);else loadInventory();
    }else{toast(firstError(res)||'Thao tác tồn kho thất bại.',true);renderInventory();}
   }).catch(function(){inv.saving=false;toast('Không kết nối được máy chủ.',true);renderInventory();});
  },INV_OPS[o.type].sign<0);
 });
}
function captureInvOp(){
 if(!inv.op)return;
 var q=$('inv-op-qty'),v=$('inv-op-value'),rs=$('inv-op-reason'),to=$('inv-op-to');
 if(q)inv.op.qty=q.value;if(v)inv.op.value=v.value;
 if(rs)inv.op.reason=rs.value;if(to)inv.op.toWarehouse=to.value;
}
function renderInventory(){
 if(inv.view==='detail'){renderInvDetail();return;}
 if(inv.view==='warehouses'){renderWarehouses();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='inventory';})[0],c=$('content');
 var tax=prod.tax||{categories:[],brands:[],colors:[],sizes:[]};
 var html=pageHead(item,'Tồn kho theo từng SKU và kho: vật lý − giữ chỗ = khả dụng. Mọi biến động qua Inventory Service và ghi sổ cái bất biến.');
 html+=invTabs();
 var d=inv.dash;
 if(d)html+='<div class="stat-grid">'
  +statCard('Tổng SKU',fmtNum(d.total_skus),fmtNum(d.total_products)+' sản phẩm · '+fmtNum(d.total_inventory_rows)+' dòng tồn')
  +statCard('Tồn vật lý',fmtNum(d.total_on_hand),'On-hand toàn hệ thống')
  +statCard('Đang giữ chỗ',fmtNum(d.total_reserved),'Reserved cho đơn hàng')
  +statCard('Khả dụng',fmtNum(d.total_available),'Available = vật lý − giữ chỗ')
  +statCard('Sắp hết hàng',fmtNum(d.low_stock_count),'SKU × kho dưới ngưỡng')
  +statCard('Hết hàng',fmtNum(d.out_of_stock_count),'SKU × kho khả dụng = 0')
  +'</div>';
 html+=invOpPanel();
 function sel(id,label,opts,val){
  return '<select id="'+id+'" class="input" aria-label="'+label+'"><option value="">'+label+'</option>'
   +opts.map(function(x){return '<option value="'+x.id+'"'+(String(val)===String(x.id)?' selected':'')+'>'+esc(x.name)+'</option>';}).join('')+'</select>';
 }
 html+='<div class="toolbar">'
  +'<input type="search" id="inv-kw" class="input" placeholder="Tìm tên sản phẩm, SKU…" value="'+esc(inv.keyword)+'" aria-label="Tìm tồn kho">'
  +sel('inv-wh','Mọi kho',inv.warehouses,inv.warehouse)
  +sel('inv-cat','Mọi danh mục',tax.categories,inv.category)
  +sel('inv-brand','Mọi thương hiệu',tax.brands,inv.brand)
  +sel('inv-color','Mọi màu',tax.colors,inv.color)
  +sel('inv-size','Mọi size',tax.sizes,inv.size)
  +(inv.alerts?'':'<select id="inv-stock" class="input" aria-label="Lọc trạng thái tồn"><option value="">Mọi trạng thái</option>'
   +[['in_stock','Còn hàng'],['low_stock','Sắp hết'],['out_of_stock','Hết hàng']]
    .map(function(s){return '<option value="'+s[0]+'"'+(inv.stock===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>')
  +'<select id="inv-sort" class="input" aria-label="Sắp xếp">'
  +[['sku_asc','SKU A–Z'],['sku_desc','SKU Z–A'],['available_asc','Khả dụng thấp → cao'],['available_desc','Khả dụng cao → thấp'],
    ['on_hand_asc','Vật lý thấp → cao'],['reserved_desc','Giữ chỗ cao → thấp'],['product_name_asc','Tên sản phẩm A–Z'],['newest','Mới nhất']]
   .map(function(s){return '<option value="'+s[0]+'"'+(inv.sort===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>'
  +'</div>';
 if(inv.loading&&!inv.items.length){
  html+='<div class="panel"><div class="skel" style="height:22px;margin-bottom:12px"></div>'
   +'<div class="skel" style="height:22px;margin-bottom:12px"></div><div class="skel" style="height:22px"></div></div>';
 }else if(inv.error){
  html+='<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(inv.error)+'</p>'
   +'<button type="button" class="btn btn-ghost btn-sm" id="inv-retry">Thử lại</button></div></div>';
 }else if(!inv.items.length){
  html+='<div class="panel"><div class="empty-box">'+(inv.alerts?'Không có SKU nào sắp hết hoặc hết hàng.':'Không có dòng tồn nào khớp bộ lọc.')+'</div></div>';
 }else{
  html+='<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm / SKU</th><th>Kho</th>'
   +'<th class="num">Vật lý</th><th class="num">Giữ chỗ</th><th class="num">Khả dụng</th><th class="num">Ngưỡng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
   +inv.items.map(function(r){
    return '<tr><td><div class="prod-cell">'+(r.product&&r.product.image_url?'<img src="'+esc(r.product.image_url)+'" alt="">':'<img alt="">')
     +'<div><b>'+esc(r.product?r.product.name:'—')+'</b><span>'+esc(r.variant?r.variant.sku:'')
     +' · '+esc(r.variant&&r.variant.color?r.variant.color.name:'—')+' / '+esc(r.variant&&r.variant.size?r.variant.size.name:'—')+'</span></div></div></td>'
     +'<td>'+esc(r.warehouse?r.warehouse.name:'—')+'<br><span style="color:var(--muted);font-size:12px">'+esc(r.warehouse?r.warehouse.code:'')+'</span></td>'
     +'<td class="num">'+fmtNum(r.quantity_on_hand)+'</td><td class="num">'+fmtNum(r.quantity_reserved)+'</td>'
     +'<td class="num"><b>'+fmtNum(r.quantity_available)+'</b></td><td class="num">'+fmtNum(r.reorder_point)+'</td>'
     +'<td>'+invStockPill(r.stock_status)+'</td><td>'+invOpButtons(r)+'</td></tr>';
   }).join('')+'</tbody></table></div>';
  if(inv.meta)html+='<div class="pager"><span>Hiển thị '+fmtNum(inv.items.length)+' / '+fmtNum(inv.meta.total)+' dòng · Trang '+inv.meta.current_page+'/'+inv.meta.last_page+'</span>'
   +'<span class="spacer"></span><label>Mỗi trang <select id="inv-per" class="input" style="padding:6px 8px">'
   +[10,20,50].map(function(n){return '<option value="'+n+'"'+(inv.per===n?' selected':'')+'>'+n+'</option>';}).join('')+'</select></label>'
   +'<button type="button" class="icon-act" id="inv-prev" '+(inv.meta.current_page<=1?'disabled':'')+'>← Trước</button>'
   +'<button type="button" class="icon-act" id="inv-next" '+(inv.meta.current_page>=inv.meta.last_page?'disabled':'')+'>Sau →</button></div>';
  html+='</section>';
 }
 c.innerHTML=html;
 bindInventoryList();bindInvOp();
}
function bindInventoryList(){
 Array.prototype.forEach.call(document.querySelectorAll('[data-inv-tab]'),function(b){
  b.addEventListener('click',function(){
   var t=b.getAttribute('data-inv-tab');inv.op=null;
   if(t==='warehouses'){inv.view='warehouses';loadWarehouses();}
   else{inv.view='list';inv.alerts=(t==='alerts');inv.page=1;loadInventory();}
  });
 });
 var refresh=$('inv-refresh');if(refresh)refresh.addEventListener('click',function(){
  if(inv.view==='warehouses')loadWarehouses();else loadInventory();});
 var kw=$('inv-kw'),timer=null;
 if(kw)kw.addEventListener('input',function(){clearTimeout(timer);
  timer=setTimeout(function(){inv.keyword=kw.value.trim();inv.page=1;loadInventory();},350);});
 [['inv-wh','warehouse'],['inv-cat','category'],['inv-brand','brand'],['inv-color','color'],
  ['inv-size','size'],['inv-stock','stock'],['inv-sort','sort']].forEach(function(pair){
  var el=$(pair[0]);if(el)el.addEventListener('change',function(){inv[pair[1]]=el.value;inv.page=1;loadInventory();});
 });
 var per=$('inv-per');if(per)per.addEventListener('change',function(){inv.per=parseInt(per.value,10);inv.page=1;loadInventory();});
 var prev=$('inv-prev');if(prev)prev.addEventListener('click',function(){inv.page--;loadInventory();});
 var next=$('inv-next');if(next)next.addEventListener('click',function(){inv.page++;loadInventory();});
 var retry=$('inv-retry');if(retry)retry.addEventListener('click',loadInventory);
 Array.prototype.forEach.call(document.querySelectorAll('[data-inv="detail"]'),function(b){
  b.addEventListener('click',function(){loadInvDetail(parseInt(b.getAttribute('data-vid'),10));});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-inv-op]'),function(b){
  b.addEventListener('click',function(){
   var row=findInvRow(parseInt(b.getAttribute('data-id'),10));
   if(row)openInvOp(b.getAttribute('data-inv-op'),row);
  });
 });
}
function loadInvDetail(variantId){
 inv.view='detail';inv.loading=true;inv.error=null;inv.txPage=1;inv.op=null;renderInventory();
 var jobs=[api('/admin/inventory/variants/'+variantId),
  api('/admin/inventory/transactions?product_variant_id='+variantId+'&per_page=20&page=1')];
 if(can('inventory.manage'))jobs.push(api('/admin/inventory/reconcile?product_variant_id='+variantId+'&only_discrepancies=0&per_page=50'));
 Promise.all(jobs).then(function(rs){
  inv.loading=false;
  if(rs[0].status===200)inv.detail=rs[0].body.data;
  else inv.error=(rs[0].body&&rs[0].body.message)||'Không tải được chi tiết SKU.';
  if(rs[1].status===200){inv.tx=rs[1].body.data||[];inv.txMeta=rs[1].body.meta||null;}
  inv.rec=(rs[2]&&rs[2].status===200)?rs[2].body.data:null;
  if(state.route==='inventory')renderInventory();
 }).catch(function(){inv.loading=false;inv.error='Không kết nối được máy chủ.';
  if(state.route==='inventory')renderInventory();});
}
function loadInvTx(){
 if(!inv.detail)return;
 api('/admin/inventory/transactions?product_variant_id='+inv.detail.variant.id+'&per_page=20&page='+inv.txPage)
 .then(function(res){
  if(res.status===200){inv.tx=res.body.data||[];inv.txMeta=res.body.meta||null;}
  if(state.route==='inventory'&&inv.view==='detail')renderInventory();
 });
}
function renderInvDetail(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='inventory';})[0],c=$('content');
 var html=pageHead(item,'Chi tiết tồn một SKU theo từng kho, lịch sử sổ cái bất biến và đối chiếu sổ cái.');
 html+='<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="inv-back">← Danh sách tồn kho</button></div>';
 if(inv.loading&&!inv.detail){
  html+='<div class="panel"><div class="skel" style="height:22px;margin-bottom:12px"></div><div class="skel" style="height:22px"></div></div>';
  c.innerHTML=html;bindInvDetail();return;
 }
 if(inv.error||!inv.detail){
  html+='<div class="panel"><div class="empty-box">'+esc(inv.error||'Không có dữ liệu SKU.')+'</div></div>';
  c.innerHTML=html;bindInvDetail();return;
 }
 var v=inv.detail.variant,t=inv.detail.totals||{};
 html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'+esc(v.product?v.product.name:'SKU')+'</h2>'
  +'<span style="color:var(--muted);font-size:13px">'+esc(v.sku)+' · '+esc(v.color?v.color.name:'—')+' / '+esc(v.size?v.size.name:'—')+'</span></div>'
  +'<dl class="kv2"><dt>Tổng vật lý</dt><dd>'+fmtNum(t.quantity_on_hand)+'</dd>'
  +'<dt>Tổng giữ chỗ</dt><dd>'+fmtNum(t.quantity_reserved)+'</dd>'
  +'<dt>Tổng khả dụng</dt><dd>'+fmtNum(t.quantity_available)+'</dd></dl></section>';
 html+=invOpPanel();
 html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Tồn theo kho</h2></div>'
  +'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kho</th><th class="num">Vật lý</th><th class="num">Giữ chỗ</th>'
  +'<th class="num">Khả dụng</th><th class="num">Ngưỡng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
  +(inv.detail.inventory||[]).map(function(r){
   return '<tr><td><b>'+esc(r.warehouse?r.warehouse.name:'—')+'</b><br><span style="color:var(--muted);font-size:12px">'
    +esc(r.warehouse?r.warehouse.code:'')+(r.warehouse&&r.warehouse.status!=='active'?' · ngừng hoạt động':'')+'</span></td>'
    +'<td class="num">'+fmtNum(r.quantity_on_hand)+'</td><td class="num">'+fmtNum(r.quantity_reserved)+'</td>'
    +'<td class="num"><b>'+fmtNum(r.quantity_available)+'</b></td><td class="num">'+fmtNum(r.reorder_point)+'</td>'
    +'<td>'+invStockPill(r.stock_status)+'</td><td>'+invOpButtons(r)+'</td></tr>';
  }).join('')+'</tbody></table></div></section>';
 if(can('inventory.manage')){
  html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Đối chiếu sổ cái</h2></div>';
  if(inv.rec&&inv.rec.summary){
   var s=inv.rec.summary;
   html+='<p style="font-size:14px">'+(s.is_consistent
     ?'<span class="pill ok">Khớp sổ cái</span> Đã kiểm tra '+fmtNum(s.checked_rows)+' dòng kho, không có chênh lệch.'
     :'<span class="pill bad">Có chênh lệch</span> '+fmtNum(s.discrepancy_rows)+' / '+fmtNum(s.checked_rows)+' dòng lệch — xem chi tiết bên dưới, hệ thống không tự sửa.')
    +'</p>';
   var bad=(inv.rec.rows||[]).filter(function(r){return !r.is_consistent;});
   if(bad.length)html+='<div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>Kho</th><th class="num">Khả dụng</th><th class="num">Theo sổ cái</th><th class="num">Chênh lệch</th><th>Vấn đề</th></tr></thead><tbody>'
    +bad.map(function(r){return '<tr><td>'+esc(r.warehouse_code||'')+'</td><td class="num">'+fmtNum(r.quantity_available)
     +'</td><td class="num">'+fmtNum(r.ledger_available)+'</td><td class="num"><b>'+fmtNum(r.difference)+'</b></td>'
     +'<td>'+esc((r.issues||[]).join(', '))+'</td></tr>';}).join('')+'</tbody></table></div>';
  }else html+='<div class="empty-box">Chưa tải được kết quả đối chiếu.</div>';
  html+='</section>';
 }
 html+='<section class="panel"><div class="panel-head"><h2>Lịch sử sổ cái</h2>'
  +'<span style="color:var(--muted);font-size:13px">Bút toán bất biến, không sửa/xóa. Trước/sau tính theo tồn khả dụng.</span></div>';
 if(!inv.tx.length)html+='<div class="empty-box">Chưa có bút toán nào cho SKU này.</div>';
 else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Thời gian</th><th>Loại</th><th>Kho</th>'
  +'<th class="num">Trước</th><th class="num">Thay đổi</th><th class="num">Sau</th><th>Lý do / chứng từ</th><th>Người thực hiện</th></tr></thead><tbody>'
  +inv.tx.map(function(x){
   var ref=x.reference_type&&x.reference_type.indexOf('idempotency:')!==0
    ?x.reference_type.split('\\').pop()+(x.reference_id?' #'+x.reference_id:''):'';
   return '<tr><td>'+esc(x.created_at?new Date(x.created_at).toLocaleString('vi-VN'):'—')+'</td>'
    +'<td><span class="pill mut">'+esc(TX_LABEL[x.transaction_type]||x.transaction_type)+'</span></td>'
    +'<td>'+esc(x.warehouse?x.warehouse.name:'—')+'</td>'
    +'<td class="num">'+fmtNum(x.quantity_before)+'</td>'
    +'<td class="num"><b>'+(x.quantity_change>0?'+':'')+fmtNum(x.quantity_change)+'</b></td>'
    +'<td class="num">'+fmtNum(x.quantity_after)+'</td>'
    +'<td>'+esc(x.reason||'—')+(ref?'<br><span style="color:var(--muted);font-size:12px">'+esc(ref)+'</span>':'')+'</td>'
    +'<td>'+esc(x.creator?x.creator.name:'Hệ thống')+'</td></tr>';
  }).join('')+'</tbody></table></div>';
 if(inv.txMeta&&inv.txMeta.last_page>1)html+='<div class="pager"><span>Trang '+inv.txMeta.current_page+'/'+inv.txMeta.last_page
  +' · '+fmtNum(inv.txMeta.total)+' bút toán</span><span class="spacer"></span>'
  +'<button type="button" class="icon-act" id="inv-tx-prev" '+(inv.txMeta.current_page<=1?'disabled':'')+'>← Trước</button>'
  +'<button type="button" class="icon-act" id="inv-tx-next" '+(inv.txMeta.current_page>=inv.txMeta.last_page?'disabled':'')+'>Sau →</button></div>';
 html+='</section>';
 c.innerHTML=html;
 bindInvDetail();bindInvOp();
}
function bindInvDetail(){
 var back=$('inv-back');
 if(back)back.addEventListener('click',function(){inv.view='list';inv.op=null;loadInventory();});
 var prev=$('inv-tx-prev');if(prev)prev.addEventListener('click',function(){inv.txPage--;loadInvTx();});
 var next=$('inv-tx-next');if(next)next.addEventListener('click',function(){inv.txPage++;loadInvTx();});
 Array.prototype.forEach.call(document.querySelectorAll('[data-inv="detail"]'),function(b){
  b.addEventListener('click',function(){loadInvDetail(parseInt(b.getAttribute('data-vid'),10));});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-inv-op]'),function(b){
  b.addEventListener('click',function(){
   var row=findInvRow(parseInt(b.getAttribute('data-id'),10));
   if(row)openInvOp(b.getAttribute('data-inv-op'),row);
  });
 });
}
/* ----- Kho hàng ----- */
function loadWarehouses(){
 inv.loading=true;inv.error=null;renderInventory();
 api('/admin/inventory/warehouses?per_page=100&sort=name_asc').then(function(res){
  inv.loading=false;
  if(res.status===200)inv.warehouses=res.body.data||[];
  else inv.error=(res.body&&res.body.message)||'Không tải được danh sách kho.';
  if(state.route==='inventory'&&inv.view==='warehouses')renderInventory();
 }).catch(function(){inv.loading=false;inv.error='Không kết nối được máy chủ.';
  if(state.route==='inventory')renderInventory();});
}
function renderWarehouses(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='inventory';})[0],c=$('content');
 var html=pageHead(item,'Quản lý kho hàng, kho mặc định và trạng thái hoạt động. Kho còn tồn/bút toán không xóa được — ngừng hoạt động để giữ đối soát.');
 html+=invTabs();
 if(inv.whForm)html+=whFormPanel();
 if(inv.loading&&!inv.warehouses.length){
  html+='<div class="panel"><div class="skel" style="height:22px;margin-bottom:12px"></div><div class="skel" style="height:22px"></div></div>';
 }else if(inv.error){
  html+='<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(inv.error)+'</p>'
   +'<button type="button" class="btn btn-ghost btn-sm" id="inv-retry">Thử lại</button></div></div>';
 }else{
  html+='<div class="toolbar"><span class="spacer"></span>'
   +(can('inventory.manage')?'<button type="button" class="btn btn-primary btn-sm" id="wh-add">＋ Thêm kho</button>':'')+'</div>'
   +'<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kho</th><th>Địa chỉ</th>'
   +'<th class="num">Dòng tồn</th><th class="num">Vật lý</th><th class="num">Giữ chỗ</th><th class="num">Khả dụng</th>'
   +'<th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
   +inv.warehouses.map(function(w){
    var acts='<div class="row-actions">';
    if(can('inventory.manage')){
     acts+='<button type="button" class="icon-act" data-wh="edit" data-id="'+w.id+'">Sửa</button>';
     if(!w.is_default)acts+='<button type="button" class="icon-act" data-wh="default" data-id="'+w.id+'">Đặt mặc định</button>';
     if(w.status==='active')acts+='<button type="button" class="icon-act" data-wh="deactivate" data-id="'+w.id+'">Ngừng hoạt động</button>';
     else acts+='<button type="button" class="icon-act" data-wh="restore" data-id="'+w.id+'">Kích hoạt lại</button>';
     acts+='<button type="button" class="icon-act danger" data-wh="del" data-id="'+w.id+'">Xóa kho trống</button>';
    }
    acts+='</div>';
    return '<tr><td><b>'+esc(w.name)+'</b>'+(w.is_default?' <span class="pill ok">Mặc định</span>':'')
     +'<br><span style="color:var(--muted);font-size:12px">'+esc(w.code)+(w.phone?' · '+esc(w.phone):'')+'</span></td>'
     +'<td>'+esc(w.address||'—')+'<br><span style="color:var(--muted);font-size:12px">'+esc(w.province||'')+'</span></td>'
     +'<td class="num">'+fmtNum(w.inventory_rows_count)+'</td><td class="num">'+fmtNum(w.total_on_hand)+'</td>'
     +'<td class="num">'+fmtNum(w.total_reserved)+'</td><td class="num"><b>'+fmtNum(w.total_available)+'</b></td>'
     +'<td>'+(w.status==='active'?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill warn">Ngừng hoạt động</span>')+'</td>'
     +'<td>'+acts+'</td></tr>';
   }).join('')+'</tbody></table></div></section>';
 }
 c.innerHTML=html;
 bindInventoryList();bindWarehouses();
}
function whFormPanel(){
 var f=inv.whForm,d=f.data||{};
 function fld(id,label,val,req){
  return '<div class="f-field"><label for="'+id+'">'+label+(req?' *':'')+'</label>'
   +'<input class="input" id="'+id+'" value="'+esc(val||'')+'"></div>';
 }
 return '<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'
  +(f.mode==='create'?'Thêm kho hàng':'Sửa kho hàng')+'</h2><span class="spacer"></span>'
  +'<button type="button" class="icon-act" id="wh-close">Đóng</button></div>'
  +'<div class="form-grid">'
  +fld('wh-name','Tên kho',d.name,true)+fld('wh-code','Mã kho (A–Z, 0–9, -_)',d.code,true)
  +fld('wh-address','Địa chỉ',d.address)+fld('wh-province','Tỉnh/thành',d.province)
  +fld('wh-phone','Số điện thoại',d.phone)
  +'<div class="f-field"><label for="wh-status">Trạng thái</label><select class="input" id="wh-status">'
  +'<option value="active"'+(d.status!=='inactive'?' selected':'')+'>Đang hoạt động</option>'
  +'<option value="inactive"'+(d.status==='inactive'?' selected':'')+'>Ngừng hoạt động</option></select></div>'
  +'<div class="f-field"><label><input type="checkbox" id="wh-default" '+(d.is_default?'checked':'')+'> Kho mặc định</label>'
  +'<div class="hint">Kho mặc định phải đang hoạt động; đặt kho này làm mặc định sẽ tắt mặc định cũ.</div></div>'
  +'</div><p style="margin-top:14px"><button type="button" class="btn btn-primary btn-sm" id="wh-save" '
  +(inv.saving?'disabled':'')+'>Lưu kho hàng</button></p></section>';
}
function bindWarehouses(){
 var add=$('wh-add');
 if(add)add.addEventListener('click',function(){inv.whForm={mode:'create',id:null,data:{status:'active'}};renderInventory();});
 var close=$('wh-close');if(close)close.addEventListener('click',function(){inv.whForm=null;renderInventory();});
 var save=$('wh-save');
 if(save)save.addEventListener('click',function(){
  var body={name:$('wh-name').value.trim(),code:$('wh-code').value.trim().toUpperCase(),
   address:$('wh-address').value.trim()||null,province:$('wh-province').value.trim()||null,
   phone:$('wh-phone').value.trim()||null,status:$('wh-status').value,is_default:$('wh-default').checked};
  if(!body.name||!body.code){toast('Vui lòng nhập tên và mã kho.',true);return;}
  if(inv.saving)return;inv.saving=true;renderInventory();
  var path='/admin/inventory/warehouses'+(inv.whForm.mode==='edit'?'/'+inv.whForm.id:'');
  api(path,{method:inv.whForm.mode==='edit'?'PATCH':'POST',body:body}).then(function(res){
   inv.saving=false;
   if(res.status===200||res.status===201){toast(res.body.message||'Đã lưu kho hàng.');inv.whForm=null;loadWarehouses();}
   else{toast(firstError(res)||'Lưu kho thất bại.',true);renderInventory();}
  }).catch(function(){inv.saving=false;toast('Không kết nối được máy chủ.',true);renderInventory();});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-wh]'),function(b){
  b.addEventListener('click',function(){
   var id=parseInt(b.getAttribute('data-id'),10),act=b.getAttribute('data-wh');
   var w=inv.warehouses.filter(function(x){return x.id===id;})[0];
   if(act==='edit'){inv.whForm={mode:'edit',id:id,data:w};renderInventory();return;}
   var titles={default:'Đặt kho mặc định?',deactivate:'Ngừng hoạt động kho?',restore:'Kích hoạt lại kho?',del:'Xóa kho trống?'};
   var texts={default:'“'+w.name+'” sẽ thành kho mặc định, kho mặc định cũ bị tắt.',
    deactivate:'“'+w.name+'” ngừng nhận nhập/chuyển đến; vẫn xuất/dọn kho được.',
    restore:'“'+w.name+'” hoạt động trở lại.',
    del:'“'+w.name+'” bị xóa hẳn. Hệ thống chặn nếu kho còn dòng tồn, bút toán hoặc vận đơn.'};
   openConfirm(titles[act],texts[act],'Xác nhận',function(){
    var req=act==='del'?api('/admin/inventory/warehouses/'+id,{method:'DELETE'})
     :act==='restore'?api('/admin/inventory/warehouses/'+id+'/restore',{method:'POST'})
     :api('/admin/inventory/warehouses/'+id,{method:'PATCH',
        body:act==='default'?{is_default:true}:{status:'inactive'}});
    req.then(function(res){
     if(res.status===200){toast(res.body.message||'Đã cập nhật kho hàng.');loadWarehouses();}
     else toast(firstError(res)||'Thao tác kho thất bại.',true);
    });
   },act==='del'||act==='deactivate');
  });
 });
}


/* ---------- Order Management (Giai đoạn 6): đơn/thanh toán/vận chuyển/mã giảm/đánh giá ---------- */
var OSTATUS={pending:['Chờ xác nhận','warn'],confirmed:['Đã xác nhận','mut'],processing:['Đang chuẩn bị','warn'],
 shipping:['Đang giao hàng','mut'],delivery_failed:['Giao thất bại','bad'],delivered:['Đã giao','ok'],
 completed:['Hoàn tất','ok'],cancelled:['Đã hủy','bad'],returned:['Đã hoàn trả','mut']};
var PAYSTATUS={unpaid:['Chưa thanh toán','warn'],pending:['Chờ thanh toán','warn'],processing:['Đang xử lý','mut'],
 paid:['Đã thanh toán','ok'],failed:['Thanh toán thất bại','bad'],cancelled:['Đã hủy','bad'],
 refund_pending:['Chờ hoàn tiền','warn'],refunded:['Đã hoàn tiền','mut'],partially_refunded:['Hoàn tiền một phần','warn']};
var SHIPSTATUS={pending:['Chờ bàn giao','warn'],shipped:['Đang giao','mut'],delivered:['Đã giao','ok'],
 delivery_failed:['Giao thất bại','bad'],cancelled:['Đã hủy','bad'],returned:['Đã hoàn trả','mut']};
var FULSTATUS={unfulfilled:['Chưa xử lý','warn'],partially_fulfilled:['Xử lý một phần','mut'],
 fulfilled:['Đã xuất kho','ok'],cancelled:['Đã hủy','bad']};
function pill(map,v){var m=map[v]||[v||'—','mut'];return '<span class="pill '+m[1]+'">'+esc(m[0])+'</span>';}
function fmtDate(v){return v?new Date(v).toLocaleDateString('vi-VN'):'—';}
function fmtDateTime(v){return v?new Date(v).toLocaleString('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'}):'—';}
function money(v){return fmtMoney(v==null?null:parseFloat(v));}
function skeletonPanel(){return '<div class="panel">'+[1,2,3,4].map(function(){return '<div class="skel" style="height:46px;margin-bottom:10px"></div>';}).join('')+'</div>';}
function errorPanel(msg,id){return '<div class="panel"><div class="empty-box"><p style="margin-bottom:14px">'+esc(msg)+'</p>'
 +'<button type="button" class="btn btn-ghost btn-sm" id="'+id+'">Thử lại</button></div></div>';}
function pagerHTML(prefix,meta,per,label){
 if(!meta)return '';
 return '<div class="pager"><span>Hiển thị '+(meta.from||0)+'–'+(meta.to||0)+' / '+fmtNum(meta.total||0)+' '+label+'</span><span class="spacer"></span>'
  +'<label>Mỗi trang <select id="'+prefix+'-per" class="input" style="padding:7px 9px">'
  +[10,20,50].map(function(n){return '<option value="'+n+'"'+(per===n?' selected':'')+'>'+n+'</option>';}).join('')+'</select></label>'
  +'<button type="button" class="btn btn-ghost btn-sm" id="'+prefix+'-prev" '+(meta.current_page<=1?'disabled':'')+'>← Trước</button>'
  +'<span>Trang '+meta.current_page+' / '+(meta.last_page||1)+'</span>'
  +'<button type="button" class="btn btn-ghost btn-sm" id="'+prefix+'-next" '+(meta.current_page>=(meta.last_page||1)?'disabled':'')+'>Sau →</button></div>';
}
function bindPager(prefix,st,load){
 var prev=$(prefix+'-prev'),next=$(prefix+'-next'),per=$(prefix+'-per');
 if(prev)prev.addEventListener('click',function(){st.page--;load();});
 if(next)next.addEventListener('click',function(){st.page++;load();});
 if(per)per.addEventListener('change',function(){st.per=parseInt(per.value,10);st.page=1;load();});
}
function tabsHTML(attr,current,counts,map,allLabel){
 var total=0;Object.keys(counts||{}).forEach(function(k){total+=counts[k];});
 var html='<div class="tabs" role="tablist"><button type="button" class="tab-btn'+(!current?' active':'')+'" '+attr+'="">'
  +esc(allLabel)+' <span class="tab-count">'+fmtNum(total)+'</span></button>';
 Object.keys(map).forEach(function(k){
   html+='<button type="button" class="tab-btn'+(current===k?' active':'')+'" '+attr+'="'+k+'">'
    +esc(map[k][0])+' <span class="tab-count">'+fmtNum((counts||{})[k]||0)+'</span></button>';
 });
 return html+'</div>';
}
function bindTabs(attr,cb){
 Array.prototype.forEach.call(document.querySelectorAll('['+attr+']'),function(b){
   b.addEventListener('click',function(){cb(b.getAttribute(attr));});
 });
}
function debounceInput(id,cb){
 var el=$(id),timer=null;
 if(el)el.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){cb(el.value.trim());},350);});
}
function selectBind(id,cb){var el=$(id);if(el)el.addEventListener('change',function(){cb(el.value);});}
function optionsHTML(pairs,current,allLabel){
 return '<option value="">'+esc(allLabel)+'</option>'+pairs.map(function(p){
   return '<option value="'+esc(p[0])+'"'+(String(current)===String(p[0])?' selected':'')+'>'+esc(p[1])+'</option>';
 }).join('');
}
function statusPairs(map){return Object.keys(map).map(function(k){return [k,map[k][0]];});}
function handle401(res){
 if(res.status===401){localStorage.removeItem(TOKEN_KEY);showLogin('Phiên đăng nhập đã hết hạn.');return true;}
 return false;
}

/* ----- Đơn hàng ----- */
var ord={view:'list',page:1,per:20,keyword:'',status:'',payment:'',shipping:'',payMethod:'',shipMethod:'',
 from:'',to:'',min:'',max:'',sort:'newest',items:[],meta:null,counts:{},loading:false,error:null,
 detail:null,detailLoading:false,action:null,saving:false};
var ORDER_ACTIONS={
 confirm:{label:'Xác nhận đơn',from:['pending'],perm:'orders.update'},
 process:{label:'Đang chuẩn bị hàng',from:['confirmed'],perm:'orders.update'},
 ship:{label:'Bàn giao vận chuyển',from:['confirmed','processing','delivery_failed'],perm:'orders.update',tracking:true},
 deliver:{label:'Giao thành công',from:['confirmed','processing','shipping'],perm:'orders.update'},
 complete:{label:'Hoàn tất đơn',from:['delivered'],perm:'orders.update'},
 delivery_failed:{label:'Giao thất bại',from:['shipping'],perm:'orders.update',note:'Lý do giao thất bại'},
 mark_paid:{label:'Ghi nhận đã thanh toán',from:null,perm:'orders.update',note:'Ghi chú đối soát (COD/chuyển khoản)'},
 cancel:{label:'Hủy đơn',from:['pending','confirmed','processing','delivery_failed'],perm:'orders.cancel',danger:true,reason:true}
};
function ordQuery(){
 var q=new URLSearchParams();
 q.set('page',ord.page);q.set('per_page',ord.per);q.set('sort',ord.sort);
 if(ord.keyword)q.set('keyword',ord.keyword);
 if(ord.status)q.set('order_status',ord.status);
 if(ord.payment)q.set('payment_status',ord.payment);
 if(ord.shipping)q.set('shipping_status',ord.shipping);
 if(ord.payMethod)q.set('payment_method',ord.payMethod);
 if(ord.shipMethod)q.set('shipping_method',ord.shipMethod);
 if(ord.from)q.set('date_from',ord.from);
 if(ord.to)q.set('date_to',ord.to);
 if(ord.min!=='')q.set('min_total',ord.min);
 if(ord.max!=='')q.set('max_total',ord.max);
 return q.toString();
}
function loadOrders(){
 ord.loading=true;ord.error=null;renderOrders();
 api('/admin/orders?'+ordQuery()).then(function(res){
   ord.loading=false;
   if(handle401(res))return;
   if(res.status===200){ord.items=res.body.data||[];ord.meta=res.body.meta||null;
     ord.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else ord.error=firstError(res)||'Không tải được danh sách đơn hàng.';
   if(state.route==='orders'&&ord.view==='list')renderOrders();
 }).catch(function(){ord.loading=false;ord.error='Không kết nối được máy chủ.';
   if(state.route==='orders'&&ord.view==='list')renderOrders();});
}
function renderOrders(){
 if(ord.view==='detail'){renderOrderDetail();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='orders';})[0],c=$('content');
 var html=pageHead(item,'Đơn hàng thật từ cửa hàng: trạng thái đơn, thanh toán và vận chuyển tách riêng. Mọi chuyển trạng thái qua máy trạng thái của hệ thống.');
 html+=tabsHTML('data-ord-tab',ord.status,ord.counts,OSTATUS,'Tất cả đơn');
 html+='<div class="toolbar">'
  +'<input type="search" id="o-kw" class="input" placeholder="Tìm mã đơn, khách, điện thoại, email…" value="'+esc(ord.keyword)+'" aria-label="Tìm đơn hàng">'
  +'<select id="o-payment" class="input" aria-label="Lọc thanh toán">'+optionsHTML(statusPairs(PAYSTATUS),ord.payment,'Mọi thanh toán')+'</select>'
  +'<select id="o-shipping" class="input" aria-label="Lọc vận chuyển">'+optionsHTML(statusPairs(SHIPSTATUS),ord.shipping,'Mọi vận chuyển')+'</select>'
  +'<select id="o-paymethod" class="input" aria-label="Phương thức thanh toán">'
  +optionsHTML([['cod','COD'],['bank_transfer','Chuyển khoản'],['card','Thẻ ngân hàng'],['online_gateway','Cổng trực tuyến']],ord.payMethod,'Mọi PT thanh toán')+'</select>'
  +'<select id="o-shipmethod" class="input" aria-label="Phương thức giao hàng">'
  +optionsHTML([['standard','Giao tiêu chuẩn'],['express','Giao nhanh'],['economy','Giao tiết kiệm']],ord.shipMethod,'Mọi PT giao hàng')+'</select>'
  +'<input type="date" id="o-from" class="input" value="'+esc(ord.from)+'" aria-label="Từ ngày">'
  +'<input type="date" id="o-to" class="input" value="'+esc(ord.to)+'" aria-label="Đến ngày">'
  +'<input type="number" id="o-min" class="input" placeholder="Tổng từ" min="0" style="width:110px" value="'+esc(ord.min)+'">'
  +'<input type="number" id="o-max" class="input" placeholder="Tổng đến" min="0" style="width:110px" value="'+esc(ord.max)+'">'
  +'<select id="o-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Mới nhất'],['oldest','Cũ nhất'],['total_desc','Tổng giảm dần'],['total_asc','Tổng tăng dần']],ord.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select></div>';
 if(ord.loading&&!ord.items.length)html+=skeletonPanel();
 else if(ord.error&&!ord.items.length)html+=errorPanel(ord.error,'o-retry');
 else if(!ord.items.length)html+='<div class="panel"><div class="empty-box">Không có đơn hàng nào khớp bộ lọc hiện tại.</div></div>';
 else{
   if(ord.error)html+='<div class="alert alert-error show">'+esc(ord.error)+'</div>';
   if(ord.loading)html+='<p class="dash-updated" style="margin-bottom:10px">Đang cập nhật danh sách…</p>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:1080px"><thead><tr>'
    +'<th>Mã đơn</th><th>Khách hàng</th><th class="num">Tổng tiền</th><th>Trạng thái đơn</th><th>Thanh toán</th>'
    +'<th>Vận chuyển</th><th>Phương thức</th><th>Ngày đặt</th><th>Thao tác</th></tr></thead><tbody>'
    +ord.items.map(function(o){
      var ship=(o.shipments&&o.shipments[0])||null;
      return '<tr><td><b>'+esc(o.order_number)+'</b><br><span style="color:var(--muted);font-size:12px">'
       +fmtNum(o.total_quantity||o.items_count||0)+' sản phẩm'+(o.coupon_code?' · Mã '+esc(o.coupon_code):'')+'</span></td>'
       +'<td><b>'+esc(o.customer_name)+'</b><br><span style="color:var(--muted);font-size:12px">'
       +esc(o.customer_phone||'')+(o.customer_email?'<br>'+esc(o.customer_email):'')+'</span></td>'
       +'<td class="num"><b>'+money(o.grand_total)+'</b></td>'
       +'<td>'+pill(OSTATUS,o.order_status)+'</td>'
       +'<td>'+pill(PAYSTATUS,o.payment_status)+'</td>'
       +'<td>'+(ship?pill(SHIPSTATUS,ship.shipping_status)
          +(ship.tracking_number?'<br><span style="color:var(--muted);font-size:12px">'+esc(ship.tracking_number)+'</span>':'')
          :'<span style="color:var(--muted)">Chưa có vận đơn</span>')+'</td>'
       +'<td>'+esc(o.payment_method?o.payment_method.name:'—')+'<br><span style="color:var(--muted);font-size:12px">'
       +esc(o.shipping_method?o.shipping_method.name:'—')+'</span></td>'
       +'<td>'+fmtDateTime(o.placed_at||o.created_at)+'</td>'
       +'<td><button type="button" class="icon-act" data-ord-view="'+o.id+'">Chi tiết</button></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('o',ord.meta,ord.per,'đơn hàng');
 }
 c.innerHTML=html;
 bindOrders();
}
function bindOrders(){
 bindTabs('data-ord-tab',function(v){ord.status=v;ord.page=1;loadOrders();});
 debounceInput('o-kw',function(v){ord.keyword=v;ord.page=1;loadOrders();});
 selectBind('o-payment',function(v){ord.payment=v;ord.page=1;loadOrders();});
 selectBind('o-shipping',function(v){ord.shipping=v;ord.page=1;loadOrders();});
 selectBind('o-paymethod',function(v){ord.payMethod=v;ord.page=1;loadOrders();});
 selectBind('o-shipmethod',function(v){ord.shipMethod=v;ord.page=1;loadOrders();});
 selectBind('o-sort',function(v){ord.sort=v;ord.page=1;loadOrders();});
 [['o-from','from'],['o-to','to'],['o-min','min'],['o-max','max']].forEach(function(pair){
   var el=$(pair[0]);if(el)el.addEventListener('change',function(){ord[pair[1]]=el.value;ord.page=1;loadOrders();});
 });
 var retry=$('o-retry');if(retry)retry.addEventListener('click',loadOrders);
 Array.prototype.forEach.call(document.querySelectorAll('[data-ord-view]'),function(b){
   b.addEventListener('click',function(){openOrderDetail(parseInt(b.getAttribute('data-ord-view'),10));});
 });
 bindPager('o',ord,loadOrders);
}
function openOrderDetail(id){
 ord.view='detail';ord.detail=null;ord.action=null;ord.detailLoading=true;ord.error=null;
 renderOrderDetail();
 api('/admin/orders/'+id).then(function(res){
   ord.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)ord.detail=res.body.data;
   else ord.error=firstError(res)||'Không tải được chi tiết đơn hàng.';
   if(state.route==='orders'&&ord.view==='detail')renderOrderDetail();
 }).catch(function(){ord.detailLoading=false;ord.error='Không kết nối được máy chủ.';
   if(state.route==='orders'&&ord.view==='detail')renderOrderDetail();});
}
function orderActionsHTML(o){
 var acts=Object.keys(ORDER_ACTIONS).filter(function(key){
   var a=ORDER_ACTIONS[key];
   if(!can(a.perm))return false;
   if(key==='mark_paid')return ['unpaid','pending','failed'].indexOf(o.payment_status)>-1
     &&['cancelled','returned'].indexOf(o.order_status)===-1;
   return a.from&&a.from.indexOf(o.order_status)>-1;
 });
 if(!acts.length)return '<p style="color:var(--muted);font-size:13.5px">Không còn thao tác chuyển trạng thái nào cho đơn này với quyền của bạn.</p>';
 return '<div class="row-actions">'+acts.map(function(key){
   var a=ORDER_ACTIONS[key];
   return '<button type="button" class="btn '+(a.danger?'btn-danger':'btn-ghost')+' btn-sm" data-ord-action="'+key+'">'+esc(a.label)+'</button>';
 }).join('')+'</div>';
}
function renderOrderDetail(){
 var c=$('content');
 if(ord.detailLoading||!ord.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết đơn hàng'},'Đang tải…')
    +(ord.error?errorPanel(ord.error,'od-retry'):skeletonPanel());
   var back0=$('od-retry');if(back0)back0.addEventListener('click',function(){ord.view='list';renderOrders();});
   return;
 }
 var o=ord.detail,addr=o.shipping_address||{};
 var html=pageHead({group:'Kinh doanh',label:'Đơn '+o.order_number},'Snapshot sản phẩm, địa chỉ và tổng tiền tại thời điểm đặt hàng.')
  +'<div class="toolbar no-print"><button type="button" class="btn btn-ghost btn-sm" id="od-back">← Danh sách đơn</button>'
  +'<span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="od-print">In phiếu đơn</button></div>'
  +'<div id="order-print"><section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Đơn '+esc(o.order_number)+'</h2>'
  +pill(OSTATUS,o.order_status)+pill(PAYSTATUS,o.payment_status)+pill(FULSTATUS,o.fulfillment_status)
  +'<span class="spacer"></span><span style="color:var(--muted);font-size:13px">Đặt lúc '+fmtDateTime(o.placed_at||o.created_at)+'</span></div>'
  +'<div class="dash-grid eq"><div><h3 class="sub-title">Khách hàng</h3><dl class="kv">'
  +'<dt>Họ tên</dt><dd>'+esc(o.customer_name)+'</dd>'
  +'<dt>Điện thoại</dt><dd>'+esc(o.customer_phone||'—')+'</dd>'
  +'<dt>Email</dt><dd>'+esc(o.customer_email||'—')+'</dd>'
  +'<dt>Tài khoản</dt><dd>'+(o.user?esc(o.user.name)+' ('+esc(o.user.email||'')+')':'Khách vãng lai')+'</dd>'
  +(o.customer_note?'<dt>Ghi chú khách</dt><dd>'+esc(o.customer_note)+'</dd>':'')
  +(o.cancel_reason?'<dt>Lý do hủy</dt><dd>'+esc(o.cancel_reason)+'</dd>':'')
  +'</dl></div><div><h3 class="sub-title">Địa chỉ giao hàng (snapshot)</h3><dl class="kv">'
  +'<dt>Người nhận</dt><dd>'+esc(addr.recipient_name||'—')+'</dd>'
  +'<dt>Điện thoại</dt><dd>'+esc(addr.phone||'—')+'</dd>'
  +'<dt>Địa chỉ</dt><dd>'+esc([addr.address_line,addr.ward,addr.district,addr.province].filter(Boolean).join(', ')||'—')+'</dd>'
  +'<dt>Thanh toán</dt><dd>'+esc(o.payment_method?o.payment_method.name:'—')+'</dd>'
  +'<dt>Giao hàng</dt><dd>'+esc(o.shipping_method?o.shipping_method.name:'—')+'</dd>'
  +'</dl></div></div></section>'
  +'<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Sản phẩm</h2></div>'
  +'<div class="tbl-wrap"><table class="tbl" style="min-width:760px"><thead><tr><th>Sản phẩm</th><th>SKU</th><th>Màu / Size</th>'
  +'<th class="num">Đơn giá</th><th class="num">SL</th><th class="num">Thành tiền</th></tr></thead><tbody>'
  +(o.items||[]).map(function(it){
    return '<tr><td><div class="prod-cell">'+(it.image_url?'<img src="'+esc(it.image_url)+'" alt="">':'<img alt="">')
     +'<div><b>'+esc(it.product_name)+'</b></div></div></td>'
     +'<td>'+esc(it.sku||'—')+'</td><td>'+esc([it.color_name,it.size_name].filter(Boolean).join(' / ')||'—')+'</td>'
     +'<td class="num">'+money(it.unit_price)+'</td><td class="num">'+fmtNum(it.quantity)+'</td>'
     +'<td class="num"><b>'+money(it.line_total)+'</b></td></tr>';
  }).join('')+'</tbody></table></div>'
  +'<dl class="kv2" style="max-width:380px;margin-left:auto;margin-top:16px">'
  +'<dt>Tạm tính</dt><dd>'+money(o.subtotal)+'</dd>'
  +'<dt>Giảm giá'+(o.coupon_code?' ('+esc(o.coupon_code)+')':'')+'</dt><dd>−'+money(o.discount_total)+'</dd>'
  +'<dt>Phí giao hàng (dự kiến)</dt><dd>'+money(o.shipping_fee)+'</dd>'
  +'<dt>Thuế</dt><dd>'+money(o.tax_total)+'</dd>'
  +'<dt>Tổng cộng</dt><dd style="font-size:18px">'+money(o.grand_total)+'</dd></dl></section></div>';
 /* Thao tác chuyển trạng thái */
 html+='<section class="panel no-print" style="margin-bottom:16px"><div class="panel-head"><h2>Xử lý đơn hàng</h2></div>'
  +orderActionsHTML(o);
 if(ord.action){
   var a=ORDER_ACTIONS[ord.action];
   html+='<form id="od-action-form" style="margin-top:16px;border-top:1px solid var(--border);padding-top:16px">'
    +'<p style="margin-bottom:12px"><b>'+esc(a.label)+'</b> — xác nhận thao tác cho đơn '+esc(o.order_number)+'.</p>'
    +'<div class="form-grid">'
    +(a.tracking?'<div class="f-field"><label for="od-tracking">Mã vận đơn (nếu có)</label>'
      +'<input class="input" id="od-tracking" type="text" placeholder="Nhập mã vận đơn thủ công"></div>'
      +'<div class="f-field"><label for="od-carrier">Đơn vị vận chuyển (dự kiến)</label>'
      +'<input class="input" id="od-carrier" type="text" placeholder="Tên đơn vị vận chuyển"></div>':'')
    +(a.reason?'<div class="f-field full"><label for="od-reason">Lý do hủy đơn *</label>'
      +'<textarea class="input" id="od-reason" rows="2" placeholder="Bắt buộc nhập lý do hủy"></textarea>'
      +'<div class="hint">Hủy đơn sẽ giải phóng tồn giữ chỗ và hoàn lượt mã giảm giá (nếu có).</div></div>':'')
    +(a.note?'<div class="f-field full"><label for="od-note">'+esc(a.note)+'</label>'
      +'<textarea class="input" id="od-note" rows="2"></textarea></div>':'')
    +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="od-action-cancel">Đóng</button>'
    +'<button type="submit" class="btn '+(a.danger?'btn-danger':'btn-primary')+' btn-sm" id="od-action-submit" '+(ord.saving?'disabled':'')+'>'
    +(ord.saving?'Đang xử lý…':'Xác nhận '+esc(a.label.toLowerCase()))+'</button></div></form>';
 }
 html+='</section>';
 /* Thanh toán + vận chuyển + lịch sử */
 html+='<div class="dash-grid eq"><section class="panel"><div class="panel-head"><h2>Thanh toán</h2></div>'
  +((o.payments&&o.payments.length)
    ?'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Phương thức</th><th class="num">Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead><tbody>'
     +o.payments.map(function(p){return '<tr><td>'+esc(p.method?p.method.name:'—')+'</td><td class="num">'+money(p.amount)
       +'</td><td>'+pill(PAYSTATUS,p.status)+'</td><td>'+fmtDateTime(p.paid_at||p.created_at)+'</td></tr>';}).join('')
     +'</tbody></table></div>'
    :'<div class="empty-box">Chưa có giao dịch thanh toán.</div>')
  +'</section><section class="panel"><div class="panel-head"><h2>Vận chuyển</h2></div>'
  +((o.shipments&&o.shipments.length)
    ?o.shipments.map(function(s){
       return '<dl class="kv"><dt>Mã vận đơn</dt><dd>'+esc(s.tracking_number||'Chưa có')+'</dd>'
        +'<dt>Đơn vị</dt><dd>'+esc(s.carrier||'Dự kiến — chưa tích hợp thật')+'</dd>'
        +'<dt>Trạng thái</dt><dd>'+pill(SHIPSTATUS,s.shipping_status)+'</dd>'
        +'<dt>Phí / COD</dt><dd>'+money(s.shipping_fee)+' / '+money(s.cod_amount)+'</dd>'
        +'<dt>Bàn giao / Giao</dt><dd>'+fmtDateTime(s.shipped_at)+' → '+fmtDateTime(s.delivered_at)+'</dd></dl>'
        +((s.histories&&s.histories.length)?'<ul class="timeline">'+s.histories.map(function(h){
            return '<li><b>'+esc((SHIPSTATUS[h.to_status]||[h.to_status])[0])+'</b> · '+fmtDateTime(h.created_at)
             +(h.note?'<br><span>'+esc(h.note)+'</span>':'')+'</li>';}).join('')+'</ul>':'');
     }).join('<hr style="border:none;border-top:1px solid var(--border);margin:14px 0">')
    :'<div class="empty-box">Chưa tạo vận đơn. Vận đơn được tạo khi bàn giao vận chuyển.</div>')
  +'</section></div>';
 html+='<div class="dash-grid eq" style="margin-top:16px"><section class="panel"><div class="panel-head"><h2>Lịch sử trạng thái</h2></div>'
  +((o.status_histories&&o.status_histories.length)
    ?'<ul class="timeline">'+o.status_histories.map(function(h){
        var map=h.status_type==='payment'?PAYSTATUS:OSTATUS;
        return '<li><b>'+esc((map[h.to_status]||[h.to_status])[0])+'</b>'
         +(h.from_status?' <span>(từ '+esc((map[h.from_status]||[h.from_status])[0])+')</span>':'')
         +' · '+fmtDateTime(h.created_at)+(h.note?'<br><span>'+esc(h.note)+'</span>':'')+'</li>';
      }).join('')+'</ul>'
    :'<div class="empty-box">Chưa có lịch sử trạng thái.</div>')
  +'</section><section class="panel"><div class="panel-head"><h2>Ghi chú nội bộ</h2></div>'
  +((o.notes&&o.notes.length)
    ?'<ul class="timeline">'+o.notes.map(function(n){
        return '<li>'+esc(n.note)+'<br><span>'+fmtDateTime(n.created_at)+'</span></li>';}).join('')+'</ul>'
    :'<div class="empty-box">Chưa có ghi chú nội bộ.</div>')
  +'</section></div>';
 c.innerHTML=html;
 bindOrderDetail();
}
function bindOrderDetail(){
 var back=$('od-back');if(back)back.addEventListener('click',function(){ord.view='list';ord.action=null;renderOrders();loadOrders();});
 var print=$('od-print');if(print)print.addEventListener('click',function(){window.print();});
 Array.prototype.forEach.call(document.querySelectorAll('[data-ord-action]'),function(b){
   b.addEventListener('click',function(){ord.action=b.getAttribute('data-ord-action');renderOrderDetail();});
 });
 var cancel=$('od-action-cancel');
 if(cancel)cancel.addEventListener('click',function(){ord.action=null;renderOrderDetail();});
 var form=$('od-action-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(ord.saving)return;
   var a=ORDER_ACTIONS[ord.action],body={action:ord.action};
   if(a.tracking){
     body.tracking_number=$('od-tracking').value.trim()||null;
     body.carrier=$('od-carrier').value.trim()||null;
   }
   if(a.reason){
     body.reason=$('od-reason').value.trim();
     if(!body.reason){toast('Vui lòng nhập lý do hủy đơn.',true);$('od-reason').focus();return;}
   }
   if(a.note)body.note=$('od-note').value.trim()||null;
   openConfirm(a.label+'?',a.danger
     ?'Hủy đơn '+ord.detail.order_number+' sẽ giải phóng tồn giữ chỗ và hoàn lượt mã giảm giá. Không thể hoàn tác.'
     :'Áp dụng thao tác “'+a.label+'” cho đơn '+ord.detail.order_number+'.',
     'Xác nhận',function(){
       ord.saving=true;renderOrderDetail();
       api('/admin/orders/'+ord.detail.id+'/transition',{method:'POST',body:body}).then(function(res){
         ord.saving=false;
         if(handle401(res))return;
         if(res.status===200){toast(res.body.message||'Đã cập nhật đơn hàng.');ord.detail=res.body.data;ord.action=null;}
         else toast(firstError(res)||'Chuyển trạng thái thất bại.',true);
         if(state.route==='orders'&&ord.view==='detail')renderOrderDetail();
       }).catch(function(){ord.saving=false;toast('Không kết nối được máy chủ.',true);renderOrderDetail();});
     },!!a.danger);
 });
}

/* ----- Thanh toán ----- */
var pay={view:'list',page:1,per:20,keyword:'',status:'',method:'',from:'',to:'',sort:'newest',
 items:[],meta:null,counts:{},methods:[],loading:false,error:null,detail:null,detailLoading:false,
 refundOpen:false,saving:false};
var PAY_TX_STATUS={pending:['Chờ thanh toán','warn'],processing:['Đang xử lý','mut'],paid:['Đã thanh toán','ok'],
 failed:['Thất bại','bad'],cancelled:['Đã hủy','bad'],refunded:['Đã hoàn tiền','mut'],partially_refunded:['Hoàn một phần','warn']};
function payQuery(){
 var q=new URLSearchParams();
 q.set('page',pay.page);q.set('per_page',pay.per);q.set('sort',pay.sort);
 if(pay.keyword)q.set('keyword',pay.keyword);
 if(pay.status)q.set('status',pay.status);
 if(pay.method)q.set('method',pay.method);
 if(pay.from)q.set('date_from',pay.from);
 if(pay.to)q.set('date_to',pay.to);
 return q.toString();
}
function loadPayments(){
 pay.loading=true;pay.error=null;renderPayments();
 var jobs=[api('/admin/payments?'+payQuery())];
 if(!pay.methods.length)jobs.push(api('/admin/payments/methods'));
 Promise.all(jobs).then(function(rs){
   pay.loading=false;var res=rs[0];
   if(handle401(res))return;
   if(res.status===200){pay.items=res.body.data||[];pay.meta=res.body.meta||null;
     pay.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else pay.error=firstError(res)||'Không tải được giao dịch thanh toán.';
   if(rs[1]&&rs[1].status===200)pay.methods=rs[1].body.data||[];
   if(state.route==='payments'&&pay.view==='list')renderPayments();
 }).catch(function(){pay.loading=false;pay.error='Không kết nối được máy chủ.';
   if(state.route==='payments'&&pay.view==='list')renderPayments();});
}
function renderPayments(){
 if(pay.view==='detail'){renderPaymentDetail();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='payments';})[0],c=$('content');
 var html=pageHead(item,'Giao dịch thanh toán thật của đơn hàng. Chưa tích hợp cổng thanh toán: COD/chuyển khoản ghi nhận thủ công sau đối soát.');
 html+=tabsHTML('data-pay-tab',pay.status,pay.counts,PAY_TX_STATUS,'Tất cả giao dịch');
 html+='<div class="toolbar">'
  +'<input type="search" id="pay-kw" class="input" placeholder="Tìm mã đơn, khách, điện thoại, mã giao dịch…" value="'+esc(pay.keyword)+'" aria-label="Tìm giao dịch">'
  +'<select id="pay-method" class="input" aria-label="Phương thức">'
  +optionsHTML(pay.methods.map(function(m){return [m.code,m.name];}),pay.method,'Mọi phương thức')+'</select>'
  +'<input type="date" id="pay-from" class="input" value="'+esc(pay.from)+'" aria-label="Từ ngày">'
  +'<input type="date" id="pay-to" class="input" value="'+esc(pay.to)+'" aria-label="Đến ngày">'
  +'<select id="pay-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Mới nhất'],['oldest','Cũ nhất'],['amount_desc','Số tiền giảm dần'],['amount_asc','Số tiền tăng dần']],pay.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select></div>';
 if(pay.loading&&!pay.items.length)html+=skeletonPanel();
 else if(pay.error&&!pay.items.length)html+=errorPanel(pay.error,'pay-retry');
 else if(!pay.items.length)html+='<div class="panel"><div class="empty-box">Không có giao dịch nào khớp bộ lọc hiện tại.</div></div>';
 else{
   if(pay.error)html+='<div class="alert alert-error show">'+esc(pay.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:980px"><thead><tr>'
    +'<th>Đơn hàng</th><th>Khách hàng</th><th>Phương thức</th><th class="num">Số tiền</th><th class="num">Đã hoàn</th>'
    +'<th>Trạng thái</th><th>Ngày tạo / thanh toán</th><th>Thao tác</th></tr></thead><tbody>'
    +pay.items.map(function(p){
      return '<tr><td><b>'+esc(p.order?p.order.order_number:'#'+p.order_id)+'</b>'
       +(p.gateway_transaction_id?'<br><span style="color:var(--muted);font-size:12px">'+esc(p.gateway_transaction_id)+'</span>':'')+'</td>'
       +'<td><b>'+esc(p.order?p.order.customer_name:'—')+'</b><br><span style="color:var(--muted);font-size:12px">'
       +esc(p.order?(p.order.customer_phone||''):'')+'</span></td>'
       +'<td>'+esc(p.method?p.method.name:'—')+'</td>'
       +'<td class="num"><b>'+money(p.amount)+'</b></td>'
       +'<td class="num">'+(parseFloat(p.refunded_total||0)>0?money(p.refunded_total):'—')+'</td>'
       +'<td>'+pill(PAY_TX_STATUS,p.status)+'</td>'
       +'<td>'+fmtDateTime(p.created_at)+(p.paid_at?'<br><span style="color:var(--muted);font-size:12px">Đã thu '+fmtDateTime(p.paid_at)+'</span>':'')+'</td>'
       +'<td><button type="button" class="icon-act" data-pay-view="'+p.id+'">Chi tiết</button></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('pay',pay.meta,pay.per,'giao dịch');
 }
 c.innerHTML=html;
 bindPayments();
}
function bindPayments(){
 bindTabs('data-pay-tab',function(v){pay.status=v;pay.page=1;loadPayments();});
 debounceInput('pay-kw',function(v){pay.keyword=v;pay.page=1;loadPayments();});
 selectBind('pay-method',function(v){pay.method=v;pay.page=1;loadPayments();});
 selectBind('pay-sort',function(v){pay.sort=v;pay.page=1;loadPayments();});
 [['pay-from','from'],['pay-to','to']].forEach(function(pair){
   var el=$(pair[0]);if(el)el.addEventListener('change',function(){pay[pair[1]]=el.value;pay.page=1;loadPayments();});
 });
 var retry=$('pay-retry');if(retry)retry.addEventListener('click',loadPayments);
 Array.prototype.forEach.call(document.querySelectorAll('[data-pay-view]'),function(b){
   b.addEventListener('click',function(){openPaymentDetail(parseInt(b.getAttribute('data-pay-view'),10));});
 });
 bindPager('pay',pay,loadPayments);
}
function openPaymentDetail(id){
 pay.view='detail';pay.detail=null;pay.refundOpen=false;pay.detailLoading=true;pay.error=null;
 renderPaymentDetail();
 api('/admin/payments/'+id).then(function(res){
   pay.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)pay.detail=res.body.data;
   else pay.error=firstError(res)||'Không tải được chi tiết giao dịch.';
   if(state.route==='payments'&&pay.view==='detail')renderPaymentDetail();
 }).catch(function(){pay.detailLoading=false;pay.error='Không kết nối được máy chủ.';
   if(state.route==='payments'&&pay.view==='detail')renderPaymentDetail();});
}
function renderPaymentDetail(){
 var c=$('content');
 if(pay.detailLoading||!pay.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết thanh toán'},'Đang tải…')
    +(pay.error?errorPanel(pay.error,'payd-retry'):skeletonPanel());
   var r=$('payd-retry');if(r)r.addEventListener('click',function(){pay.view='list';renderPayments();});
   return;
 }
 var p=pay.detail,refunded=parseFloat(p.refunded_total||0),remaining=parseFloat(p.amount)-refunded;
 var canMarkPaid=can('orders.update')&&p.status==='pending'
   &&p.method&&['cod','bank_transfer'].indexOf(p.method.code)>-1;
 var canRefund=can('payments.refund')&&p.status==='paid'&&remaining>0;
 var html=pageHead({group:'Kinh doanh',label:'Thanh toán đơn '+(p.order?p.order.order_number:'')},
   'Chi tiết giao dịch gắn với đơn hàng. Dữ liệu phản hồi cổng thanh toán không hiển thị.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="payd-back">← Danh sách giao dịch</button>'
  +(p.order&&can('orders.view')?'<button type="button" class="btn btn-ghost btn-sm" id="payd-order">Xem đơn hàng</button>':'')
  +'<span class="spacer"></span>'
  +(canMarkPaid?'<button type="button" class="btn btn-primary btn-sm" id="payd-mark">Ghi nhận đã nhận tiền</button>':'')
  +(canRefund?'<button type="button" class="btn btn-ghost btn-sm" id="payd-refund-open">Ghi nhận hoàn tiền</button>':'')
  +'</div>'
  +'<section class="panel" style="margin-bottom:16px"><dl class="kv">'
  +'<dt>Đơn hàng</dt><dd>'+esc(p.order?p.order.order_number:'—')+' · '+pill(OSTATUS,p.order?p.order.order_status:'')+'</dd>'
  +'<dt>Khách hàng</dt><dd>'+esc(p.order?p.order.customer_name:'—')+' · '+esc(p.order?(p.order.customer_phone||''):'')
  +(p.order&&p.order.customer_email?' · '+esc(p.order.customer_email):'')+'</dd>'
  +'<dt>Phương thức</dt><dd>'+esc(p.method?p.method.name:'—')+'</dd>'
  +'<dt>Số tiền</dt><dd><b>'+money(p.amount)+'</b></dd>'
  +'<dt>Đã hoàn tiền</dt><dd>'+money(p.refunded_total||0)+' ('+fmtNum(p.refunds_count||0)+' lần)</dd>'
  +'<dt>Còn có thể hoàn</dt><dd>'+money(Math.max(0,remaining))+'</dd>'
  +'<dt>Trạng thái</dt><dd>'+pill(PAY_TX_STATUS,p.status)+' '+pill(PAYSTATUS,p.order?p.order.payment_status:'')+'</dd>'
  +'<dt>Mã giao dịch cổng</dt><dd>'+esc(p.gateway_transaction_id||'Chưa có (chưa tích hợp cổng)')+'</dd>'
  +'<dt>Ngày tạo / đã thu</dt><dd>'+fmtDateTime(p.created_at)+' / '+fmtDateTime(p.paid_at)+'</dd>'
  +'</dl>'
  +(p.status==='paid'&&!can('payments.refund')
    ?'<p style="color:var(--muted);font-size:13.5px;margin-top:12px">Bạn không có quyền ghi nhận hoàn tiền (payments.refund).</p>':'')
  +(p.status!=='paid'
    ?'<p style="color:var(--muted);font-size:13.5px;margin-top:12px">Chỉ ghi nhận hoàn tiền cho giao dịch đã thanh toán thành công.</p>':'')
  +'</section>';
 if(pay.refundOpen&&canRefund){
   html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Ghi nhận hoàn tiền thủ công</h2></div>'
    +'<p style="color:var(--muted);margin-bottom:14px">Chỉ ghi nhận sau khi đã chuyển tiền hoàn thật ngoài hệ thống. '
    +'Hệ thống chưa tích hợp cổng thanh toán nên không tự chuyển tiền.</p>'
    +'<form id="pay-refund-form"><div class="form-grid">'
    +'<div class="f-field"><label for="rf-amount">Số tiền hoàn (VNĐ) *</label>'
    +'<input class="input" id="rf-amount" type="number" min="1" max="'+Math.floor(remaining)+'" step="1000" value="'+Math.floor(remaining)+'">'
    +'<div class="hint">Tối đa '+money(remaining)+' còn lại.</div></div>'
    +'<div class="f-field"><label for="rf-ref">Mã tham chiếu chuyển khoản</label>'
    +'<input class="input" id="rf-ref" type="text" placeholder="Mã giao dịch ngân hàng (nếu có)"></div>'
    +'<div class="f-field full"><label for="rf-reason">Lý do hoàn tiền *</label>'
    +'<textarea class="input" id="rf-reason" rows="2" placeholder="Bắt buộc nhập lý do"></textarea></div>'
    +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="rf-cancel">Đóng</button>'
    +'<button type="submit" class="btn btn-primary btn-sm" '+(pay.saving?'disabled':'')+'>'
    +(pay.saving?'Đang ghi nhận…':'Xác nhận đã hoàn tiền')+'</button></div></form></section>';
 }
 html+='<div class="dash-grid eq"><section class="panel"><div class="panel-head"><h2>Lịch sử giao dịch cổng</h2></div>'
  +((p.transactions&&p.transactions.length)
    ?'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Cổng</th><th>Mã giao dịch</th><th class="num">Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead><tbody>'
     +p.transactions.map(function(tx){return '<tr><td>'+esc(tx.gateway)+'</td><td>'+esc(tx.gateway_transaction_id)
       +'</td><td class="num">'+money(tx.amount)+'</td><td>'+esc(tx.status)+'</td><td>'+fmtDateTime(tx.processed_at||tx.created_at)+'</td></tr>';}).join('')
     +'</tbody></table></div>'
    :'<div class="empty-box">Chưa có giao dịch cổng nào (COD/chuyển khoản thủ công).</div>')
  +'</section><section class="panel"><div class="panel-head"><h2>Hoàn tiền</h2></div>'
  +((p.refunds&&p.refunds.length)
    ?'<div class="tbl-wrap"><table class="tbl"><thead><tr><th class="num">Số tiền</th><th>Trạng thái</th><th>Lý do</th><th>Thời gian</th></tr></thead><tbody>'
     +p.refunds.map(function(r){return '<tr><td class="num">'+money(r.amount)+'</td><td>'+esc(r.status)
       +'</td><td>'+esc(r.reason||'—')+(r.gateway_refund_id?'<br><span style="color:var(--muted);font-size:12px">'+esc(r.gateway_refund_id)+'</span>':'')
       +'</td><td>'+fmtDateTime(r.refunded_at||r.created_at)+'</td></tr>';}).join('')
     +'</tbody></table></div>'
    :'<div class="empty-box">Chưa có khoản hoàn tiền nào.</div>')
  +'</section></div>';
 c.innerHTML=html;
 bindPaymentDetail();
}
function bindPaymentDetail(){
 var back=$('payd-back');if(back)back.addEventListener('click',function(){pay.view='list';renderPayments();loadPayments();});
 var orderBtn=$('payd-order');
 if(orderBtn)orderBtn.addEventListener('click',function(){
   ord.view='detail';go('orders');openOrderDetail(pay.detail.order_id);
 });
 var mark=$('payd-mark');
 if(mark)mark.addEventListener('click',function(){
   openConfirm('Ghi nhận đã nhận tiền?','Xác nhận đã đối soát và nhận đủ '+money(pay.detail.amount)
     +' cho đơn '+(pay.detail.order?pay.detail.order.order_number:'')+'.','Xác nhận',function(){
       pay.saving=true;
       api('/admin/payments/'+pay.detail.id+'/mark-paid',{method:'POST',body:{}}).then(function(res){
         pay.saving=false;
         if(handle401(res))return;
         if(res.status===200){toast(res.body.message);pay.detail=res.body.data;}
         else toast(firstError(res)||'Ghi nhận thanh toán thất bại.',true);
         renderPaymentDetail();
       }).catch(function(){pay.saving=false;toast('Không kết nối được máy chủ.',true);});
     },false);
 });
 var open=$('payd-refund-open');
 if(open)open.addEventListener('click',function(){pay.refundOpen=true;renderPaymentDetail();});
 var cancel=$('rf-cancel');
 if(cancel)cancel.addEventListener('click',function(){pay.refundOpen=false;renderPaymentDetail();});
 var form=$('pay-refund-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(pay.saving)return;
   var amount=parseFloat($('rf-amount').value),reason=$('rf-reason').value.trim();
   if(!amount||amount<=0){toast('Vui lòng nhập số tiền hoàn hợp lệ.',true);return;}
   if(!reason){toast('Vui lòng nhập lý do hoàn tiền.',true);$('rf-reason').focus();return;}
   openConfirm('Xác nhận đã hoàn tiền?','Ghi nhận đã hoàn '+money(amount)+' ngoài hệ thống cho đơn '
     +(pay.detail.order?pay.detail.order.order_number:'')+'.','Xác nhận',function(){
       pay.saving=true;renderPaymentDetail();
       api('/admin/payments/'+pay.detail.id+'/refund',{method:'POST',body:{
         amount:amount,reason:reason,reference:$('rf-ref').value.trim()||null
       }}).then(function(res){
         pay.saving=false;
         if(handle401(res))return;
         if(res.status===201){toast(res.body.message);pay.detail=res.body.data;pay.refundOpen=false;}
         else toast(firstError(res)||'Ghi nhận hoàn tiền thất bại.',true);
         renderPaymentDetail();
       }).catch(function(){pay.saving=false;toast('Không kết nối được máy chủ.',true);renderPaymentDetail();});
     },false);
 });
}

/* ----- Vận chuyển ----- */
var ship={tab:'shipments',view:'list',page:1,per:20,keyword:'',status:'',method:'',from:'',to:'',sort:'newest',
 items:[],meta:null,counts:{},methods:[],loading:false,error:null,detail:null,detailLoading:false,
 editOpen:false,methodForm:null,saving:false};
function shipQuery(){
 var q=new URLSearchParams();
 q.set('page',ship.page);q.set('per_page',ship.per);q.set('sort',ship.sort);
 if(ship.keyword)q.set('keyword',ship.keyword);
 if(ship.status)q.set('shipping_status',ship.status);
 if(ship.method)q.set('method',ship.method);
 if(ship.from)q.set('date_from',ship.from);
 if(ship.to)q.set('date_to',ship.to);
 return q.toString();
}
function loadShipments(){
 ship.loading=true;ship.error=null;renderShipping();
 var jobs=[api('/admin/shipments?'+shipQuery())];
 if(!ship.methods.length)jobs.push(api('/admin/shipping-methods'));
 Promise.all(jobs).then(function(rs){
   ship.loading=false;var res=rs[0];
   if(handle401(res))return;
   if(res.status===200){ship.items=res.body.data||[];ship.meta=res.body.meta||null;
     ship.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else ship.error=firstError(res)||'Không tải được danh sách vận đơn.';
   if(rs[1]&&rs[1].status===200)ship.methods=rs[1].body.data||[];
   if(state.route==='shipping'&&ship.view==='list'&&ship.tab==='shipments')renderShipping();
 }).catch(function(){ship.loading=false;ship.error='Không kết nối được máy chủ.';
   if(state.route==='shipping')renderShipping();});
}
function loadShippingMethods(){
 ship.loading=true;ship.error=null;renderShipping();
 api('/admin/shipping-methods').then(function(res){
   ship.loading=false;
   if(handle401(res))return;
   if(res.status===200)ship.methods=res.body.data||[];
   else ship.error=firstError(res)||'Không tải được phương thức giao hàng.';
   if(state.route==='shipping'&&ship.tab==='methods')renderShipping();
 }).catch(function(){ship.loading=false;ship.error='Không kết nối được máy chủ.';
   if(state.route==='shipping')renderShipping();});
}
function renderShipping(){
 if(ship.view==='detail'){renderShipmentDetail();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='shipping';})[0],c=$('content');
 var html=pageHead(item,'Vận đơn cập nhật thủ công và phương thức giao hàng. Chưa tích hợp đơn vị vận chuyển thật; phí giao là dự kiến.');
 html+='<div class="tabs"><button type="button" class="tab-btn'+(ship.tab==='shipments'?' active':'')+'" data-ship-tab="shipments">Vận đơn</button>'
  +'<button type="button" class="tab-btn'+(ship.tab==='methods'?' active':'')+'" data-ship-tab="methods">Phương thức giao hàng</button></div>';
 if(ship.tab==='methods'){c.innerHTML=html+shippingMethodsHTML();bindShipping();return;}
 html+=tabsHTML('data-ship-status',ship.status,ship.counts,SHIPSTATUS,'Tất cả vận đơn');
 html+='<div class="toolbar">'
  +'<input type="search" id="sh-kw" class="input" placeholder="Tìm mã vận đơn, mã đơn, khách, điện thoại…" value="'+esc(ship.keyword)+'" aria-label="Tìm vận đơn">'
  +'<select id="sh-method" class="input" aria-label="Phương thức giao">'
  +optionsHTML(ship.methods.map(function(m){return [m.code,m.name];}),ship.method,'Mọi phương thức')+'</select>'
  +'<input type="date" id="sh-from" class="input" value="'+esc(ship.from)+'" aria-label="Từ ngày">'
  +'<input type="date" id="sh-to" class="input" value="'+esc(ship.to)+'" aria-label="Đến ngày">'
  +'<select id="sh-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Mới nhất'],['oldest','Cũ nhất']],ship.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select></div>';
 if(ship.loading&&!ship.items.length)html+=skeletonPanel();
 else if(ship.error&&!ship.items.length)html+=errorPanel(ship.error,'sh-retry');
 else if(!ship.items.length)html+='<div class="panel"><div class="empty-box">Không có vận đơn nào khớp bộ lọc. Vận đơn được tạo khi đơn bàn giao vận chuyển.</div></div>';
 else{
   if(ship.error)html+='<div class="alert alert-error show">'+esc(ship.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:1020px"><thead><tr>'
    +'<th>Mã vận đơn</th><th>Đơn hàng</th><th>Khách hàng</th><th>Phương thức / Đơn vị</th>'
    +'<th class="num">Phí / COD</th><th>Trạng thái</th><th>Bàn giao / Giao</th><th>Thao tác</th></tr></thead><tbody>'
    +ship.items.map(function(s){
      return '<tr><td><b>'+esc(s.tracking_number||'Chưa có mã')+'</b></td>'
       +'<td><b>'+esc(s.order?s.order.order_number:'#'+s.order_id)+'</b><br>'+pill(OSTATUS,s.order?s.order.order_status:'')+'</td>'
       +'<td><b>'+esc(s.order?s.order.customer_name:'—')+'</b><br><span style="color:var(--muted);font-size:12px">'
       +esc(s.order?(s.order.customer_phone||''):'')+'</span></td>'
       +'<td>'+esc(s.method?s.method.name:'—')+'<br><span style="color:var(--muted);font-size:12px">'
       +esc(s.carrier||'Đơn vị dự kiến')+'</span></td>'
       +'<td class="num">'+money(s.shipping_fee)+'<br><span style="color:var(--muted);font-size:12px">COD '+money(s.cod_amount)+'</span></td>'
       +'<td>'+pill(SHIPSTATUS,s.shipping_status)+'</td>'
       +'<td>'+fmtDate(s.shipped_at)+' → '+fmtDate(s.delivered_at)+'</td>'
       +'<td><button type="button" class="icon-act" data-ship-view="'+s.id+'">Chi tiết</button></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('sh',ship.meta,ship.per,'vận đơn');
 }
 c.innerHTML=html;
 bindShipping();
}
function shippingMethodsHTML(){
 var html='<div class="toolbar"><span style="color:var(--muted);font-size:13.5px">Phí giao và ngưỡng miễn phí là cấu hình <b>dự kiến</b>, chờ thương hiệu chốt chính thức.</span>'
  +'<span class="spacer"></span><button type="button" class="btn btn-primary btn-sm" id="sm-add">+ Thêm phương thức</button></div>';
 if(ship.methodForm){
   var f=ship.methodForm,d=f.data;
   html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'
    +(f.mode==='create'?'Thêm phương thức giao hàng':'Chỉnh sửa phương thức giao hàng')+'</h2></div>'
    +'<form id="sm-form"><div class="form-grid">'
    +'<div class="f-field"><label for="sm-name">Tên phương thức *</label><input class="input" id="sm-name" value="'+esc(d.name||'')+'"></div>'
    +'<div class="f-field"><label for="sm-code">Mã *</label><input class="input" id="sm-code" value="'+esc(d.code||'')+'" placeholder="standard">'
    +'<div class="hint">Chữ thường/số/gạch ngang, duy nhất.</div></div>'
    +'<div class="f-field"><label for="sm-fee">Phí giao dự kiến (VNĐ) *</label><input class="input" id="sm-fee" type="number" min="0" step="1000" value="'+esc(d.base_fee!=null?parseFloat(d.base_fee):'')+'"></div>'
    +'<div class="f-field"><label for="sm-threshold">Miễn phí từ (VNĐ)</label><input class="input" id="sm-threshold" type="number" min="0" step="1000" value="'+esc(d.free_shipping_threshold!=null?parseFloat(d.free_shipping_threshold):'')+'" placeholder="Để trống nếu không miễn phí"></div>'
    +'<div class="f-field"><label for="sm-min">Ngày giao tối thiểu</label><input class="input" id="sm-min" type="number" min="0" value="'+esc(d.estimated_days_min==null?'':d.estimated_days_min)+'"></div>'
    +'<div class="f-field"><label for="sm-max">Ngày giao tối đa</label><input class="input" id="sm-max" type="number" min="0" value="'+esc(d.estimated_days_max==null?'':d.estimated_days_max)+'"></div>'
    +'<div class="f-field"><label for="sm-carrier">Đơn vị vận chuyển (dự kiến)</label><input class="input" id="sm-carrier" value="'+esc(d.carrier||'')+'"></div>'
    +'<div class="f-field"><label for="sm-sort">Thứ tự hiển thị</label><input class="input" id="sm-sort" type="number" min="0" value="'+esc(d.sort_order||0)+'"></div>'
    +'<div class="f-field full"><label for="sm-desc">Mô tả</label><textarea class="input" id="sm-desc" rows="2">'+esc(d.description||'')+'</textarea></div>'
    +'<div class="f-field"><label><input type="checkbox" id="sm-active" '+(d.is_active===false?'':'checked')+'> Đang hoạt động (hiển thị ở thanh toán)</label></div>'
    +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="sm-cancel">Hủy</button>'
    +'<button type="submit" class="btn btn-primary btn-sm" '+(ship.saving?'disabled':'')+'>'
    +(ship.saving?'Đang lưu…':'Lưu phương thức')+'</button></div></form></section>';
 }
 if(ship.loading&&!ship.methods.length)html+=skeletonPanel();
 else if(ship.error&&!ship.methods.length)html+=errorPanel(ship.error,'sm-retry');
 else if(!ship.methods.length)html+='<div class="panel"><div class="empty-box">Chưa có phương thức giao hàng nào.</div></div>';
 else{
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:900px"><thead><tr>'
    +'<th>Phương thức</th><th class="num">Phí dự kiến</th><th class="num">Miễn phí từ</th><th>Thời gian dự kiến</th>'
    +'<th class="num">Đơn / Vận đơn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
    +ship.methods.map(function(m){
      return '<tr><td><b>'+esc(m.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(m.code)
       +(m.carrier?' · '+esc(m.carrier):'')+'</span></td>'
       +'<td class="num"><b>'+money(m.base_fee)+'</b></td>'
       +'<td class="num">'+(m.free_shipping_threshold?money(m.free_shipping_threshold):'—')+'</td>'
       +'<td>'+(m.estimated_days_min!=null?fmtNum(m.estimated_days_min)+'–'+fmtNum(m.estimated_days_max)+' ngày':'—')+'</td>'
       +'<td class="num">'+fmtNum(m.orders_count||0)+' / '+fmtNum(m.shipments_count||0)+'</td>'
       +'<td>'+(m.is_active?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill mut">Ngừng hoạt động</span>')+'</td>'
       +'<td><div class="row-actions"><button type="button" class="icon-act" data-sm-edit="'+m.id+'">Sửa</button>'
       +'<button type="button" class="icon-act" data-sm-toggle="'+m.id+'">'+(m.is_active?'Tắt':'Bật')+'</button>'
       +'<button type="button" class="icon-act danger" data-sm-del="'+m.id+'">Xóa</button></div></td></tr>';
    }).join('')+'</tbody></table></div></div>';
 }
 return html;
}
function bindShipping(){
 bindTabs('data-ship-tab',function(v){
   ship.tab=v;ship.methodForm=null;renderShipping();
   if(v==='methods')loadShippingMethods();else loadShipments();
 });
 if(ship.tab==='methods'){bindShippingMethods();return;}
 bindTabs('data-ship-status',function(v){ship.status=v;ship.page=1;loadShipments();});
 debounceInput('sh-kw',function(v){ship.keyword=v;ship.page=1;loadShipments();});
 selectBind('sh-method',function(v){ship.method=v;ship.page=1;loadShipments();});
 selectBind('sh-sort',function(v){ship.sort=v;ship.page=1;loadShipments();});
 [['sh-from','from'],['sh-to','to']].forEach(function(pair){
   var el=$(pair[0]);if(el)el.addEventListener('change',function(){ship[pair[1]]=el.value;ship.page=1;loadShipments();});
 });
 var retry=$('sh-retry');if(retry)retry.addEventListener('click',loadShipments);
 Array.prototype.forEach.call(document.querySelectorAll('[data-ship-view]'),function(b){
   b.addEventListener('click',function(){openShipmentDetail(parseInt(b.getAttribute('data-ship-view'),10));});
 });
 bindPager('sh',ship,loadShipments);
}
function bindShippingMethods(){
 var retry=$('sm-retry');if(retry)retry.addEventListener('click',loadShippingMethods);
 var add=$('sm-add');
 if(add)add.addEventListener('click',function(){
   ship.methodForm={mode:'create',id:null,data:{is_active:true,sort_order:ship.methods.length+1}};renderShipping();
 });
 var cancel=$('sm-cancel');
 if(cancel)cancel.addEventListener('click',function(){ship.methodForm=null;renderShipping();});
 Array.prototype.forEach.call(document.querySelectorAll('[data-sm-edit]'),function(b){
   b.addEventListener('click',function(){
     var m=ship.methods.filter(function(x){return x.id===parseInt(b.getAttribute('data-sm-edit'),10);})[0];
     ship.methodForm={mode:'edit',id:m.id,data:Object.assign({},m)};renderShipping();
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-sm-toggle]'),function(b){
   b.addEventListener('click',function(){
     var m=ship.methods.filter(function(x){return x.id===parseInt(b.getAttribute('data-sm-toggle'),10);})[0];
     api('/admin/shipping-methods/'+m.id,{method:'PATCH',body:{is_active:!m.is_active}}).then(function(res){
       if(res.status===200){toast('Đã cập nhật trạng thái phương thức.');loadShippingMethods();}
       else toast(firstError(res)||'Cập nhật thất bại.',true);
     });
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-sm-del]'),function(b){
   b.addEventListener('click',function(){
     var m=ship.methods.filter(function(x){return x.id===parseInt(b.getAttribute('data-sm-del'),10);})[0];
     openConfirm('Xóa phương thức giao hàng?','Xóa hẳn “'+m.name+'”. Hệ thống sẽ chặn nếu đã có đơn/vận đơn dùng phương thức này.',
       'Xóa',function(){
         api('/admin/shipping-methods/'+m.id,{method:'DELETE'}).then(function(res){
           if(res.status===200){toast('Đã xóa phương thức giao hàng.');loadShippingMethods();}
           else toast(firstError(res)||'Xóa thất bại.',true);
         });
       },true);
   });
 });
 var form=$('sm-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(ship.saving)return;
   var body={
     name:$('sm-name').value.trim(),code:$('sm-code').value.trim(),
     base_fee:parseFloat($('sm-fee').value),
     free_shipping_threshold:$('sm-threshold').value===''?null:parseFloat($('sm-threshold').value),
     estimated_days_min:$('sm-min').value===''?null:parseInt($('sm-min').value,10),
     estimated_days_max:$('sm-max').value===''?null:parseInt($('sm-max').value,10),
     carrier:$('sm-carrier').value.trim()||null,
     sort_order:parseInt($('sm-sort').value||'0',10),
     description:$('sm-desc').value.trim()||null,
     is_active:$('sm-active').checked
   };
   if(!body.name||!body.code||isNaN(body.base_fee)){toast('Vui lòng nhập tên, mã và phí giao hợp lệ.',true);return;}
   ship.saving=true;renderShipping();
   var req=ship.methodForm.mode==='create'
     ?api('/admin/shipping-methods',{method:'POST',body:body})
     :api('/admin/shipping-methods/'+ship.methodForm.id,{method:'PUT',body:body});
   req.then(function(res){
     ship.saving=false;
     if(handle401(res))return;
     if(res.status===200||res.status===201){toast('Đã lưu phương thức giao hàng.');ship.methodForm=null;loadShippingMethods();}
     else{toast(firstError(res)||'Lưu thất bại.',true);renderShipping();}
   }).catch(function(){ship.saving=false;toast('Không kết nối được máy chủ.',true);renderShipping();});
 });
}
function openShipmentDetail(id){
 ship.view='detail';ship.detail=null;ship.editOpen=false;ship.detailLoading=true;ship.error=null;
 renderShipmentDetail();
 api('/admin/shipments/'+id).then(function(res){
   ship.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)ship.detail=res.body.data;
   else ship.error=firstError(res)||'Không tải được chi tiết vận đơn.';
   if(state.route==='shipping'&&ship.view==='detail')renderShipmentDetail();
 }).catch(function(){ship.detailLoading=false;ship.error='Không kết nối được máy chủ.';
   if(state.route==='shipping'&&ship.view==='detail')renderShipmentDetail();});
}
var SHIP_NEXT={pending:['shipped','cancelled'],shipped:['delivered','delivery_failed','cancelled'],
 delivery_failed:['shipped','cancelled'],delivered:[],cancelled:[],returned:[]};
function renderShipmentDetail(){
 var c=$('content');
 if(ship.detailLoading||!ship.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết vận đơn'},'Đang tải…')
    +(ship.error?errorPanel(ship.error,'shd-retry'):skeletonPanel());
   var r=$('shd-retry');if(r)r.addEventListener('click',function(){ship.view='list';renderShipping();});
   return;
 }
 var s=ship.detail,next=SHIP_NEXT[s.shipping_status]||[];
 var html=pageHead({group:'Kinh doanh',label:'Vận đơn '+(s.tracking_number||'#'+s.id)},
   'Cập nhật thủ công; trạng thái giao hàng đồng bộ máy trạng thái đơn và tồn kho.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="shd-back">← Danh sách vận đơn</button>'
  +(s.order&&can('orders.view')?'<button type="button" class="btn btn-ghost btn-sm" id="shd-order">Xem đơn hàng</button>':'')
  +'<span class="spacer"></span><button type="button" class="btn btn-primary btn-sm" id="shd-edit">Cập nhật vận đơn</button></div>'
  +'<section class="panel" style="margin-bottom:16px"><dl class="kv">'
  +'<dt>Mã vận đơn</dt><dd>'+esc(s.tracking_number||'Chưa có')+'</dd>'
  +'<dt>Đơn hàng</dt><dd>'+esc(s.order?s.order.order_number:'—')+' · '+pill(OSTATUS,s.order?s.order.order_status:'')+'</dd>'
  +'<dt>Khách hàng</dt><dd>'+esc(s.order?s.order.customer_name:'—')+' · '+esc(s.order?(s.order.customer_phone||''):'')+'</dd>'
  +'<dt>Phương thức</dt><dd>'+esc(s.method?s.method.name:'—')+'</dd>'
  +'<dt>Đơn vị vận chuyển</dt><dd>'+esc(s.carrier||'Dự kiến — chưa tích hợp thật')+'</dd>'
  +'<dt>Kho xuất</dt><dd>'+esc(s.warehouse?s.warehouse.name:'—')+'</dd>'
  +'<dt>Trạng thái</dt><dd>'+pill(SHIPSTATUS,s.shipping_status)+'</dd>'
  +'<dt>Phí giao / COD</dt><dd>'+money(s.shipping_fee)+' / '+money(s.cod_amount)+'</dd>'
  +'<dt>Bàn giao / Giao</dt><dd>'+fmtDateTime(s.shipped_at)+' → '+fmtDateTime(s.delivered_at)+'</dd>'
  +'</dl></section>';
 if(ship.editOpen){
   html+='<section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>Cập nhật vận đơn thủ công</h2></div>'
    +'<form id="shd-form"><div class="form-grid">'
    +'<div class="f-field"><label for="shd-tracking">Mã vận đơn</label><input class="input" id="shd-tracking" value="'+esc(s.tracking_number||'')+'"></div>'
    +'<div class="f-field"><label for="shd-carrier">Đơn vị vận chuyển (dự kiến)</label><input class="input" id="shd-carrier" value="'+esc(s.carrier||'')+'"></div>'
    +'<div class="f-field"><label for="shd-status">Trạng thái vận chuyển</label><select class="input" id="shd-status">'
    +'<option value="'+esc(s.shipping_status)+'">'+esc((SHIPSTATUS[s.shipping_status]||[s.shipping_status])[0])+' (giữ nguyên)</option>'
    +next.map(function(k){return '<option value="'+k+'">'+esc(SHIPSTATUS[k][0])+'</option>';}).join('')
    +'</select><div class="hint">Giao thành công sẽ xuất kho tồn giữ chỗ; COD tự ghi nhận đã thu tiền.</div></div>'
    +'<div class="f-field"><label for="shd-location">Vị trí hiện tại</label><input class="input" id="shd-location" placeholder="VD: Kho chính VELNORA DAILY"></div>'
    +'<div class="f-field full"><label for="shd-note">Ghi chú lịch sử</label><textarea class="input" id="shd-note" rows="2"></textarea></div>'
    +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="shd-cancel">Đóng</button>'
    +'<button type="submit" class="btn btn-primary btn-sm" '+(ship.saving?'disabled':'')+'>'
    +(ship.saving?'Đang cập nhật…':'Lưu cập nhật')+'</button></div></form></section>';
 }
 html+='<section class="panel"><div class="panel-head"><h2>Lịch sử vận chuyển</h2></div>'
  +((s.histories&&s.histories.length)
    ?'<ul class="timeline">'+s.histories.map(function(h){
        return '<li><b>'+esc((SHIPSTATUS[h.to_status]||[h.to_status])[0])+'</b>'
         +(h.from_status?' <span>(từ '+esc((SHIPSTATUS[h.from_status]||[h.from_status])[0])+')</span>':'')
         +' · '+fmtDateTime(h.created_at)
         +(h.location?'<br><span>'+esc(h.location)+'</span>':'')
         +(h.note?'<br><span>'+esc(h.note)+'</span>':'')+'</li>';
      }).join('')+'</ul>'
    :'<div class="empty-box">Chưa có lịch sử vận chuyển.</div>')
  +'</section>';
 c.innerHTML=html;
 bindShipmentDetail();
}
function bindShipmentDetail(){
 var back=$('shd-back');
 if(back)back.addEventListener('click',function(){ship.view='list';renderShipping();loadShipments();});
 var orderBtn=$('shd-order');
 if(orderBtn)orderBtn.addEventListener('click',function(){
   ord.view='detail';go('orders');openOrderDetail(ship.detail.order_id);
 });
 var edit=$('shd-edit');
 if(edit)edit.addEventListener('click',function(){ship.editOpen=!ship.editOpen;renderShipmentDetail();});
 var cancel=$('shd-cancel');
 if(cancel)cancel.addEventListener('click',function(){ship.editOpen=false;renderShipmentDetail();});
 var form=$('shd-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(ship.saving)return;
   var body={
     tracking_number:$('shd-tracking').value.trim()||null,
     carrier:$('shd-carrier').value.trim()||null,
     shipping_status:$('shd-status').value,
     location:$('shd-location').value.trim()||null,
     note:$('shd-note').value.trim()||null
   };
   var statusChanged=body.shipping_status!==ship.detail.shipping_status;
   var submit=function(){
     ship.saving=true;renderShipmentDetail();
     api('/admin/shipments/'+ship.detail.id,{method:'PATCH',body:body}).then(function(res){
       ship.saving=false;
       if(handle401(res))return;
       if(res.status===200){toast(res.body.message);ship.detail=res.body.data;ship.editOpen=false;}
       else toast(firstError(res)||'Cập nhật vận đơn thất bại.',true);
       renderShipmentDetail();
     }).catch(function(){ship.saving=false;toast('Không kết nối được máy chủ.',true);renderShipmentDetail();});
   };
   if(statusChanged){
     openConfirm('Đổi trạng thái vận chuyển?','Chuyển vận đơn sang “'+SHIPSTATUS[body.shipping_status][0]
       +'” và đồng bộ trạng thái đơn hàng liên quan.','Xác nhận',submit,body.shipping_status==='cancelled');
   }else submit();
 });
}

/* ----- Mã giảm giá ----- */
var cpn={view:'list',page:1,per:20,keyword:'',status:'',type:'',trashed:'',sort:'newest',
 items:[],meta:null,loading:false,error:null,form:null,detail:null,detailLoading:false,saving:false};
var COUPON_TYPES={percentage:'Giảm theo %',fixed_amount:'Giảm số tiền',free_shipping:'Miễn phí giao hàng'};
function couponValueLabel(cp){
 if(cp.discount_type==='percentage')return parseFloat(cp.discount_value)+'%';
 if(cp.discount_type==='free_shipping')return 'Miễn phí giao';
 return money(cp.discount_value);
}
function cpnQuery(){
 var q=new URLSearchParams();
 q.set('page',cpn.page);q.set('per_page',cpn.per);q.set('sort',cpn.sort);
 if(cpn.keyword)q.set('keyword',cpn.keyword);
 if(cpn.status)q.set('status',cpn.status);
 if(cpn.type)q.set('discount_type',cpn.type);
 if(cpn.trashed)q.set('trashed',cpn.trashed);
 return q.toString();
}
function loadCoupons(){
 cpn.loading=true;cpn.error=null;renderCoupons();
 api('/admin/coupons?'+cpnQuery()).then(function(res){
   cpn.loading=false;
   if(handle401(res))return;
   if(res.status===200){cpn.items=res.body.data||[];cpn.meta=res.body.meta||null;}
   else cpn.error=firstError(res)||'Không tải được mã giảm giá.';
   if(state.route==='coupons'&&cpn.view==='list'&&!cpn.form)renderCoupons();
 }).catch(function(){cpn.loading=false;cpn.error='Không kết nối được máy chủ.';
   if(state.route==='coupons')renderCoupons();});
}
function renderCoupons(){
 if(cpn.view==='detail'){renderCouponDetail();return;}
 if(cpn.form){renderCouponForm();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='coupons';})[0],c=$('content');
 var html=pageHead(item,'Mã giảm giá áp dụng thật ở giỏ hàng/thanh toán. Lượt đã dùng lấy từ đơn hàng thật; mã đã dùng không xóa được.');
 html+='<div class="toolbar">'
  +'<input type="search" id="cp-kw" class="input" placeholder="Tìm mã, tên chương trình…" value="'+esc(cpn.keyword)+'" aria-label="Tìm mã giảm giá">'
  +'<select id="cp-status" class="input" aria-label="Lọc trạng thái">'
  +optionsHTML([['active','Đang hoạt động'],['inactive','Ngừng hoạt động']],cpn.status,'Mọi trạng thái')+'</select>'
  +'<select id="cp-type" class="input" aria-label="Loại giảm">'
  +optionsHTML(Object.keys(COUPON_TYPES).map(function(k){return [k,COUPON_TYPES[k]];}),cpn.type,'Mọi loại giảm')+'</select>'
  +'<select id="cp-trashed" class="input" aria-label="Lọc đã xóa"><option value="">Chưa xóa</option>'
  +'<option value="only"'+(cpn.trashed==='only'?' selected':'')+'>Đã xóa</option>'
  +'<option value="with"'+(cpn.trashed==='with'?' selected':'')+'>Tất cả</option></select>'
  +'<select id="cp-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Mới nhất'],['oldest','Cũ nhất'],['code_asc','Mã A–Z'],['expires_asc','Sắp hết hạn'],['used_desc','Dùng nhiều nhất']],cpn.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select><span class="spacer"></span>'
  +'<button type="button" class="btn btn-primary btn-sm" id="cp-add">+ Thêm mã giảm giá</button></div>';
 if(cpn.loading&&!cpn.items.length)html+=skeletonPanel();
 else if(cpn.error&&!cpn.items.length)html+=errorPanel(cpn.error,'cp-retry');
 else if(!cpn.items.length)html+='<div class="panel"><div class="empty-box">Không có mã giảm giá nào khớp bộ lọc hiện tại.</div></div>';
 else{
   if(cpn.error)html+='<div class="alert alert-error show">'+esc(cpn.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:1040px"><thead><tr>'
    +'<th>Mã giảm giá</th><th>Loại / Giá trị</th><th>Điều kiện</th><th>Lượt dùng</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>'
    +cpn.items.map(function(cp){
      var expired=cp.expires_at&&new Date(cp.expires_at)<new Date();
      return '<tr><td><b>'+esc(cp.code)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(cp.name||'')+'</span></td>'
       +'<td>'+esc(COUPON_TYPES[cp.discount_type]||cp.discount_type)+'<br><b>'+esc(couponValueLabel(cp))+'</b></td>'
       +'<td>'+(cp.min_order_amount?'Đơn từ '+money(cp.min_order_amount):'Không tối thiểu')
       +(cp.max_discount_amount?'<br><span style="color:var(--muted);font-size:12px">Giảm tối đa '+money(cp.max_discount_amount)+'</span>':'')+'</td>'
       +'<td><b>'+fmtNum(cp.used_count)+'</b>'+(cp.usage_limit?' / '+fmtNum(cp.usage_limit):' / không giới hạn')
       +(cp.usage_limit_per_user?'<br><span style="color:var(--muted);font-size:12px">Tối đa '+fmtNum(cp.usage_limit_per_user)+'/khách</span>':'')+'</td>'
       +'<td>'+fmtDate(cp.starts_at)+' → '+fmtDate(cp.expires_at)
       +(expired&&!cp.deleted_at?'<br><span class="pill bad">Đã hết hạn</span>':'')+'</td>'
       +'<td>'+(cp.deleted_at?'<span class="pill bad">Đã xóa</span>'
          :cp.status==='active'?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill mut">Ngừng hoạt động</span>')+'</td>'
       +'<td><div class="row-actions">'
       +'<button type="button" class="icon-act" data-cp-view="'+cp.id+'">Chi tiết</button>'
       +(cp.deleted_at
         ?'<button type="button" class="icon-act" data-cp-restore="'+cp.id+'">Khôi phục</button>'
         :'<button type="button" class="icon-act" data-cp-edit="'+cp.id+'">Sửa</button>'
          +'<button type="button" class="icon-act" data-cp-toggle="'+cp.id+'">'+(cp.status==='active'?'Tắt':'Bật')+'</button>'
          +'<button type="button" class="icon-act danger" data-cp-del="'+cp.id+'">Xóa</button>')
       +'</div></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('cp',cpn.meta,cpn.per,'mã giảm giá');
 }
 c.innerHTML=html;
 bindCoupons();
}
function bindCoupons(){
 debounceInput('cp-kw',function(v){cpn.keyword=v;cpn.page=1;loadCoupons();});
 selectBind('cp-status',function(v){cpn.status=v;cpn.page=1;loadCoupons();});
 selectBind('cp-type',function(v){cpn.type=v;cpn.page=1;loadCoupons();});
 selectBind('cp-trashed',function(v){cpn.trashed=v;cpn.page=1;loadCoupons();});
 selectBind('cp-sort',function(v){cpn.sort=v;cpn.page=1;loadCoupons();});
 var retry=$('cp-retry');if(retry)retry.addEventListener('click',loadCoupons);
 var add=$('cp-add');
 if(add)add.addEventListener('click',function(){
   cpn.form={mode:'create',id:null,data:{discount_type:'percentage',status:'active'}};renderCouponForm();
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cp-view]'),function(b){
   b.addEventListener('click',function(){openCouponDetail(parseInt(b.getAttribute('data-cp-view'),10));});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cp-edit]'),function(b){
   b.addEventListener('click',function(){
     var cp=cpn.items.filter(function(x){return x.id===parseInt(b.getAttribute('data-cp-edit'),10);})[0];
     cpn.form={mode:'edit',id:cp.id,data:Object.assign({},cp)};renderCouponForm();
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cp-toggle]'),function(b){
   b.addEventListener('click',function(){
     var cp=cpn.items.filter(function(x){return x.id===parseInt(b.getAttribute('data-cp-toggle'),10);})[0];
     api('/admin/coupons/'+cp.id,{method:'PATCH',body:{status:cp.status==='active'?'inactive':'active'}}).then(function(res){
       if(res.status===200){toast('Đã cập nhật trạng thái mã giảm giá.');loadCoupons();}
       else toast(firstError(res)||'Cập nhật thất bại.',true);
     });
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cp-restore]'),function(b){
   b.addEventListener('click',function(){
     api('/admin/coupons/'+b.getAttribute('data-cp-restore')+'/restore',{method:'POST'}).then(function(res){
       if(res.status===200){toast('Đã khôi phục mã giảm giá.');loadCoupons();}
       else toast(firstError(res)||'Khôi phục thất bại.',true);
     });
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cp-del]'),function(b){
   b.addEventListener('click',function(){
     var cp=cpn.items.filter(function(x){return x.id===parseInt(b.getAttribute('data-cp-del'),10);})[0];
     openConfirm('Xóa mã giảm giá?','Xóa mềm mã “'+cp.code+'”. Hệ thống sẽ chặn nếu mã đã có lượt dùng; khi đó hãy tắt trạng thái.',
       'Xóa',function(){
         api('/admin/coupons/'+cp.id,{method:'DELETE'}).then(function(res){
           if(res.status===200){toast('Đã xóa mã giảm giá.');loadCoupons();}
           else toast(firstError(res)||'Xóa thất bại.',true);
         });
       },true);
   });
 });
 bindPager('cp',cpn,loadCoupons);
}
function dateTimeLocal(v){return v?String(v).slice(0,16):'';}
function renderCouponForm(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='coupons';})[0],c=$('content'),f=cpn.form,d=f.data;
 var html=pageHead(item,'Mã giảm giá áp dụng thật ở giỏ hàng/thanh toán.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="cpf-back">← Danh sách mã</button>'
  +'<span class="spacer"></span><b style="color:var(--black)">'
  +(f.mode==='create'?'Thêm mã giảm giá':'Chỉnh sửa mã '+esc(d.code||''))+'</b></div>'
  +'<form id="cpf-form"><section class="panel"><div class="form-grid">'
  +'<div class="f-field"><label for="cpf-code">Mã giảm giá *</label><input class="input" id="cpf-code" value="'+esc(d.code||'')+'" placeholder="VELNORA10" style="text-transform:uppercase">'
  +'<div class="hint">Chữ in hoa/số/gạch ngang, duy nhất.</div></div>'
  +'<div class="f-field"><label for="cpf-name">Tên chương trình</label><input class="input" id="cpf-name" value="'+esc(d.name||'')+'"></div>'
  +'<div class="f-field"><label for="cpf-type">Loại giảm *</label><select class="input" id="cpf-type">'
  +Object.keys(COUPON_TYPES).map(function(k){
     return '<option value="'+k+'"'+(d.discount_type===k?' selected':'')+'>'+COUPON_TYPES[k]+'</option>';}).join('')
  +'</select></div>'
  +'<div class="f-field"><label for="cpf-value" id="cpf-value-label">Giá trị giảm *</label>'
  +'<input class="input" id="cpf-value" type="number" min="0" step="any" value="'+esc(d.discount_value!=null?parseFloat(d.discount_value):'')+'">'
  +'<div class="hint" id="cpf-value-hint"></div></div>'
  +'<div class="f-field"><label for="cpf-min">Đơn tối thiểu (VNĐ)</label><input class="input" id="cpf-min" type="number" min="0" step="1000" value="'+esc(d.min_order_amount!=null?parseFloat(d.min_order_amount):'')+'" placeholder="Để trống nếu không yêu cầu"></div>'
  +'<div class="f-field"><label for="cpf-max">Giảm tối đa (VNĐ)</label><input class="input" id="cpf-max" type="number" min="0" step="1000" value="'+esc(d.max_discount_amount!=null?parseFloat(d.max_discount_amount):'')+'" placeholder="Để trống nếu không giới hạn"></div>'
  +'<div class="f-field"><label for="cpf-limit">Tổng lượt dùng</label><input class="input" id="cpf-limit" type="number" min="1" value="'+esc(d.usage_limit==null?'':d.usage_limit)+'" placeholder="Để trống nếu không giới hạn">'
  +(f.mode==='edit'?'<div class="hint">Đã dùng thật: '+fmtNum(d.used_count||0)+' lượt.</div>':'')+'</div>'
  +'<div class="f-field"><label for="cpf-per-user">Giới hạn mỗi khách</label><input class="input" id="cpf-per-user" type="number" min="1" value="'+esc(d.usage_limit_per_user==null?'':d.usage_limit_per_user)+'" placeholder="Để trống nếu không giới hạn"></div>'
  +'<div class="f-field"><label for="cpf-starts">Bắt đầu</label><input class="input" id="cpf-starts" type="datetime-local" value="'+esc(dateTimeLocal(d.starts_at))+'"></div>'
  +'<div class="f-field"><label for="cpf-expires">Kết thúc</label><input class="input" id="cpf-expires" type="datetime-local" value="'+esc(dateTimeLocal(d.expires_at))+'"></div>'
  +'<div class="f-field"><label for="cpf-status">Trạng thái</label><select class="input" id="cpf-status">'
  +'<option value="active"'+(d.status!=='inactive'?' selected':'')+'>Đang hoạt động</option>'
  +'<option value="inactive"'+(d.status==='inactive'?' selected':'')+'>Ngừng hoạt động</option></select></div>'
  +'<div class="f-field full"><label for="cpf-desc">Mô tả</label><textarea class="input" id="cpf-desc" rows="2">'+esc(d.description||'')+'</textarea></div>'
  +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">'
  +'<button type="button" class="btn btn-ghost btn-sm" id="cpf-cancel">Hủy</button>'
  +'<button type="submit" class="btn btn-primary btn-sm" '+(cpn.saving?'disabled':'')+'>'
  +(cpn.saving?'Đang lưu…':'Lưu mã giảm giá')+'</button></div></section></form>';
 c.innerHTML=html;
 var back=function(){cpn.form=null;renderCoupons();loadCoupons();};
 $('cpf-back').addEventListener('click',back);
 $('cpf-cancel').addEventListener('click',back);
 var syncType=function(){
   var t=$('cpf-type').value;
   $('cpf-value').disabled=t==='free_shipping';
   if(t==='free_shipping')$('cpf-value').value=0;
   $('cpf-value-label').textContent=t==='percentage'?'Phần trăm giảm (%) *'
     :t==='free_shipping'?'Giá trị giảm (miễn phí giao)':'Số tiền giảm (VNĐ) *';
   $('cpf-value-hint').textContent=t==='percentage'?'Từ trên 0 đến tối đa 100%.'
     :t==='free_shipping'?'Khoản giảm bằng phí giao hàng của đơn.':'Số tiền trừ trực tiếp vào tạm tính.';
 };
 $('cpf-type').addEventListener('change',syncType);syncType();
 $('cpf-form').addEventListener('submit',function(e){
   e.preventDefault();
   if(cpn.saving)return;
   var numOrNull=function(id){var v=$(id).value;return v===''?null:parseFloat(v);};
   var intOrNull=function(id){var v=$(id).value;return v===''?null:parseInt(v,10);};
   var body={
     code:$('cpf-code').value.trim().toUpperCase(),
     name:$('cpf-name').value.trim()||null,
     discount_type:$('cpf-type').value,
     discount_value:parseFloat($('cpf-value').value||'0'),
     min_order_amount:numOrNull('cpf-min'),
     max_discount_amount:numOrNull('cpf-max'),
     usage_limit:intOrNull('cpf-limit'),
     usage_limit_per_user:intOrNull('cpf-per-user'),
     starts_at:$('cpf-starts').value||null,
     expires_at:$('cpf-expires').value||null,
     status:$('cpf-status').value,
     description:$('cpf-desc').value.trim()||null
   };
   if(!body.code){toast('Vui lòng nhập mã giảm giá.',true);return;}
   cpn.saving=true;renderCouponForm();
   var req=f.mode==='create'
     ?api('/admin/coupons',{method:'POST',body:body})
     :api('/admin/coupons/'+f.id,{method:'PUT',body:body});
   req.then(function(res){
     cpn.saving=false;
     if(handle401(res))return;
     if(res.status===200||res.status===201){
       toast(f.mode==='create'?'Đã tạo mã giảm giá.':'Đã lưu mã giảm giá.');
       cpn.form=null;loadCoupons();
     }else{
       cpn.form.data=Object.assign({},cpn.form.data,body);
       toast(firstError(res)||'Lưu mã giảm giá thất bại.',true);
       renderCouponForm();
     }
   }).catch(function(){cpn.saving=false;toast('Không kết nối được máy chủ.',true);renderCouponForm();});
 });
}
function openCouponDetail(id){
 cpn.view='detail';cpn.detail=null;cpn.detailLoading=true;cpn.error=null;
 renderCouponDetail();
 api('/admin/coupons/'+id).then(function(res){
   cpn.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)cpn.detail=res.body.data;
   else cpn.error=firstError(res)||'Không tải được chi tiết mã giảm giá.';
   if(state.route==='coupons'&&cpn.view==='detail')renderCouponDetail();
 }).catch(function(){cpn.detailLoading=false;cpn.error='Không kết nối được máy chủ.';
   if(state.route==='coupons'&&cpn.view==='detail')renderCouponDetail();});
}
function renderCouponDetail(){
 var c=$('content');
 if(cpn.detailLoading||!cpn.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết mã giảm giá'},'Đang tải…')
    +(cpn.error?errorPanel(cpn.error,'cpd-retry'):skeletonPanel());
   var r=$('cpd-retry');if(r)r.addEventListener('click',function(){cpn.view='list';renderCoupons();});
   return;
 }
 var cp=cpn.detail;
 var html=pageHead({group:'Kinh doanh',label:'Mã '+cp.code},cp.description||'Chi tiết mã giảm giá và lượt dùng thật.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="cpd-back">← Danh sách mã</button>'
  +'<span class="spacer"></span><button type="button" class="btn btn-primary btn-sm" id="cpd-edit">Chỉnh sửa</button></div>'
  +'<section class="panel" style="margin-bottom:16px"><dl class="kv">'
  +'<dt>Mã / Tên</dt><dd><b>'+esc(cp.code)+'</b>'+(cp.name?' · '+esc(cp.name):'')+'</dd>'
  +'<dt>Loại / Giá trị</dt><dd>'+esc(COUPON_TYPES[cp.discount_type]||cp.discount_type)+' · <b>'+esc(couponValueLabel(cp))+'</b></dd>'
  +'<dt>Đơn tối thiểu</dt><dd>'+(cp.min_order_amount?money(cp.min_order_amount):'Không yêu cầu')+'</dd>'
  +'<dt>Giảm tối đa</dt><dd>'+(cp.max_discount_amount?money(cp.max_discount_amount):'Không giới hạn')+'</dd>'
  +'<dt>Lượt đã dùng</dt><dd><b>'+fmtNum(cp.used_count)+'</b>'+(cp.usage_limit?' / '+fmtNum(cp.usage_limit):' / không giới hạn')
  +(cp.usage_limit_per_user?' · tối đa '+fmtNum(cp.usage_limit_per_user)+'/khách':'')+'</dd>'
  +'<dt>Thời hạn</dt><dd>'+fmtDateTime(cp.starts_at)+' → '+fmtDateTime(cp.expires_at)+'</dd>'
  +'<dt>Trạng thái</dt><dd>'+(cp.status==='active'?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill mut">Ngừng hoạt động</span>')+'</dd>'
  +'</dl></section>'
  +'<section class="panel"><div class="panel-head"><h2>Lượt dùng gần nhất</h2></div>'
  +((cp.usages&&cp.usages.length)
    ?'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Đơn hàng</th><th class="num">Số tiền giảm</th><th>Thời gian dùng</th></tr></thead><tbody>'
     +cp.usages.map(function(u){return '<tr><td><b>'+esc(u.order_number||('#'+u.order_id))+'</b></td>'
       +'<td class="num">'+money(u.discount_amount)+'</td><td>'+fmtDateTime(u.used_at)+'</td></tr>';}).join('')
     +'</tbody></table></div>'
    :'<div class="empty-box">Mã này chưa có lượt dùng nào.</div>')
  +'</section>';
 c.innerHTML=html;
 $('cpd-back').addEventListener('click',function(){cpn.view='list';renderCoupons();loadCoupons();});
 $('cpd-edit').addEventListener('click',function(){
   cpn.view='list';cpn.form={mode:'edit',id:cp.id,data:Object.assign({},cp)};renderCouponForm();
 });
}

/* ----- Đánh giá (kiểm duyệt) ----- */
var rev={view:'list',page:1,per:20,keyword:'',status:'pending',rating:'',sort:'newest',
 items:[],meta:null,counts:{},loading:false,error:null,detail:null,detailLoading:false,
 moderateAction:null,saving:false};
var REVSTATUS={pending:['Chờ duyệt','warn'],approved:['Đã duyệt','ok'],rejected:['Bị từ chối','bad'],hidden:['Đã ẩn','mut']};
function stars(n){
 var out='';for(var i=1;i<=5;i++)out+='<span aria-hidden="true" style="color:'+(i<=n?'#B07D2B':'#D8C7B4')+'">★</span>';
 return '<span aria-label="'+n+' trên 5 sao">'+out+'</span>';
}
function revQuery(){
 var q=new URLSearchParams();
 q.set('page',rev.page);q.set('per_page',rev.per);q.set('sort',rev.sort);
 if(rev.keyword)q.set('keyword',rev.keyword);
 if(rev.status)q.set('status',rev.status);
 if(rev.rating)q.set('rating',rev.rating);
 return q.toString();
}
function loadReviews(){
 rev.loading=true;rev.error=null;renderReviews();
 api('/admin/reviews?'+revQuery()).then(function(res){
   rev.loading=false;
   if(handle401(res))return;
   if(res.status===200){rev.items=res.body.data||[];rev.meta=res.body.meta||null;
     rev.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else rev.error=firstError(res)||'Không tải được đánh giá.';
   if(state.route==='reviews'&&rev.view==='list')renderReviews();
 }).catch(function(){rev.loading=false;rev.error='Không kết nối được máy chủ.';
   if(state.route==='reviews')renderReviews();});
}
function renderReviews(){
 if(rev.view==='detail'){renderReviewDetail();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='reviews';})[0],c=$('content');
 var html=pageHead(item,'Kiểm duyệt đánh giá thật từ khách đã mua hàng. Đánh giá chờ duyệt không hiển thị công khai.');
 html+=tabsHTML('data-rev-tab',rev.status,rev.counts,REVSTATUS,'Tất cả đánh giá');
 html+='<div class="toolbar">'
  +'<input type="search" id="rv-kw" class="input" placeholder="Tìm nội dung, khách, sản phẩm…" value="'+esc(rev.keyword)+'" aria-label="Tìm đánh giá">'
  +'<select id="rv-rating" class="input" aria-label="Lọc số sao">'
  +optionsHTML([['5','5 sao'],['4','4 sao'],['3','3 sao'],['2','2 sao'],['1','1 sao']],rev.rating,'Mọi số sao')+'</select>'
  +'<select id="rv-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Mới nhất'],['oldest','Cũ nhất']],rev.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select></div>';
 if(rev.loading&&!rev.items.length)html+=skeletonPanel();
 else if(rev.error&&!rev.items.length)html+=errorPanel(rev.error,'rv-retry');
 else if(!rev.items.length)html+='<div class="panel"><div class="empty-box">Không có đánh giá nào ở trạng thái này.</div></div>';
 else{
   if(rev.error)html+='<div class="alert alert-error show">'+esc(rev.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:980px"><thead><tr>'
    +'<th>Sản phẩm</th><th>Khách hàng</th><th>Đánh giá</th><th>Nội dung</th><th>Trạng thái</th><th>Ngày gửi</th><th>Thao tác</th></tr></thead><tbody>'
    +rev.items.map(function(r){
      var img=r.images&&r.images[0]?r.images[0].url:(r.order_item?r.order_item.image:null);
      return '<tr><td><div class="prod-cell">'+(img?'<img src="'+esc(img)+'" alt="">':'<img alt="">')
       +'<div><b>'+esc(r.product?r.product.name:'—')+'</b><span>'
       +esc(r.order_item?([r.order_item.sku,r.order_item.color_name,r.order_item.size_name].filter(Boolean).join(' · ')):'')
       +'</span></div></div></td>'
       +'<td><b>'+esc(r.user?r.user.name:'Khách hàng')+'</b>'
       +(r.is_verified_purchase?'<br><span class="pill ok">Đã mua hàng</span>':'')+'</td>'
       +'<td>'+stars(r.rating)+'<br><span style="color:var(--muted);font-size:12px">'+fmtNum(r.helpful_count||0)+' hữu ích</span></td>'
       +'<td style="max-width:320px"><b>'+esc(r.title||'')+'</b><br><span style="color:var(--muted)">'
       +esc((r.content||'').slice(0,140))+((r.content||'').length>140?'…':'')+'</span>'
       +(r.moderation_reason?'<br><span style="color:var(--danger);font-size:12px">Lý do: '+esc(r.moderation_reason)+'</span>':'')+'</td>'
       +'<td>'+pill(REVSTATUS,r.status)+'</td>'
       +'<td>'+fmtDateTime(r.created_at)+'</td>'
       +'<td><div class="row-actions"><button type="button" class="icon-act" data-rv-view="'+r.id+'">Chi tiết</button>'
       +(r.status!=='approved'?'<button type="button" class="icon-act" data-rv-approve="'+r.id+'">Duyệt</button>':'')
       +(r.status!=='hidden'?'<button type="button" class="icon-act" data-rv-hide="'+r.id+'">Ẩn</button>':'')
       +'</div></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('rv',rev.meta,rev.per,'đánh giá');
 }
 c.innerHTML=html;
 bindReviews();
}
function moderateReview(id,action,reason,cb){
 api('/admin/reviews/'+id+'/moderate',{method:'POST',body:{action:action,reason:reason||null}}).then(function(res){
   if(handle401(res))return;
   if(res.status===200){toast(res.body.message);cb&&cb(res.body.data);}
   else toast(firstError(res)||'Kiểm duyệt thất bại.',true);
 }).catch(function(){toast('Không kết nối được máy chủ.',true);});
}
function bindReviews(){
 bindTabs('data-rev-tab',function(v){rev.status=v;rev.page=1;loadReviews();});
 debounceInput('rv-kw',function(v){rev.keyword=v;rev.page=1;loadReviews();});
 selectBind('rv-rating',function(v){rev.rating=v;rev.page=1;loadReviews();});
 selectBind('rv-sort',function(v){rev.sort=v;rev.page=1;loadReviews();});
 var retry=$('rv-retry');if(retry)retry.addEventListener('click',loadReviews);
 Array.prototype.forEach.call(document.querySelectorAll('[data-rv-view]'),function(b){
   b.addEventListener('click',function(){openReviewDetail(parseInt(b.getAttribute('data-rv-view'),10));});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-rv-approve]'),function(b){
   b.addEventListener('click',function(){
     openConfirm('Duyệt đánh giá?','Đánh giá sẽ hiển thị công khai trên trang sản phẩm.','Duyệt',function(){
       moderateReview(parseInt(b.getAttribute('data-rv-approve'),10),'approve',null,function(){loadReviews();});
     },false);
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-rv-hide]'),function(b){
   b.addEventListener('click',function(){
     openConfirm('Ẩn đánh giá?','Đánh giá sẽ không còn hiển thị công khai.','Ẩn đánh giá',function(){
       moderateReview(parseInt(b.getAttribute('data-rv-hide'),10),'hide',null,function(){loadReviews();});
     },true);
   });
 });
 bindPager('rv',rev,loadReviews);
}
function openReviewDetail(id){
 rev.view='detail';rev.detail=null;rev.moderateAction=null;rev.detailLoading=true;rev.error=null;
 renderReviewDetail();
 api('/admin/reviews/'+id).then(function(res){
   rev.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)rev.detail=res.body.data;
   else rev.error=firstError(res)||'Không tải được chi tiết đánh giá.';
   if(state.route==='reviews'&&rev.view==='detail')renderReviewDetail();
 }).catch(function(){rev.detailLoading=false;rev.error='Không kết nối được máy chủ.';
   if(state.route==='reviews'&&rev.view==='detail')renderReviewDetail();});
}
function renderReviewDetail(){
 var c=$('content');
 if(rev.detailLoading||!rev.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết đánh giá'},'Đang tải…')
    +(rev.error?errorPanel(rev.error,'rvd-retry'):skeletonPanel());
   var r=$('rvd-retry');if(r)r.addEventListener('click',function(){rev.view='list';renderReviews();});
   return;
 }
 var rv=rev.detail;
 var html=pageHead({group:'Kinh doanh',label:'Đánh giá sản phẩm'},'Kiểm duyệt đánh giá từ khách đã mua hàng thật.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="rvd-back">← Danh sách đánh giá</button>'
  +'<span class="spacer"></span>'+pill(REVSTATUS,rv.status)+'</div>'
  +'<section class="panel" style="margin-bottom:16px"><dl class="kv">'
  +'<dt>Sản phẩm</dt><dd><b>'+esc(rv.product?rv.product.name:'—')+'</b>'
  +(rv.order_item?' · '+esc([rv.order_item.sku,rv.order_item.color_name,rv.order_item.size_name].filter(Boolean).join(' · ')):'')+'</dd>'
  +'<dt>Khách hàng</dt><dd>'+esc(rv.user?rv.user.name:'Khách hàng')
  +(rv.is_verified_purchase?' <span class="pill ok">Đã mua hàng</span>':'')+'</dd>'
  +'<dt>Đơn hàng</dt><dd>'+(rv.order_item?'Dòng đơn #'+rv.order_item.id+' (đơn #'+rv.order_item.order_id+')':'—')+'</dd>'
  +'<dt>Số sao</dt><dd>'+stars(rv.rating)+' '+rv.rating+'/5 · '+fmtNum(rv.helpful_count||0)+' lượt hữu ích</dd>'
  +'<dt>Tiêu đề</dt><dd>'+esc(rv.title||'—')+'</dd>'
  +'<dt>Nội dung</dt><dd>'+esc(rv.content||'—')+'</dd>'
  +(rv.moderation_reason?'<dt>Lý do kiểm duyệt</dt><dd style="color:var(--danger)">'+esc(rv.moderation_reason)+'</dd>':'')
  +'<dt>Ngày gửi</dt><dd>'+fmtDateTime(rv.created_at)+'</dd>'
  +'</dl>'
  +((rv.images&&rv.images.length)
    ?'<div class="img-grid" style="margin-top:16px">'+rv.images.map(function(img){
        return '<div class="img-card"><img src="'+esc(img.url)+'" alt="Ảnh đánh giá của khách"></div>';}).join('')+'</div>'
    :'<p style="color:var(--muted);margin-top:12px">Khách không đính kèm ảnh.</p>')
  +'</section>'
  +'<section class="panel"><div class="panel-head"><h2>Kiểm duyệt</h2></div>'
  +'<div class="row-actions">'
  +(rv.status!=='approved'?'<button type="button" class="btn btn-primary btn-sm" data-rvd="approve">Duyệt đánh giá</button>':'')
  +(rv.status!=='rejected'?'<button type="button" class="btn btn-danger btn-sm" data-rvd="reject">Từ chối</button>':'')
  +(rv.status!=='hidden'?'<button type="button" class="btn btn-ghost btn-sm" data-rvd="hide">Ẩn đánh giá</button>':'')
  +'</div>';
 if(rev.moderateAction){
   var label={approve:'Duyệt đánh giá',reject:'Từ chối đánh giá',hide:'Ẩn đánh giá'}[rev.moderateAction];
   html+='<form id="rvd-form" style="margin-top:16px;border-top:1px solid var(--border);padding-top:16px">'
    +'<div class="f-field full"><label for="rvd-reason">Lý do'+(rev.moderateAction==='reject'?' *':' (nếu có)')+'</label>'
    +'<textarea class="input" id="rvd-reason" rows="2" placeholder="'
    +(rev.moderateAction==='reject'?'Bắt buộc nhập lý do từ chối (khách sẽ thấy)':'Lý do kiểm duyệt')+'"></textarea></div>'
    +'<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="rvd-cancel">Đóng</button>'
    +'<button type="submit" class="btn '+(rev.moderateAction==='reject'?'btn-danger':'btn-primary')+' btn-sm" '
    +(rev.saving?'disabled':'')+'>'+(rev.saving?'Đang xử lý…':'Xác nhận '+esc(label.toLowerCase()))+'</button></div></form>';
 }
 html+='</section>';
 c.innerHTML=html;
 $('rvd-back').addEventListener('click',function(){rev.view='list';renderReviews();loadReviews();});
 Array.prototype.forEach.call(document.querySelectorAll('[data-rvd]'),function(b){
   b.addEventListener('click',function(){rev.moderateAction=b.getAttribute('data-rvd');renderReviewDetail();});
 });
 var cancel=$('rvd-cancel');
 if(cancel)cancel.addEventListener('click',function(){rev.moderateAction=null;renderReviewDetail();});
 var form=$('rvd-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(rev.saving)return;
   var reason=$('rvd-reason').value.trim();
   if(rev.moderateAction==='reject'&&!reason){toast('Vui lòng nhập lý do từ chối.',true);$('rvd-reason').focus();return;}
   rev.saving=true;renderReviewDetail();
   moderateReview(rev.detail.id,rev.moderateAction,reason||null,function(updated){
     rev.saving=false;rev.detail=updated;rev.moderateAction=null;renderReviewDetail();
   });
   setTimeout(function(){if(rev.saving){rev.saving=false;renderReviewDetail();}},8000);
 });
}

/* ---------- Customer Management (Giai đoạn 7) ---------- */
var cus={view:'list',page:1,per:20,keyword:'',status:'',verified:'',purchased:'',from:'',to:'',
 trashed:'',sort:'newest',items:[],meta:null,counts:{},stats:null,loading:false,error:null,
 detail:null,detailLoading:false,editing:false,saving:false};
function cusQuery(){
 var q=new URLSearchParams();
 q.set('page',cus.page);q.set('per_page',cus.per);q.set('sort',cus.sort);
 if(cus.keyword)q.set('keyword',cus.keyword);
 if(cus.status)q.set('status',cus.status);
 if(cus.verified)q.set('email_verified',cus.verified);
 if(cus.purchased)q.set('purchased',cus.purchased);
 if(cus.from)q.set('from',cus.from);
 if(cus.to)q.set('to',cus.to);
 if(cus.trashed)q.set('trashed',cus.trashed);
 return q.toString();
}
function loadCustomers(){
 cus.loading=true;cus.error=null;renderCustomers();
 api('/admin/customers?'+cusQuery()).then(function(res){
   cus.loading=false;
   if(handle401(res))return;
   if(res.status===200){cus.items=res.body.data||[];cus.meta=res.body.meta||null;
     cus.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else cus.error=firstError(res)||'Không tải được danh sách khách hàng.';
   if(state.route==='customers'&&cus.view==='list')renderCustomers();
 }).catch(function(){cus.loading=false;cus.error='Không kết nối được máy chủ.';
   if(state.route==='customers'&&cus.view==='list')renderCustomers();});
 if(!cus.stats){
   api('/admin/customers/stats').then(function(res){
     if(res.status===200){cus.stats=res.body.data;
       if(state.route==='customers'&&cus.view==='list')renderCustomers();}
   }).catch(function(){});
 }
}
function cusInitials(name){
 return (name||'V').trim().split(/\s+/).map(function(w){return w[0];}).slice(-2).join('').toUpperCase();
}
function cusStatusPill(cu){
 if(cu.deleted_at)return '<span class="pill bad">Đã xóa</span>';
 return cu.status==='active'?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill warn">Đã khóa</span>';
}
function renderCustomers(){
 if(cus.view==='detail'){renderCustomerDetail();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='customers';})[0],c=$('content');
 var html=pageHead(item,'Khách hàng đăng ký thật từ cửa hàng. Tổng chi tiêu là chi tiêu ròng hàng hóa của đơn đã giao/hoàn tất, trừ hoàn tiền đã hoàn tất, không cộng phí giao (cùng định nghĩa doanh thu Dashboard).');
 if(cus.stats){
   var s=cus.stats;
   html+='<div class="stat-grid">'
    +statCard('Tổng khách hàng',fmtNum(s.total),'Đang hoạt động: '+fmtNum(s.active)+' · Đã khóa: '+fmtNum(s.locked))
    +statCard('Khách mới 30 ngày',fmtNum(s.new_30d),'Đăng ký trong 30 ngày gần nhất')
    +statCard('Khách quay lại 30 ngày',fmtNum(s.returning_30d),'Có đơn trong kỳ và trước kỳ · tỷ lệ '+s.repeat_rate_pct+'%')
    +statCard('Đã mua / Chưa mua',fmtNum(s.purchased)+' / '+fmtNum(s.not_purchased),'Đã xác minh email: '+fmtNum(s.email_verified))
    +'</div>';
   if(s.top_customers&&s.top_customers.length){
     html+='<section class="panel"><div class="panel-head"><h2>Top khách chi tiêu</h2></div>'
      +'<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Khách hàng</th><th class="num">Đơn đã giao</th><th class="num">Chi tiêu ròng</th></tr></thead><tbody>'
      +s.top_customers.map(function(t){return '<tr><td><b>'+esc(t.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(t.email||'')+'</span></td><td class="num">'+fmtNum(t.orders)+'</td><td class="num">'+fmtMoney(t.spent)+'</td></tr>';}).join('')
      +'</tbody></table></div></section>';
   }
 }
 html+=tabsHTML('data-cus-tab',cus.status,cus.counts,
   {active:['Đang hoạt động'],inactive:['Đã khóa']},'Tất cả');
 html+='<div class="toolbar">'
  +'<input type="search" id="cu-kw" class="input" placeholder="Tìm tên, email, số điện thoại…" value="'+esc(cus.keyword)+'" aria-label="Tìm khách hàng">'
  +'<select id="cu-verified" class="input" aria-label="Lọc xác minh email">'
  +optionsHTML([['yes','Đã xác minh email'],['no','Chưa xác minh email']],cus.verified,'Mọi xác minh')+'</select>'
  +'<select id="cu-purchased" class="input" aria-label="Lọc đã mua">'
  +optionsHTML([['yes','Đã từng mua'],['no','Chưa mua']],cus.purchased,'Mọi khách')+'</select>'
  +'<input type="date" id="cu-from" class="input" value="'+esc(cus.from)+'" aria-label="Đăng ký từ ngày">'
  +'<input type="date" id="cu-to" class="input" value="'+esc(cus.to)+'" aria-label="Đăng ký đến ngày">'
  +'<select id="cu-trashed" class="input" aria-label="Lọc đã xóa"><option value="">Chưa xóa</option>'
  +'<option value="only"'+(cus.trashed==='only'?' selected':'')+'>Đã xóa</option>'
  +'<option value="with"'+(cus.trashed==='with'?' selected':'')+'>Tất cả</option></select>'
  +'<select id="cu-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Đăng ký mới nhất'],['oldest','Đăng ký cũ nhất'],['name_asc','Tên A–Z'],
    ['spent_desc','Chi tiêu cao nhất'],['spent_asc','Chi tiêu thấp nhất'],['orders_desc','Nhiều đơn nhất'],
    ['last_order_desc','Đơn gần nhất']],cus.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select><span class="spacer"></span>'
  +'<button type="button" class="btn btn-ghost btn-sm" id="cu-export">Xuất CSV</button></div>';
 if(cus.loading&&!cus.items.length)html+=skeletonPanel();
 else if(cus.error&&!cus.items.length)html+=errorPanel(cus.error,'cu-retry');
 else if(!cus.items.length)html+='<div class="panel"><div class="empty-box">Không có khách hàng nào khớp bộ lọc hiện tại.</div></div>';
 else{
   if(cus.error)html+='<div class="alert alert-error show">'+esc(cus.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:1120px"><thead><tr>'
    +'<th>Khách hàng</th><th>Đăng ký</th><th>Trạng thái</th><th class="num">Số đơn</th>'
    +'<th class="num">Tổng chi tiêu ròng</th><th>Đơn gần nhất</th><th>Thao tác</th></tr></thead><tbody>'
    +cus.items.map(function(cu){
      return '<tr><td><div style="display:flex;gap:10px;align-items:center">'
       +(cu.avatar_path?'<img src="'+esc(cu.avatar_path)+'" alt="" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex:none">'
         :'<span class="avatar" aria-hidden="true">'+esc(cusInitials(cu.name))+'</span>')
       +'<div><b>'+esc(cu.name)+'</b><br><span style="color:var(--muted);font-size:12px">'
       +esc(cu.email||'')+(cu.phone?' · '+esc(cu.phone):'')+'</span></div></div></td>'
       +'<td>'+fmtDate(cu.registered_at)+'<br><span style="color:var(--muted);font-size:12px">'
       +(cu.email_verified?'Đã xác minh email':'Chưa xác minh email')+'</span></td>'
       +'<td>'+cusStatusPill(cu)+'</td>'
       +'<td class="num"><b>'+fmtNum(cu.orders_count)+'</b><br><span style="color:var(--muted);font-size:12px">đã giao '+fmtNum(cu.delivered_orders_count)+'</span></td>'
       +'<td class="num"><b>'+money(cu.total_spent)+'</b></td>'
       +'<td>'+(cu.last_order_number?esc(cu.last_order_number)+'<br><span style="color:var(--muted);font-size:12px">'+fmtDate(cu.last_order_at)+'</span>':'—')+'</td>'
       +'<td><div class="row-actions"><button type="button" class="icon-act" data-cu-view="'+cu.id+'">Chi tiết</button></div></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('cu',cus.meta,cus.per,'khách hàng');
 }
 c.innerHTML=html;
 bindCustomers();
}
function bindCustomers(){
 bindTabs('data-cus-tab',function(v){cus.status=v;cus.page=1;loadCustomers();});
 debounceInput('cu-kw',function(v){cus.keyword=v;cus.page=1;loadCustomers();});
 selectBind('cu-verified',function(v){cus.verified=v;cus.page=1;loadCustomers();});
 selectBind('cu-purchased',function(v){cus.purchased=v;cus.page=1;loadCustomers();});
 selectBind('cu-trashed',function(v){cus.trashed=v;cus.page=1;loadCustomers();});
 selectBind('cu-sort',function(v){cus.sort=v;cus.page=1;loadCustomers();});
 var from=$('cu-from'),to=$('cu-to');
 if(from)from.addEventListener('change',function(){cus.from=from.value;cus.page=1;loadCustomers();});
 if(to)to.addEventListener('change',function(){cus.to=to.value;cus.page=1;loadCustomers();});
 var retry=$('cu-retry');if(retry)retry.addEventListener('click',loadCustomers);
 var exp=$('cu-export');
 if(exp)exp.addEventListener('click',function(){
   exp.disabled=true;exp.textContent='Đang xuất…';
   fetch('/api/v1/admin/customers/export?'+cusQuery(),{headers:{'Accept':'text/csv','Authorization':'Bearer '+token()}})
     .then(function(r){if(!r.ok)throw new Error('export');return r.blob();})
     .then(function(blob){
       var a=document.createElement('a');
       a.href=URL.createObjectURL(blob);a.download='velnora-customers.csv';
       document.body.appendChild(a);a.click();a.remove();
       setTimeout(function(){URL.revokeObjectURL(a.href);},2000);
       toast('Đã xuất danh sách khách hàng theo bộ lọc hiện tại.');
     }).catch(function(){toast('Xuất CSV thất bại, vui lòng thử lại.',true);})
     .then(function(){exp.disabled=false;exp.textContent='Xuất CSV';});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cu-view]'),function(b){
   b.addEventListener('click',function(){openCustomerDetail(parseInt(b.getAttribute('data-cu-view'),10));});
 });
 bindPager('cu',cus,loadCustomers);
}
function openCustomerDetail(id){
 cus.view='detail';cus.detail=null;cus.editing=false;cus.detailLoading=true;cus.error=null;
 renderCustomerDetail();
 api('/admin/customers/'+id).then(function(res){
   cus.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)cus.detail=res.body.data;
   else cus.error=firstError(res)||'Không tải được chi tiết khách hàng.';
   if(state.route==='customers'&&cus.view==='detail')renderCustomerDetail();
 }).catch(function(){cus.detailLoading=false;cus.error='Không kết nối được máy chủ.';
   if(state.route==='customers'&&cus.view==='detail')renderCustomerDetail();});
}
function cusAction(path,method,body,successMsg,after){
 if(cus.saving){toast('Đang xử lý thao tác trước, vui lòng chờ giây lát.',true);return;}
 cus.saving=true;
 api(path,{method:method,body:body}).then(function(res){
   cus.saving=false;
   if(handle401(res))return;
   if(res.status===200||res.status===201){
     toast(successMsg);
     cus.stats=null;
     if(after)after(res);
     else if(res.body.data&&res.body.data.id){cus.detail=res.body.data;cus.editing=false;renderCustomerDetail();}
   }else toast(firstError(res)||'Thao tác thất bại.',true);
 }).catch(function(){cus.saving=false;toast('Không kết nối được máy chủ.',true);});
}
function renderCustomerDetail(){
 var c=$('content');
 if(cus.detailLoading||!cus.detail){
   c.innerHTML=pageHead({group:'Kinh doanh',label:'Chi tiết khách hàng'},'Đang tải…')
    +(cus.error?errorPanel(cus.error,'cud-retry'):skeletonPanel());
   var r=$('cud-retry');if(r)r.addEventListener('click',function(){cus.view='list';renderCustomers();loadCustomers();});
   return;
 }
 var cu=cus.detail,p=cu.profile||{},canUpdate=can('customers.update');
 var html=pageHead({group:'Kinh doanh',label:'Chi tiết khách hàng'},
   'Hồ sơ, địa chỉ, đơn hàng, sản phẩm yêu thích, đánh giá và ghi chú nội bộ của khách hàng.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="cud-back">← Danh sách khách hàng</button>'
  +'<span class="spacer"></span>'+cusStatusPill(cu)+'</div>';
 if(canUpdate&&!cu.deleted_at){
   html+='<div class="toolbar">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="cud-edit">'+(cus.editing?'Hủy chỉnh sửa':'Chỉnh sửa thông tin')+'</button>'
    +(cu.status==='active'
      ?'<button type="button" class="btn btn-ghost btn-sm" id="cud-lock">Khóa tài khoản</button>'
       +'<button type="button" class="btn btn-ghost btn-sm" id="cud-reset">Gửi liên kết đặt lại mật khẩu</button>'
      :'<button type="button" class="btn btn-ghost btn-sm" id="cud-unlock">Mở khóa tài khoản</button>')
    +'<button type="button" class="btn btn-ghost btn-sm" id="cud-delete" style="color:var(--danger)">Xóa khách hàng</button>'
    +'</div>';
 }
 if(canUpdate&&cu.deleted_at){
   html+='<div class="toolbar"><button type="button" class="btn btn-primary btn-sm" id="cud-restore">Khôi phục tài khoản</button></div>';
 }
 html+='<div class="dash-grid eq"><section class="panel"><div class="panel-head"><h2>'
  +esc(cu.name)+'</h2></div><dl class="kv">'
  +'<dt>Email</dt><dd>'+esc(cu.email||'—')+' '+(cu.email_verified?'<span class="pill ok">Đã xác minh</span>':'<span class="pill warn">Chưa xác minh</span>')+'</dd>'
  +'<dt>Số điện thoại</dt><dd>'+esc(cu.phone||'—')+'</dd>'
  +'<dt>Ngày đăng ký</dt><dd>'+fmtDateTime(cu.registered_at)+'</dd>'
  +'<dt>Ngày sinh</dt><dd>'+(p.date_of_birth?fmtDate(p.date_of_birth):'—')+'</dd>'
  +'<dt>Giới tính</dt><dd>'+esc({female:'Nữ',male:'Nam',other:'Khác'}[p.gender]||'—')+'</dd>'
  +'<dt>Số đơn</dt><dd>'+fmtNum(cu.orders_count)+' đơn · đã giao '+fmtNum(cu.delivered_orders_count)+'</dd>'
  +'<dt>Tổng chi tiêu ròng</dt><dd><b>'+money(cu.total_spent)+'</b></dd>'
  +'</dl></section>'
  +'<section class="panel"><div class="panel-head"><h2>Sổ địa chỉ</h2></div>'
  +((cu.addresses&&cu.addresses.length)
    ?'<dl class="kv">'+cu.addresses.map(function(a){
       return '<dt>'+esc(a.label||'Địa chỉ')+(a.is_default?' <span class="pill ok">Mặc định</span>':'')+'</dt><dd>'
        +esc(a.recipient_name||'')+' · '+esc(a.phone||'')+'<br>'
        +esc([a.address_line,a.ward,a.district,a.province].filter(Boolean).join(', '))+'</dd>';
     }).join('')+'</dl>'
    :'<div class="empty-box">Khách hàng chưa lưu địa chỉ nào.</div>')
  +'</section></div>';
 if(cus.editing&&canUpdate){
   html+='<form id="cud-form"><section class="panel"><div class="panel-head"><h2>Chỉnh sửa thông tin</h2></div>'
    +'<div class="form-grid">'
    +'<div class="f-field"><label for="cuf-name">Họ tên *</label><input class="input" id="cuf-name" value="'+esc(cu.name||'')+'"></div>'
    +'<div class="f-field"><label for="cuf-email">Email *</label><input class="input" id="cuf-email" type="email" value="'+esc(cu.email||'')+'">'
    +'<div class="hint">Đổi email sẽ đặt lại trạng thái xác minh email.</div></div>'
    +'<div class="f-field"><label for="cuf-phone">Số điện thoại</label><input class="input" id="cuf-phone" value="'+esc(cu.phone||'')+'" placeholder="09xxxxxxxx">'
    +'<div class="hint">Đổi số điện thoại sẽ đặt lại trạng thái xác minh số.</div></div>'
    +'<div class="f-field"><label for="cuf-dob">Ngày sinh</label><input class="input" id="cuf-dob" type="date" value="'+esc(p.date_of_birth||'')+'"></div>'
    +'<div class="f-field"><label for="cuf-last">Họ</label><input class="input" id="cuf-last" value="'+esc(p.last_name||'')+'"></div>'
    +'<div class="f-field"><label for="cuf-first">Tên</label><input class="input" id="cuf-first" value="'+esc(p.first_name||'')+'"></div>'
    +'<div class="f-field"><label for="cuf-gender">Giới tính</label><select class="input" id="cuf-gender">'
    +optionsHTML([['female','Nữ'],['male','Nam'],['other','Khác']],p.gender||'','Chưa chọn')+'</select></div>'
    +'</div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">'
    +'<button type="submit" class="btn btn-primary btn-sm" '+(cus.saving?'disabled':'')+'>Lưu thông tin</button>'
    +'</div></section></form>';
 }
 html+='<section class="panel"><div class="panel-head"><h2>Lịch sử đơn hàng</h2></div>'
  +((cu.orders&&cu.orders.length)
    ?'<div class="tbl-wrap"><table class="tbl" style="min-width:820px"><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th class="num">Sản phẩm</th><th class="num">Tổng tiền</th><th>Trạng thái đơn</th><th>Thanh toán</th><th>Thao tác</th></tr></thead><tbody>'
     +cu.orders.map(function(o){
       return '<tr><td><b>'+esc(o.order_number)+'</b></td><td>'+fmtDateTime(o.placed_at)+'</td>'
        +'<td class="num">'+fmtNum(o.items_count)+'</td><td class="num">'+money(o.grand_total)+'</td>'
        +'<td>'+pill(OSTATUS,o.order_status)+'</td><td>'+pill(PAYSTATUS,o.payment_status)+'</td>'
        +'<td>'+(can('orders.view')?'<button type="button" class="icon-act" data-cu-order="'+o.id+'">Chi tiết đơn</button>':'')+'</td></tr>';
     }).join('')+'</tbody></table></div>'
    :'<div class="empty-box">Khách hàng chưa có đơn hàng nào.</div>')
  +'</section>';
 html+='<div class="dash-grid eq"><section class="panel"><div class="panel-head"><h2>Sản phẩm yêu thích</h2></div>'
  +((cu.wishlist_items&&cu.wishlist_items.length)
    ?'<dl class="kv2">'+cu.wishlist_items.map(function(w){
       return '<dt>'+esc(w.product_name||('Sản phẩm #'+w.product_id))+'</dt><dd>'+money(w.price)+'</dd>';
     }).join('')+'</dl>'
    :'<div class="empty-box">Chưa có sản phẩm yêu thích.</div>')
  +'</section><section class="panel"><div class="panel-head"><h2>Đánh giá của khách</h2></div>'
  +((cu.reviews&&cu.reviews.length)
    ?cu.reviews.map(function(r){
       return '<div style="margin-bottom:12px"><b>'+esc('★'.repeat(r.rating))+'</b> '
        +esc(r.product_name||'')+' <span class="pill mut">'+esc({pending:'Chờ duyệt',approved:'Đã duyệt',rejected:'Đã từ chối',hidden:'Đã ẩn'}[r.status]||r.status)+'</span>'
        +'<br><span style="color:var(--muted);font-size:13px">'+esc(r.content||'')+'</span></div>';
     }).join('')
    :'<div class="empty-box">Khách hàng chưa viết đánh giá nào.</div>')
  +'</section></div>';
 html+='<section class="panel"><div class="panel-head"><h2>Ghi chú nội bộ</h2></div>'
  +((cu.notes&&cu.notes.length)
    ?cu.notes.map(function(n){
       return '<div style="margin-bottom:12px">'+esc(n.note||'')
        +'<br><span style="color:var(--muted);font-size:12px">'+esc(n.created_by||'Nhân sự')+' · '+fmtDateTime(n.created_at)+'</span></div>';
     }).join('')
    :'<div class="empty-box">Chưa có ghi chú nội bộ nào.</div>')
  +(canUpdate
    ?'<form id="cud-note-form" style="margin-top:14px"><div class="f-field"><label for="cud-note">Thêm ghi chú</label>'
     +'<textarea class="input" id="cud-note" rows="2" maxlength="2000" placeholder="Ghi chú chỉ nhân sự nhìn thấy…"></textarea></div>'
     +'<div style="display:flex;justify-content:flex-end;margin-top:10px"><button type="submit" class="btn btn-primary btn-sm">Thêm ghi chú</button></div></form>'
    :'')
  +'</section>';
 c.innerHTML=html;
 bindCustomerDetail();
}
function bindCustomerDetail(){
 var cu=cus.detail;
 $('cud-back').addEventListener('click',function(){cus.view='list';cus.editing=false;renderCustomers();loadCustomers();});
 var edit=$('cud-edit');
 if(edit)edit.addEventListener('click',function(){cus.editing=!cus.editing;renderCustomerDetail();});
 var form=$('cud-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   var body={name:$('cuf-name').value.trim(),email:$('cuf-email').value.trim(),
     phone:$('cuf-phone').value.trim()||null,first_name:$('cuf-first').value.trim()||null,
     last_name:$('cuf-last').value.trim()||null,date_of_birth:$('cuf-dob').value||null,
     gender:$('cuf-gender').value||null};
   if(!body.name||!body.email){toast('Vui lòng nhập họ tên và email.',true);return;}
   cusAction('/admin/customers/'+cu.id,'PATCH',body,'Đã cập nhật thông tin khách hàng.');
 });
 var lock=$('cud-lock');
 if(lock)lock.addEventListener('click',function(){
   openConfirm('Khóa tài khoản khách hàng?','Khách “'+cu.name+'” sẽ không đăng nhập được và mọi phiên đăng nhập hiện tại bị thu hồi ngay.',
     'Khóa tài khoản',function(){
       cusAction('/admin/customers/'+cu.id+'/lock','POST',null,'Đã khóa tài khoản khách hàng.');
     },true);
 });
 var unlock=$('cud-unlock');
 if(unlock)unlock.addEventListener('click',function(){
   cusAction('/admin/customers/'+cu.id+'/unlock','POST',null,'Đã mở khóa tài khoản khách hàng.');
 });
 var reset=$('cud-reset');
 if(reset)reset.addEventListener('click',function(){
   openConfirm('Gửi liên kết đặt lại mật khẩu?','Liên kết sẽ được gửi tới email '+cu.email+' qua hệ thống đặt lại mật khẩu hiện có. Môi trường phát triển dùng MAIL_MAILER=log nên email chỉ ghi vào log, chưa gửi thật.',
     'Gửi liên kết',function(){
       cusAction('/admin/customers/'+cu.id+'/password-reset','POST',null,
         'Đã yêu cầu gửi liên kết đặt lại mật khẩu (dev: ghi log, chưa gửi thật).',
         function(){renderCustomerDetail();});
     },false);
 });
 var del=$('cud-delete');
 if(del)del.addEventListener('click',function(){
   openConfirm('Xóa khách hàng?','Xóa mềm tài khoản “'+cu.name+'” và thu hồi mọi phiên đăng nhập. Hệ thống sẽ chặn nếu khách còn đơn đang xử lý. Có thể khôi phục sau.',
     'Xóa khách hàng',function(){
       cusAction('/admin/customers/'+cu.id,'DELETE',null,'Đã xóa mềm tài khoản khách hàng.',function(){
         cus.view='list';cus.detail=null;renderCustomers();loadCustomers();
       });
     },true);
 });
 var restore=$('cud-restore');
 if(restore)restore.addEventListener('click',function(){
   cusAction('/admin/customers/'+cu.id+'/restore','POST',null,'Đã khôi phục tài khoản khách hàng.');
 });
 var noteForm=$('cud-note-form');
 if(noteForm)noteForm.addEventListener('submit',function(e){
   e.preventDefault();
   var note=$('cud-note').value.trim();
   if(!note){toast('Vui lòng nhập nội dung ghi chú.',true);return;}
   cusAction('/admin/customers/'+cu.id+'/notes','POST',{note:note},'Đã thêm ghi chú nội bộ.',function(){
     openCustomerDetail(cu.id);
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-cu-order]'),function(b){
   b.addEventListener('click',function(){
     ord.view='detail';go('orders');openOrderDetail(parseInt(b.getAttribute('data-cu-order'),10));
   });
 });
}

/* ----- Nhân viên & RBAC (Giai đoạn 8) ----- */
function isSuperAdmin(){return (state.user&&state.user.roles||[]).indexOf('Super Admin')>-1;}
var stf={view:'list',page:1,per:20,keyword:'',status:'',role_id:'',trashed:'',sort:'newest',
 items:[],meta:null,counts:{},roles:[],loading:false,error:null,detail:null,detailLoading:false,form:null,saving:false};
function stfQuery(){
 var q=new URLSearchParams();
 q.set('page',stf.page);q.set('per_page',stf.per);q.set('sort',stf.sort);
 if(stf.keyword)q.set('keyword',stf.keyword);
 if(stf.status)q.set('status',stf.status);
 if(stf.role_id)q.set('role_id',stf.role_id);
 if(stf.trashed)q.set('trashed',stf.trashed);
 return q.toString();
}
function loadStaffRoles(cb){
 if(stf.roles.length){if(cb)cb();return;}
 api('/admin/roles').then(function(res){
   if(res.status===200)stf.roles=res.body.data||[];
   if(cb)cb();
 }).catch(function(){if(cb)cb();});
}
function loadStaff(){
 stf.loading=true;stf.error=null;renderStaff();
 api('/admin/staff?'+stfQuery()).then(function(res){
   stf.loading=false;
   if(handle401(res))return;
   if(res.status===200){stf.items=res.body.data||[];stf.meta=res.body.meta||null;
     stf.counts=(res.body.meta&&res.body.meta.status_counts)||{};}
   else stf.error=firstError(res)||'Không tải được danh sách nhân viên.';
   if(state.route==='staff'&&stf.view==='list')renderStaff();
 }).catch(function(){stf.loading=false;stf.error='Không kết nối được máy chủ.';
   if(state.route==='staff'&&stf.view==='list')renderStaff();});
 loadStaffRoles(function(){if(state.route==='staff'&&stf.view==='list')renderStaff();});
}
function stfStatusPill(u){
 if(u.deleted_at)return '<span class="pill bad">Đã xóa</span>';
 return u.status==='active'?'<span class="pill ok">Đang hoạt động</span>':'<span class="pill warn">Đã khóa</span>';
}
function renderStaff(){
 if(stf.view==='detail'){renderStaffDetail();return;}
 if(stf.form){renderStaffForm();return;}
 var item=ALL_ITEMS.filter(function(i){return i.id==='staff';})[0],c=$('content');
 var html=pageHead(item,'Tài khoản nhân sự nội bộ và vai trò của họ. Khách hàng được quản trị ở mục Khách hàng. Đổi vai trò hoặc khóa tài khoản sẽ thu hồi mọi phiên đăng nhập của nhân viên.');
 html+=tabsHTML('data-stf-tab',stf.status,stf.counts,
   {active:['Đang hoạt động'],inactive:['Đã khóa']},'Tất cả');
 html+='<div class="toolbar">'
  +'<input type="search" id="st-kw" class="input" placeholder="Tìm tên, email, số điện thoại…" value="'+esc(stf.keyword)+'" aria-label="Tìm nhân viên">'
  +'<select id="st-role" class="input" aria-label="Lọc vai trò">'
  +optionsHTML(stf.roles.filter(function(r){return r.name!=='Customer';}).map(function(r){return [r.id,r.name];}),stf.role_id,'Mọi vai trò')+'</select>'
  +'<select id="st-trashed" class="input" aria-label="Lọc đã xóa"><option value="">Chưa xóa</option>'
  +'<option value="only"'+(stf.trashed==='only'?' selected':'')+'>Đã xóa</option>'
  +'<option value="with"'+(stf.trashed==='with'?' selected':'')+'>Tất cả</option></select>'
  +'<select id="st-sort" class="input" aria-label="Sắp xếp">'
  +optionsHTML([['newest','Tạo mới nhất'],['oldest','Tạo cũ nhất'],['name_asc','Tên A–Z'],
    ['last_login_desc','Đăng nhập gần nhất']],stf.sort,'Sắp xếp').replace('<option value="">Sắp xếp</option>','')
  +'</select><span class="spacer"></span>'
  +'<button type="button" class="btn btn-primary btn-sm" id="st-add">Thêm nhân viên</button></div>';
 if(stf.loading&&!stf.items.length)html+=skeletonPanel();
 else if(stf.error&&!stf.items.length)html+=errorPanel(stf.error,'st-retry');
 else if(!stf.items.length)html+='<div class="panel"><div class="empty-box">Không có nhân viên nào khớp bộ lọc hiện tại.</div></div>';
 else{
   if(stf.error)html+='<div class="alert alert-error show">'+esc(stf.error)+'</div>';
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:1040px"><thead><tr>'
    +'<th>Nhân viên</th><th>Vai trò</th><th>Trạng thái</th><th>Đăng nhập gần nhất</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>'
    +stf.items.map(function(u){
      return '<tr><td><div style="display:flex;gap:10px;align-items:center">'
       +(u.avatar_path?'<img src="'+esc(u.avatar_path)+'" alt="" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex:none">'
         :'<span class="avatar" aria-hidden="true">'+esc(cusInitials(u.name))+'</span>')
       +'<div><b>'+esc(u.name)+'</b>'+(state.user&&u.id===state.user.id?' <span class="pill mut">Bạn</span>':'')
       +'<br><span style="color:var(--muted);font-size:12px">'
       +esc(u.email||'')+(u.phone?' · '+esc(u.phone):'')+'</span></div></div></td>'
       +'<td><span class="chips">'+(u.roles||[]).map(function(r){return '<span class="chip">'+esc(r.name)+'</span>';}).join('')+'</span></td>'
       +'<td>'+stfStatusPill(u)+'</td>'
       +'<td>'+(u.last_login_at?fmtDateTime(u.last_login_at):'Chưa đăng nhập Admin')+'</td>'
       +'<td>'+fmtDate(u.created_at)+'</td>'
       +'<td><div class="row-actions"><button type="button" class="icon-act" data-st-view="'+u.id+'">Chi tiết</button></div></td></tr>';
    }).join('')+'</tbody></table></div></div>'
    +pagerHTML('st',stf.meta,stf.per,'nhân viên');
 }
 c.innerHTML=html;
 bindTabs('data-stf-tab',function(v){stf.status=v;stf.page=1;loadStaff();});
 debounceInput('st-kw',function(v){stf.keyword=v;stf.page=1;loadStaff();});
 selectBind('st-role',function(v){stf.role_id=v;stf.page=1;loadStaff();});
 selectBind('st-trashed',function(v){stf.trashed=v;stf.page=1;loadStaff();});
 selectBind('st-sort',function(v){stf.sort=v;stf.page=1;loadStaff();});
 var retry=$('st-retry');if(retry)retry.addEventListener('click',loadStaff);
 var add=$('st-add');
 if(add)add.addEventListener('click',function(){
   loadStaffRoles(function(){stf.form={mode:'create',data:{},roleIds:[],errors:{}};renderStaff();});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-st-view]'),function(b){
   b.addEventListener('click',function(){openStaffDetail(parseInt(b.getAttribute('data-st-view'),10));});
 });
 bindPager('st',stf,loadStaff);
}
function openStaffDetail(id){
 stf.view='detail';stf.detail=null;stf.detailLoading=true;stf.error=null;stf.form=null;
 renderStaffDetail();
 api('/admin/staff/'+id).then(function(res){
   stf.detailLoading=false;
   if(handle401(res))return;
   if(res.status===200)stf.detail=res.body.data;
   else stf.error=firstError(res)||'Không tải được chi tiết nhân viên.';
   if(state.route==='staff'&&stf.view==='detail')renderStaffDetail();
 }).catch(function(){stf.detailLoading=false;stf.error='Không kết nối được máy chủ.';
   if(state.route==='staff'&&stf.view==='detail')renderStaffDetail();});
}
function stfAction(path,method,body,successMsg,after){
 if(stf.saving){toast('Đang xử lý thao tác trước, vui lòng chờ giây lát.',true);return;}
 stf.saving=true;
 api(path,{method:method,body:body}).then(function(res){
   stf.saving=false;
   if(handle401(res))return;
   if(res.status===200||res.status===201){
     toast(successMsg);
     if(after)after(res);
     else if(res.body.data&&res.body.data.id){stf.detail=res.body.data;stf.view='detail';renderStaffDetail();}
   }else toast(firstError(res)||'Thao tác thất bại.',true);
 }).catch(function(){stf.saving=false;toast('Không kết nối được máy chủ.',true);});
}
function renderStaffDetail(){
 var c=$('content');
 if(stf.detailLoading||!stf.detail){
   c.innerHTML=pageHead({group:'Quản lý',label:'Chi tiết nhân viên'},'Đang tải…')
    +(stf.error?errorPanel(stf.error,'std-retry'):skeletonPanel());
   var r=$('std-retry');if(r)r.addEventListener('click',function(){stf.view='list';renderStaff();loadStaff();});
   return;
 }
 var u=stf.detail,self=state.user&&u.id===state.user.id;
 var targetSA=(u.roles||[]).some(function(r){return r.name==='Super Admin';});
 var canManage=!targetSA||isSuperAdmin();
 var html=pageHead({group:'Quản lý',label:'Chi tiết nhân viên'},
   'Thông tin, vai trò và quyền hiệu lực của nhân viên.')
  +'<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="std-back">← Danh sách nhân viên</button>'
  +'<span class="spacer"></span>'+stfStatusPill(u)+'</div>';
 if(canManage&&!u.deleted_at){
   html+='<div class="toolbar">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="std-edit">Chỉnh sửa</button>'
    +(u.status==='active'
      ?(self?'':'<button type="button" class="btn btn-ghost btn-sm" id="std-lock">Khóa tài khoản</button>')
       +'<button type="button" class="btn btn-ghost btn-sm" id="std-reset">Gửi liên kết đặt lại mật khẩu</button>'
      :'<button type="button" class="btn btn-ghost btn-sm" id="std-unlock">Mở khóa tài khoản</button>')
    +(self?'':'<button type="button" class="btn btn-ghost btn-sm" id="std-delete" style="color:var(--danger)">Xóa nhân viên</button>')
    +'</div>';
 }else if(canManage&&u.deleted_at){
   html+='<div class="toolbar"><button type="button" class="btn btn-ghost btn-sm" id="std-restore">Khôi phục nhân viên</button></div>';
 }else if(targetSA){
   html+='<div class="alert alert-error show">Chỉ Super Admin mới có thể sửa, khóa hoặc xóa tài khoản Super Admin.</div>';
 }
 html+='<section class="panel"><div class="panel-head"><h2>'+esc(u.name)+'</h2></div><dl class="kv">'
  +'<dt>Email</dt><dd>'+esc(u.email||'—')+(u.email_verified?' (đã xác minh)':' (chưa xác minh)')+'</dd>'
  +'<dt>Số điện thoại</dt><dd>'+esc(u.phone||'—')+'</dd>'
  +'<dt>Vai trò</dt><dd><span class="chips">'+(u.roles||[]).map(function(r){return '<span class="chip">'+esc(r.name)+'</span>';}).join('')+'</span></dd>'
  +'<dt>Đăng nhập gần nhất</dt><dd>'+(u.last_login_at?fmtDateTime(u.last_login_at):'Chưa đăng nhập Admin')+'</dd>'
  +'<dt>Ngày tạo</dt><dd>'+fmtDateTime(u.created_at)+'</dd>'
  +'<dt>Quyền hiệu lực</dt><dd><span class="chips">'+(u.permissions||[]).map(function(p){return '<span class="chip">'+esc(p)+'</span>';}).join('')+'</span></dd>'
  +'</dl></section>';
 c.innerHTML=html;
 $('std-back').addEventListener('click',function(){stf.view='list';stf.detail=null;renderStaff();loadStaff();});
 var edit=$('std-edit');
 if(edit)edit.addEventListener('click',function(){
   loadStaffRoles(function(){
     stf.form={mode:'edit',id:u.id,data:u,roleIds:(u.roles||[]).map(function(r){return r.id;}),errors:{}};
     renderStaff();
   });
 });
 var lock=$('std-lock');
 if(lock)lock.addEventListener('click',function(){
   openConfirm('Khóa tài khoản nhân viên?','Nhân viên sẽ không đăng nhập được và mọi phiên hiện tại bị thu hồi ngay.','Khóa tài khoản',function(){
     stfAction('/admin/staff/'+u.id+'/lock','POST',null,'Đã khóa tài khoản nhân viên.');
   },true);
 });
 var unlock=$('std-unlock');
 if(unlock)unlock.addEventListener('click',function(){
   stfAction('/admin/staff/'+u.id+'/unlock','POST',null,'Đã mở khóa tài khoản nhân viên.');
 });
 var reset=$('std-reset');
 if(reset)reset.addEventListener('click',function(){
   openConfirm('Gửi liên kết đặt lại mật khẩu?','Liên kết sẽ gửi tới email của nhân viên. Môi trường phát triển chỉ ghi email vào log, chưa gửi thật.','Gửi liên kết',function(){
     stfAction('/admin/staff/'+u.id+'/password-reset','POST',null,'Đã yêu cầu gửi liên kết đặt lại mật khẩu.',function(){});
   });
 });
 var del=$('std-delete');
 if(del)del.addEventListener('click',function(){
   openConfirm('Xóa nhân viên?','Tài khoản bị xóa mềm, mọi phiên đăng nhập bị thu hồi. Có thể khôi phục sau.','Xóa nhân viên',function(){
     stfAction('/admin/staff/'+u.id,'DELETE',null,'Đã xóa nhân viên.',function(){
       stf.view='list';stf.detail=null;renderStaff();loadStaff();
     });
   },true);
 });
 var restore=$('std-restore');
 if(restore)restore.addEventListener('click',function(){
   stfAction('/admin/staff/'+u.id+'/restore','POST',null,'Đã khôi phục nhân viên.');
 });
}
function renderStaffForm(){
 var f=stf.form,d=f.data||{},isCreate=f.mode==='create';
 var self=!isCreate&&state.user&&f.id===state.user.id;
 var item=ALL_ITEMS.filter(function(i){return i.id==='staff';})[0],c=$('content');
 function err(name){return f.errors[name]&&f.errors[name][0]?'<div class="err">'+esc(f.errors[name][0])+'</div>':'';}
 var roleChecks=stf.roles.filter(function(r){return r.name!=='Customer';}).map(function(r){
   var disabled=self||(r.name==='Super Admin'&&!isSuperAdmin());
   return '<label><input type="checkbox" data-st-role="'+r.id+'"'
    +(f.roleIds.indexOf(r.id)>-1?' checked':'')+(disabled?' disabled':'')+'> '+esc(r.name)+'</label>';
 }).join('');
 var html=pageHead({group:'Quản lý',label:isCreate?'Thêm nhân viên':'Chỉnh sửa nhân viên'},
   isCreate?'Tạo tài khoản nhân sự với mật khẩu tạm, hoặc gửi liên kết để nhân viên tự đặt mật khẩu.'
           :'Cập nhật thông tin và vai trò. Đổi vai trò sẽ thu hồi mọi phiên đăng nhập của nhân viên.')
  +'<form id="st-form" novalidate><section class="panel"><div class="form-grid">'
  +'<div class="f-field"><label for="st-name">Họ tên *</label><input class="input" id="st-name" value="'+esc(d.name||'')+'">'+err('name')+'</div>'
  +'<div class="f-field"><label for="st-email">Email *</label><input class="input" id="st-email" type="email" value="'+esc(d.email||'')+'">'+err('email')+'</div>'
  +'<div class="f-field"><label for="st-phone">Số điện thoại</label><input class="input" id="st-phone" value="'+esc(d.phone||'')+'" placeholder="09xxxxxxxx">'+err('phone')+'</div>'
  +(isCreate
    ?'<div class="f-field"><label for="st-password">Mật khẩu tạm</label><input class="input" id="st-password" type="password" autocomplete="new-password" placeholder="Ít nhất 8 ký tự, gồm chữ và số">'+err('password')+'</div>'
     +'<div class="f-field"><label for="st-password2">Xác nhận mật khẩu tạm</label><input class="input" id="st-password2" type="password" autocomplete="new-password"></div>'
     +'<div class="f-field"><label><input type="checkbox" id="st-send-reset"> Gửi liên kết đặt lại mật khẩu thay cho mật khẩu tạm</label>'
     +'<div class="hint">Môi trường phát triển chỉ ghi email vào log, chưa gửi thật.</div></div>'
    :'')
  +'<div class="f-field full"><label>Vai trò *</label><div class="checks">'+roleChecks+'</div>'
  +(self?'<div class="hint">Bạn không thể tự sửa vai trò của chính mình.</div>':'')
  +(!isSuperAdmin()?'<div class="hint">Chỉ Super Admin mới cấp được vai trò Super Admin; bạn chỉ gán được vai trò có quyền không vượt quyền của mình.</div>':'')
  +err('role_ids')+'</div>'
  +'</div><div class="toolbar" style="margin-top:18px">'
  +'<button type="submit" class="btn btn-primary btn-sm" id="st-save">'+(isCreate?'Tạo nhân viên':'Lưu thay đổi')+'</button>'
  +'<button type="button" class="btn btn-ghost btn-sm" id="st-cancel">Hủy</button></div>'
  +'</section></form>';
 c.innerHTML=html;
 $('st-cancel').addEventListener('click',function(){
   stf.form=null;
   if(stf.detail){stf.view='detail';renderStaffDetail();}else{stf.view='list';renderStaff();}
 });
 $('st-form').addEventListener('submit',function(e){
   e.preventDefault();
   if(stf.saving)return;
   var roleIds=Array.prototype.map.call(
     document.querySelectorAll('[data-st-role]:checked'),
     function(x){return parseInt(x.getAttribute('data-st-role'),10);});
   var body={name:$('st-name').value.trim(),email:$('st-email').value.trim(),
     phone:$('st-phone').value.trim()||null,role_ids:roleIds};
   if(isCreate){
     var pw=$('st-password').value;
     if(pw){body.password=pw;body.password_confirmation=$('st-password2').value;}
     body.send_reset=$('st-send-reset').checked;
   }
   stf.saving=true;var btn=$('st-save');btn.disabled=true;btn.textContent='Đang lưu…';
   api(isCreate?'/admin/staff':'/admin/staff/'+f.id,{method:isCreate?'POST':'PATCH',body:body}).then(function(res){
     stf.saving=false;
     if(handle401(res))return;
     if(res.status===200||res.status===201){
       toast(isCreate?'Đã tạo nhân viên.':'Đã cập nhật nhân viên.');
       stf.form=null;stf.detail=res.body.data;stf.view='detail';renderStaffDetail();
     }else{
       f.errors=(res.body&&res.body.errors)||{};
       f.data={name:body.name,email:body.email,phone:body.phone};f.roleIds=roleIds;
       toast(firstError(res)||'Lưu thất bại.',true);
       renderStaffForm();
     }
   }).catch(function(){stf.saving=false;btn.disabled=false;toast('Không kết nối được máy chủ.',true);});
 });
}

/* ----- Vai trò ----- */
var rol={items:[],perms:[],loading:false,error:null,form:null,saving:false};
function loadRoles(){
 rol.loading=true;rol.error=null;renderRoles();
 api('/admin/roles').then(function(res){
   rol.loading=false;
   if(handle401(res))return;
   if(res.status===200){rol.items=res.body.data||[];stf.roles=rol.items;}
   else rol.error=firstError(res)||'Không tải được danh sách vai trò.';
   if(state.route==='roles')renderRoles();
 }).catch(function(){rol.loading=false;rol.error='Không kết nối được máy chủ.';
   if(state.route==='roles')renderRoles();});
}
function renderRoles(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='roles';})[0],c=$('content');
 var html=pageHead(item,'Vai trò hệ thống và vai trò tùy chỉnh. Vai trò hệ thống không xóa hoặc đổi tên; Super Admin và Customer bất biến. Gán quyền chi tiết ở mục Phân quyền.');
 html+='<div class="toolbar"><span class="spacer"></span>'
  +'<button type="button" class="btn btn-primary btn-sm" id="ro-add">Thêm vai trò</button></div>';
 if(rol.form){
   var f=rol.form;
   html+='<form id="ro-form" novalidate><section class="panel"><div class="form-grid">'
    +'<div class="f-field"><label for="ro-name">Tên vai trò *</label><input class="input" id="ro-name" value="'+esc(f.name||'')+'"'
    +(f.system?' disabled':'')+'>'+(f.system?'<div class="hint">Không đổi tên vai trò hệ thống.</div>':'')+'</div>'
    +'<div class="f-field"><label for="ro-desc">Mô tả</label><input class="input" id="ro-desc" value="'+esc(f.description||'')+'"></div>'
    +'</div><div class="toolbar" style="margin-top:16px">'
    +'<button type="submit" class="btn btn-primary btn-sm">'+(f.id?'Lưu vai trò':'Tạo vai trò')+'</button>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="ro-cancel">Hủy</button></div></section></form>';
 }
 if(rol.loading&&!rol.items.length)html+=skeletonPanel();
 else if(rol.error&&!rol.items.length)html+=errorPanel(rol.error,'ro-retry');
 else if(!rol.items.length)html+='<div class="panel"><div class="empty-box">Chưa có vai trò nào.</div></div>';
 else{
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:860px"><thead><tr>'
    +'<th>Vai trò</th><th>Mô tả</th><th class="num">Nhân viên</th><th class="num">Số quyền</th><th>Thao tác</th></tr></thead><tbody>'
    +rol.items.map(function(r){
      return '<tr><td><b>'+esc(r.name)+'</b> '
       +(r.is_immutable?'<span class="pill mut">Bất biến</span>':r.is_system?'<span class="pill mut">Hệ thống</span>':'<span class="pill ok">Tùy chỉnh</span>')
       +'</td><td>'+esc(r.description||'—')+'</td>'
       +'<td class="num">'+fmtNum(r.users_count)+'</td><td class="num">'+fmtNum(r.permissions_count)+'</td>'
       +'<td><div class="row-actions">'
       +(r.is_immutable?'':'<button type="button" class="icon-act" data-ro-edit="'+r.id+'">Sửa</button>'
         +'<button type="button" class="icon-act" data-ro-perm="'+r.id+'">Phân quyền</button>')
       +(!r.is_system?'<button type="button" class="icon-act danger" data-ro-del="'+r.id+'">Xóa</button>':'')
       +'</div></td></tr>';
    }).join('')+'</tbody></table></div></div>';
 }
 c.innerHTML=html;
 var retry=$('ro-retry');if(retry)retry.addEventListener('click',loadRoles);
 $('ro-add').addEventListener('click',function(){rol.form={id:null,name:'',description:'',system:false};renderRoles();});
 var cancel=$('ro-cancel');
 if(cancel)cancel.addEventListener('click',function(){rol.form=null;renderRoles();});
 var form=$('ro-form');
 if(form)form.addEventListener('submit',function(e){
   e.preventDefault();
   if(rol.saving)return;
   var body={description:$('ro-desc').value.trim()||null};
   if(!rol.form.system)body.name=$('ro-name').value.trim();
   rol.saving=true;
   api(rol.form.id?'/admin/roles/'+rol.form.id:'/admin/roles',
     {method:rol.form.id?'PATCH':'POST',body:body}).then(function(res){
     rol.saving=false;
     if(handle401(res))return;
     if(res.status===200||res.status===201){toast('Đã lưu vai trò.');rol.form=null;loadRoles();}
     else toast(firstError(res)||'Lưu vai trò thất bại.',true);
   }).catch(function(){rol.saving=false;toast('Không kết nối được máy chủ.',true);});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-ro-edit]'),function(b){
   b.addEventListener('click',function(){
     var r=rol.items.filter(function(x){return x.id===parseInt(b.getAttribute('data-ro-edit'),10);})[0];
     if(r){rol.form={id:r.id,name:r.name,description:r.description||'',system:r.is_system};renderRoles();}
   });
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-ro-perm]'),function(b){
   b.addEventListener('click',function(){prm.focusRole=parseInt(b.getAttribute('data-ro-perm'),10);go('permissions');});
 });
 Array.prototype.forEach.call(document.querySelectorAll('[data-ro-del]'),function(b){
   b.addEventListener('click',function(){
     var id=parseInt(b.getAttribute('data-ro-del'),10);
     var r=rol.items.filter(function(x){return x.id===id;})[0];
     openConfirm('Xóa vai trò?','Vai trò “'+(r?r.name:'')+'” sẽ bị xóa. Chỉ xóa được khi không còn nhân viên thuộc vai trò.','Xóa vai trò',function(){
       api('/admin/roles/'+id,{method:'DELETE'}).then(function(res){
         if(handle401(res))return;
         if(res.status===200){toast('Đã xóa vai trò.');loadRoles();}
         else toast(firstError(res)||'Xóa vai trò thất bại.',true);
       }).catch(function(){toast('Không kết nối được máy chủ.',true);});
     },true);
   });
 });
}

/* ----- Ma trận phân quyền ----- */
var PERM_GROUPS={dashboard:'Tổng quan',products:'Sản phẩm',categories:'Danh mục',brands:'Thương hiệu',
 collections:'Bộ sưu tập',colors:'Màu sắc',sizes:'Kích thước',orders:'Đơn hàng',inventory:'Tồn kho',
 customers:'Khách hàng',payments:'Thanh toán',shipping:'Vận chuyển',coupons:'Mã giảm giá',
 reviews:'Đánh giá',content:'Nội dung',reports:'Báo cáo',users:'Nhân viên',roles:'Vai trò',settings:'Cài đặt'};
var prm={roles:[],perms:[],original:{},checked:{},loading:false,error:null,saving:false,focusRole:null};
function loadMatrix(){
 prm.loading=true;prm.error=null;renderMatrix();
 Promise.all([api('/admin/roles'),api('/admin/permissions')]).then(function(rs){
   prm.loading=false;
   if(handle401(rs[0]))return;
   if(rs[0].status===200&&rs[1].status===200){
     prm.roles=rs[0].body.data||[];prm.perms=rs[1].body.data||[];
     prm.original={};prm.checked={};
     prm.roles.forEach(function(r){
       prm.original[r.id]=(r.permission_ids||[]).slice();
       prm.checked[r.id]=(r.permission_ids||[]).slice();
     });
   }else prm.error=firstError(rs[0])||firstError(rs[1])||'Không tải được ma trận phân quyền.';
   if(state.route==='permissions')renderMatrix();
 }).catch(function(){prm.loading=false;prm.error='Không kết nối được máy chủ.';
   if(state.route==='permissions')renderMatrix();});
}
function prmChangedRoles(){
 return prm.roles.filter(function(r){
   if(r.is_immutable)return false;
   var a=(prm.original[r.id]||[]).slice().sort(function(x,y){return x-y;}).join(',');
   var b=(prm.checked[r.id]||[]).slice().sort(function(x,y){return x-y;}).join(',');
   return a!==b;
 });
}
function renderMatrix(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='permissions';})[0],c=$('content');
 var html=pageHead(item,'Ma trận quyền theo nhóm × vai trò. Super Admin có mọi quyền và Customer không có quyền quản trị — hai cột này bất biến. Lưu thay đổi sẽ thu hồi phiên đăng nhập của nhân viên thuộc vai trò đã sửa.');
 var changed=prmChangedRoles();
 html+='<div class="toolbar"><span>'+(changed.length
   ?'Có thay đổi chưa lưu ở vai trò: <b>'+changed.map(function(r){return esc(r.name);}).join(', ')+'</b>'
   :'Chưa có thay đổi nào.')+'</span><span class="spacer"></span>'
  +'<button type="button" class="btn btn-ghost btn-sm" id="pm-reset"'+(changed.length?'':' disabled')+'>Hoàn tác</button>'
  +'<button type="button" class="btn btn-primary btn-sm" id="pm-save"'+(changed.length&&!prm.saving?'':' disabled')+'>'
  +(prm.saving?'Đang lưu…':'Lưu phân quyền')+'</button></div>';
 if(prm.loading&&!prm.roles.length)html+=skeletonPanel();
 else if(prm.error&&!prm.roles.length)html+=errorPanel(prm.error,'pm-retry');
 else{
   var groups={};
   prm.perms.forEach(function(p){(groups[p.group]=groups[p.group]||[]).push(p);});
   html+='<div class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl" style="min-width:980px"><thead><tr><th>Quyền</th>'
    +prm.roles.map(function(r){
      return '<th style="text-align:center'+(prm.focusRole===r.id?';background:var(--ivory)':'')+'">'+esc(r.name)
       +(r.is_immutable?'<br><span style="text-transform:none;letter-spacing:0">bất biến</span>':'')+'</th>';
    }).join('')+'</tr></thead><tbody>';
   Object.keys(groups).forEach(function(g){
     html+='<tr><td colspan="'+(prm.roles.length+1)+'" style="background:var(--ivory);font-weight:700">'
      +esc(PERM_GROUPS[g]||g)+'</td></tr>';
     groups[g].forEach(function(p){
       html+='<tr><td><code>'+esc(p.name)+'</code></td>'
        +prm.roles.map(function(r){
          var checked=(prm.checked[r.id]||[]).indexOf(p.id)>-1;
          return '<td style="text-align:center"><input type="checkbox" data-pm-role="'+r.id+'" data-pm-perm="'+p.id+'"'
           +(checked?' checked':'')+(r.is_immutable?' disabled':'')
           +' aria-label="'+esc(p.name)+' cho vai trò '+esc(r.name)+'"></td>';
        }).join('')+'</tr>';
     });
   });
   html+='</tbody></table></div></div>';
 }
 c.innerHTML=html;
 var retry=$('pm-retry');if(retry)retry.addEventListener('click',loadMatrix);
 Array.prototype.forEach.call(document.querySelectorAll('[data-pm-role]'),function(box){
   box.addEventListener('change',function(){
     var rid=parseInt(box.getAttribute('data-pm-role'),10);
     var pid=parseInt(box.getAttribute('data-pm-perm'),10);
     var set=prm.checked[rid]||(prm.checked[rid]=[]);
     if(box.checked){if(set.indexOf(pid)<0)set.push(pid);}
     else prm.checked[rid]=set.filter(function(x){return x!==pid;});
     renderMatrix();
   });
 });
 var reset=$('pm-reset');
 if(reset)reset.addEventListener('click',function(){
   prm.roles.forEach(function(r){prm.checked[r.id]=(prm.original[r.id]||[]).slice();});
   renderMatrix();
 });
 var save=$('pm-save');
 if(save)save.addEventListener('click',function(){
   var roles=prmChangedRoles();
   if(!roles.length)return;
   openConfirm('Lưu phân quyền?','Quyền của vai trò '+roles.map(function(r){return r.name;}).join(', ')
     +' sẽ thay đổi ngay và phiên đăng nhập của nhân viên thuộc các vai trò này bị thu hồi.','Lưu phân quyền',function(){
     prm.saving=true;renderMatrix();
     var chain=Promise.resolve(),failed=null;
     roles.forEach(function(r){
       chain=chain.then(function(){
         if(failed)return;
         return api('/admin/roles/'+r.id+'/permissions',
           {method:'PUT',body:{permission_ids:prm.checked[r.id]||[]}}).then(function(res){
           if(handle401(res)){failed='401';return;}
           if(res.status!==200)failed=firstError(res)||('Không lưu được vai trò '+r.name+'.');
         });
       });
     });
     chain.then(function(){
       prm.saving=false;
       if(failed==='401')return;
       if(failed)toast(failed,true);
       else toast('Đã lưu phân quyền.');
       loadMatrix();
     }).catch(function(){prm.saving=false;toast('Không kết nối được máy chủ.',true);renderMatrix();});
   });
 });
}

/* ----- Tài khoản (tổng quan nhân sự) ----- */
var acc={loading:false,error:null,staffMeta:null,counts:{},roles:[]};
function loadAccounts(){
 acc.loading=true;acc.error=null;renderAccounts();
 Promise.all([api('/admin/staff?per_page=1'),api('/admin/roles')]).then(function(rs){
   acc.loading=false;
   if(handle401(rs[0]))return;
   if(rs[0].status===200&&rs[1].status===200){
     acc.staffMeta=rs[0].body.meta||{};acc.counts=acc.staffMeta.status_counts||{};
     acc.roles=rs[1].body.data||[];
   }else acc.error=firstError(rs[0])||firstError(rs[1])||'Không tải được tổng quan tài khoản.';
   if(state.route==='accounts')renderAccounts();
 }).catch(function(){acc.loading=false;acc.error='Không kết nối được máy chủ.';
   if(state.route==='accounts')renderAccounts();});
}
function renderAccounts(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='accounts';})[0],c=$('content');
 var html=pageHead(item,'Tổng quan tài khoản nhân sự, vai trò và phân quyền trong khu vực quản trị.');
 if(acc.loading&&!acc.roles.length)html+=skeletonPanel();
 else if(acc.error&&!acc.roles.length)html+=errorPanel(acc.error,'ac-retry');
 else{
   var totalPerms=0;acc.roles.forEach(function(r){totalPerms=Math.max(totalPerms,r.permissions_count||0);});
   html+='<div class="stat-grid">'
    +statCard('Tổng nhân viên',fmtNum(acc.staffMeta?acc.staffMeta.total:0),
      'Đang hoạt động: '+fmtNum(acc.counts.active||0)+' · Đã khóa: '+fmtNum(acc.counts.inactive||0))
    +statCard('Vai trò',fmtNum(acc.roles.length),'Gồm vai trò hệ thống và tùy chỉnh')
    +statCard('Quyền tối đa một vai trò',fmtNum(totalPerms),'Super Admin có mọi quyền hệ thống')
    +'</div>'
    +'<section class="panel"><div class="panel-head"><h2>Nhân viên theo vai trò</h2><span class="spacer"></span>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="ac-staff">Quản lý nhân viên</button>'
    +(can('roles.manage')?'<button type="button" class="btn btn-ghost btn-sm" id="ac-roles">Vai trò</button>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="ac-perms">Phân quyền</button>':'')
    +'</div><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Vai trò</th>'
    +'<th class="num">Nhân viên</th><th class="num">Số quyền</th></tr></thead><tbody>'
    +acc.roles.map(function(r){
      return '<tr><td><b>'+esc(r.name)+'</b></td><td class="num">'+fmtNum(r.users_count)
       +'</td><td class="num">'+fmtNum(r.permissions_count)+'</td></tr>';
    }).join('')+'</tbody></table></div></section>';
 }
 c.innerHTML=html;
 var retry=$('ac-retry');if(retry)retry.addEventListener('click',loadAccounts);
 var bs=$('ac-staff');if(bs)bs.addEventListener('click',function(){go('staff');});
 var br=$('ac-roles');if(br)br.addEventListener('click',function(){go('roles');});
 var bp=$('ac-perms');if(bp)bp.addEventListener('click',function(){go('permissions');});
}

/* ----- Hồ sơ cá nhân ----- */
var prof={saving:false};
function renderProfile(){
 var item=ALL_ITEMS.filter(function(i){return i.id==='profile';})[0],c=$('content'),u=state.user;
 var avatar=u.profile&&u.profile.avatar_path;
 var html=pageHead(item,'Thông tin tài khoản nhân sự đang đăng nhập. Đổi mật khẩu sẽ đăng xuất mọi phiên khác.')
  +'<section class="panel"><div class="panel-head">'
  +(avatar?'<img src="'+esc(avatar)+'" alt="" style="width:52px;height:52px;border-radius:50%;object-fit:cover">'
    :'<span class="avatar" style="width:52px;height:52px;font-size:18px" aria-hidden="true">'+esc(cusInitials(u.name))+'</span>')
  +'<h2>'+esc(u.name)+'</h2></div><dl class="kv">'
  +'<dt>Email</dt><dd>'+esc(u.email||'—')+'</dd>'
  +'<dt>Trạng thái</dt><dd>'+esc(u.status==='active'?'Đang hoạt động':u.status)+'</dd>'
  +'<dt>Vai trò</dt><dd><span class="chips">'+(u.roles||[]).map(function(r){return '<span class="chip">'+esc(r)+'</span>';}).join('')+'</span></dd>'
  +'<dt>Quyền hiệu lực</dt><dd><span class="chips">'+state.permissions.map(function(p){return '<span class="chip">'+esc(p)+'</span>';}).join('')+'</span></dd>'
  +'</dl></section>'
  +'<form id="pr-form" novalidate><section class="panel" style="margin-top:16px"><div class="panel-head"><h2>Chỉnh sửa hồ sơ</h2></div>'
  +'<div class="form-grid">'
  +'<div class="f-field"><label for="pr-name">Họ tên *</label><input class="input" id="pr-name" value="'+esc(u.name||'')+'"></div>'
  +'<div class="f-field"><label for="pr-phone">Số điện thoại</label><input class="input" id="pr-phone" value="'+esc(u.phone||'')+'" placeholder="09xxxxxxxx"></div>'
  +'<div class="f-field"><label for="pr-avatar">Ảnh đại diện (JPG/PNG/WebP, tối đa 5MB)</label>'
  +'<input class="input" id="pr-avatar" type="file" accept=".jpg,.jpeg,.png,.webp"></div>'
  +'</div><div class="toolbar" style="margin-top:16px">'
  +'<button type="submit" class="btn btn-primary btn-sm" id="pr-save">Lưu hồ sơ</button></div></section></form>'
  +'<form id="pr-pw-form" novalidate><section class="panel" style="margin-top:16px"><div class="panel-head"><h2>Đổi mật khẩu</h2></div>'
  +'<div class="form-grid">'
  +'<div class="f-field"><label for="pr-pw-current">Mật khẩu hiện tại *</label><input class="input" id="pr-pw-current" type="password" autocomplete="current-password"></div>'
  +'<div class="f-field"><label for="pr-pw-new">Mật khẩu mới *</label><input class="input" id="pr-pw-new" type="password" autocomplete="new-password" placeholder="Ít nhất 8 ký tự, gồm chữ và số"></div>'
  +'<div class="f-field"><label for="pr-pw-confirm">Xác nhận mật khẩu mới *</label><input class="input" id="pr-pw-confirm" type="password" autocomplete="new-password"></div>'
  +'</div><div class="toolbar" style="margin-top:16px">'
  +'<button type="submit" class="btn btn-primary btn-sm" id="pr-pw-save">Đổi mật khẩu</button></div></section></form>';
 c.innerHTML=html;
 $('pr-form').addEventListener('submit',function(e){
   e.preventDefault();
   if(prof.saving)return;
   prof.saving=true;var btn=$('pr-save');btn.disabled=true;
   var body={name:$('pr-name').value.trim(),phone:$('pr-phone').value.trim()||null};
   var file=$('pr-avatar').files[0];
   api('/admin/profile',{method:'PATCH',body:body}).then(function(res){
     if(handle401(res)){prof.saving=false;return;}
     if(res.status!==200)throw new Error(firstError(res)||'Lưu hồ sơ thất bại.');
     state.user=res.body.data;state.permissions=state.user.permissions||[];
     if(!file)return null;
     var fd=new FormData();fd.append('avatar',file);
     return fetch('/api/v1/admin/profile/avatar',{method:'POST',
       headers:{'Accept':'application/json','Authorization':'Bearer '+token()},body:fd})
       .then(function(r){return r.json().catch(function(){return {};}).then(function(j){return {status:r.status,body:j};});});
   }).then(function(res){
     prof.saving=false;
     if(res){
       if(res.status===200){state.user=res.body.data;state.permissions=state.user.permissions||[];}
       else{toast(firstError(res)||'Tải ảnh đại diện thất bại.',true);renderProfile();return;}
     }
     toast('Đã cập nhật hồ sơ cá nhân.');
     showLayout();
   }).catch(function(err){
     prof.saving=false;btn.disabled=false;
     toast(err&&err.message?err.message:'Không kết nối được máy chủ.',true);
   });
 });
 $('pr-pw-form').addEventListener('submit',function(e){
   e.preventDefault();
   if(prof.saving)return;
   prof.saving=true;var btn=$('pr-pw-save');btn.disabled=true;
   api('/auth/change-password',{method:'POST',body:{
     current_password:$('pr-pw-current').value,
     new_password:$('pr-pw-new').value,
     new_password_confirmation:$('pr-pw-confirm').value
   }}).then(function(res){
     prof.saving=false;btn.disabled=false;
     if(handle401(res))return;
     if(res.status===200){toast('Đã đổi mật khẩu. Các phiên đăng nhập khác đã bị đăng xuất.');renderProfile();}
     else toast(firstError(res)||'Đổi mật khẩu thất bại.',true);
   }).catch(function(){prof.saving=false;btn.disabled=false;toast('Không kết nối được máy chủ.',true);});
 });
}

/* ---------- System Management (Giai đoạn 9) ---------- */
var ntf={items:[],counts:null,mechanism:'',type:'',unread:false,loading:false,error:null,loaded:false};
var NTYPES={order:'Đơn hàng',payment:'Thanh toán',review:'Đánh giá',stock:'Tồn kho'};
function loadNotifications(cb){
  ntf.loading=true;
  var q=new URLSearchParams();if(ntf.type)q.set('type',ntf.type);if(ntf.unread)q.set('unread_only',1);
  api('/admin/notifications?'+q.toString()).then(function(res){
    ntf.loading=false;
    if(handle401(res))return;
    if(res.status===200){ntf.items=res.body.data.items||[];ntf.counts=res.body.data.counts;ntf.mechanism=res.body.data.mechanism||'';ntf.loaded=true;ntf.error=null;}
    else ntf.error=firstError(res)||'Không tải được thông báo.';
    renderBell();
    if(state.route==='notifications')renderNotifications();
    cb&&cb();
  }).catch(function(){ntf.loading=false;ntf.error='Không kết nối được máy chủ.';renderBell();
    if(state.route==='notifications')renderNotifications();});
}
function renderBell(){
  var dot=document.querySelector('#bell .dot'),menu=$('bell-menu');if(!menu)return;
  var unread=ntf.counts?ntf.counts.unread:0;
  if(dot){dot.style.display=unread?'block':'none';dot.title=unread+' thông báo chưa đọc';}
  var items=ntf.items.slice(0,6);
  menu.innerHTML='<h3>Thông báo'+(unread?' ('+unread+' chưa đọc)':'')+'</h3>'
    +(ntf.error?'<div class="empty">'+esc(ntf.error)+'</div>'
      :items.length?items.map(function(n){
        return '<button type="button" data-ntf-go="'+esc(n.route)+'" data-ntf-key="'+esc(n.key)+'">'
          +'<span style="flex:1"><b>'+esc(n.title)+'</b><br><span style="color:var(--muted);font-size:12.5px">'+esc(n.body)+'</span></span>'
          +(n.read?'':'<span class="pill warn">Mới</span>')+'</button>';}).join('')
      :'<div class="empty">Chưa có thông báo cần xử lý.</div>')
    +'<button type="button" id="bell-all"><b>Xem tất cả thông báo</b></button>';
  Array.prototype.forEach.call(menu.querySelectorAll('[data-ntf-go]'),function(b){
    b.addEventListener('click',function(e){e.stopPropagation();
      markNotificationRead([b.getAttribute('data-ntf-key')]);
      $('bell-menu').classList.remove('on');go(b.getAttribute('data-ntf-go'));});
  });
  var all=$('bell-all');if(all)all.addEventListener('click',function(e){e.stopPropagation();
    $('bell-menu').classList.remove('on');go('notifications');});
}
function markNotificationRead(keys,all){
  api('/admin/notifications/read',{method:'POST',body:all?{all:true}:{keys:keys}}).then(function(res){
    if(handle401(res))return;
    if(res.status===200){ntf.counts=res.body.data.counts;renderBell();
      if(state.route==='notifications')loadNotifications();}
    else toast(firstError(res)||'Không đánh dấu được đã đọc.',true);
  }).catch(function(){toast('Không kết nối được máy chủ.',true);});
}
function renderNotifications(){
  var item=ALL_ITEMS.filter(function(i){return i.id==='notifications';})[0],c=$('content');
  var html=pageHead(item,'Đơn mới, thanh toán chờ xác nhận, đánh giá chờ duyệt và SKU sắp hết/hết hàng — suy ra trực tiếp từ dữ liệu thật theo quyền của bạn. Trạng thái đã đọc lưu riêng theo từng người dùng.');
  html+='<div class="tabs">'+[['','Tất cả'],['order','Đơn hàng'],['payment','Thanh toán'],['review','Đánh giá'],['stock','Tồn kho']].map(function(t){
    var n=ntf.counts?(t[0]?ntf.counts[t[0]]:ntf.counts.unread):0;
    return '<button type="button" class="tab-btn'+(ntf.type===t[0]?' active':'')+'" data-ntf-type="'+t[0]+'">'+t[1]
      +'<span class="tab-count">'+fmtNum(n||0)+'</span></button>';}).join('')
    +'<label style="display:inline-flex;gap:6px;align-items:center;font-size:13.5px"><input type="checkbox" id="ntf-unread"'+(ntf.unread?' checked':'')+'> Chỉ chưa đọc</label>'
    +'<span class="spacer" style="flex:1"></span>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="ntf-refresh">↻ Làm mới</button>'
    +'<button type="button" class="btn btn-primary btn-sm" id="ntf-read-all">Đánh dấu tất cả đã đọc</button></div>';
  if(ntf.loading&&!ntf.loaded)html+=skeletonPanel();
  else if(ntf.error&&!ntf.loaded)html+=errorPanel(ntf.error,'ntf-retry');
  else if(!ntf.items.length)html+='<section class="panel"><div class="empty-box">Không có thông báo nào khớp bộ lọc. Mọi việc đang ổn.</div></section>';
  else html+='<section class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Loại</th><th>Thông báo</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr></thead><tbody>'
    +ntf.items.map(function(n){
      return '<tr'+(n.read?' style="opacity:.65"':'')+'><td><span class="pill mut">'+esc(NTYPES[n.type]||n.type)+'</span></td>'
        +'<td><b>'+esc(n.title)+'</b><br><span style="color:var(--muted)">'+esc(n.body)+'</span></td>'
        +'<td style="white-space:nowrap">'+esc(fmtDateTime(n.created_at))+'</td>'
        +'<td>'+(n.read?'<span class="pill mut">Đã đọc</span>':'<span class="pill warn">Chưa đọc</span>')+'</td>'
        +'<td><div class="row-actions"><button type="button" class="icon-act" data-ntf-open="'+esc(n.route)+'" data-key="'+esc(n.key)+'">Mở</button>'
        +(n.read?'':'<button type="button" class="icon-act" data-ntf-read="'+esc(n.key)+'">Đã đọc</button>')+'</div></td></tr>';}).join('')
    +'</tbody></table></div><p style="color:var(--muted);font-size:12.5px;margin-top:10px">'+esc(ntf.mechanism)+'</p></section>';
  c.innerHTML=html;
  Array.prototype.forEach.call(document.querySelectorAll('[data-ntf-type]'),function(b){
    b.addEventListener('click',function(){ntf.type=b.getAttribute('data-ntf-type');loadNotifications();renderNotifications();});});
  $('ntf-unread').addEventListener('change',function(e){ntf.unread=e.target.checked;loadNotifications();renderNotifications();});
  $('ntf-refresh').addEventListener('click',function(){loadNotifications();renderNotifications();});
  $('ntf-read-all').addEventListener('click',function(){markNotificationRead([],true);});
  var retry=$('ntf-retry');if(retry)retry.addEventListener('click',loadNotifications);
  Array.prototype.forEach.call(document.querySelectorAll('[data-ntf-read]'),function(b){
    b.addEventListener('click',function(){markNotificationRead([b.getAttribute('data-ntf-read')]);});});
  Array.prototype.forEach.call(document.querySelectorAll('[data-ntf-open]'),function(b){
    b.addEventListener('click',function(){markNotificationRead([b.getAttribute('data-key')]);go(b.getAttribute('data-ntf-open'));});});
}

/* ----- Nhật ký kiểm toán ----- */
var aud={items:[],meta:null,actions:[],keyword:'',action:'',from:'',to:'',page:1,per:20,loading:false,error:null,detail:null};
function auditQuery(){var q=new URLSearchParams();q.set('page',aud.page);q.set('per_page',aud.per);
  if(aud.keyword)q.set('keyword',aud.keyword);if(aud.action)q.set('action',aud.action);
  if(aud.from)q.set('from',aud.from);if(aud.to)q.set('to',aud.to);return q.toString();}
function loadAudit(){
  aud.loading=true;aud.error=null;renderAudit();
  api('/admin/audit-logs?'+auditQuery()).then(function(res){
    aud.loading=false;if(handle401(res))return;
    if(res.status===200){aud.items=res.body.data||[];aud.meta=res.body.meta||null;aud.actions=(res.body.meta&&res.body.meta.actions)||[];}
    else aud.error=firstError(res)||'Không tải được nhật ký kiểm toán.';
    if(state.route==='audit-logs')renderAudit();
  }).catch(function(){aud.loading=false;aud.error='Không kết nối được máy chủ.';
    if(state.route==='audit-logs')renderAudit();});
}
function renderAudit(){
  var item=ALL_ITEMS.filter(function(i){return i.id==='audit-logs';})[0],c=$('content');
  var html=pageHead(item,'Mọi thao tác quản trị nhạy cảm đều được ghi lại. Giá trị nhạy cảm (mật khẩu, token, secret) luôn bị che khi hiển thị và xuất file.');
  html+='<div class="toolbar"><input type="search" id="au-kw" class="input" placeholder="Tìm hành động, người dùng, IP…" value="'+esc(aud.keyword)+'" aria-label="Tìm nhật ký">'
    +'<select id="au-action" class="input" aria-label="Lọc hành động"><option value="">Mọi hành động</option>'
    +aud.actions.map(function(a){return '<option value="'+esc(a)+'"'+(aud.action===a?' selected':'')+'>'+esc(a)+'</option>';}).join('')+'</select>'
    +'<input type="date" id="au-from" class="input" value="'+esc(aud.from)+'" aria-label="Từ ngày">'
    +'<input type="date" id="au-to" class="input" value="'+esc(aud.to)+'" aria-label="Đến ngày">'
    +'<button type="button" class="btn btn-ghost btn-sm" id="au-apply">Lọc</button><span class="spacer"></span>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="au-export">Xuất CSV</button></div>';
  if(aud.loading&&!aud.items.length)html+=skeletonPanel();
  else if(aud.error&&!aud.items.length)html+=errorPanel(aud.error,'au-retry');
  else if(!aud.items.length)html+='<section class="panel"><div class="empty-box">Không có nhật ký nào khớp bộ lọc.</div></section>';
  else{
    html+='<section class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Thời gian</th><th>Người dùng</th><th>Hành động</th><th>Đối tượng</th><th>IP</th><th></th></tr></thead><tbody>'
      +aud.items.map(function(l){
        return '<tr><td style="white-space:nowrap">'+esc(fmtDateTime(l.created_at))+'</td>'
          +'<td>'+(l.user?'<b>'+esc(l.user.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(l.user.email||'')+'</span>':'Hệ thống')+'</td>'
          +'<td><code>'+esc(l.action)+'</code></td>'
          +'<td>'+esc((l.subject_type||'').split('\\').pop()||'—')+(l.subject_id?' #'+l.subject_id:'')+'</td>'
          +'<td>'+esc(l.ip_address||'—')+'</td>'
          +'<td><button type="button" class="icon-act" data-au-detail="'+l.id+'">Chi tiết</button></td></tr>';}).join('')
      +'</tbody></table></div>';
    if(aud.meta)html+='<div class="pager"><span>Tổng '+fmtNum(aud.meta.total)+' bản ghi · Trang '+aud.meta.current_page+'/'+aud.meta.last_page+'</span><span class="spacer"></span>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="au-prev"'+(aud.page<=1?' disabled':'')+'>← Trước</button>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="au-next"'+(aud.page>=aud.meta.last_page?' disabled':'')+'>Sau →</button></div>';
    html+='</section>';
  }
  if(aud.detail){
    var d=aud.detail;
    html+='<section class="panel" style="margin-top:16px"><div class="panel-head"><h2>Chi tiết: '+esc(d.action)+'</h2><span class="spacer"></span>'
      +'<button type="button" class="btn btn-ghost btn-sm" id="au-close">Đóng</button></div>'
      +'<dl class="kv"><dt>Thời gian</dt><dd>'+esc(fmtDateTime(d.created_at))+'</dd>'
      +'<dt>Người dùng</dt><dd>'+esc(d.user?d.user.name+' ('+(d.user.email||'')+')':'Hệ thống')+'</dd>'
      +'<dt>Đối tượng</dt><dd>'+esc(d.subject_type||'—')+(d.subject_id?' #'+d.subject_id:'')+'</dd>'
      +'<dt>IP</dt><dd>'+esc(d.ip_address||'—')+'</dd></dl>'
      +'<div class="form-grid" style="margin-top:14px"><div><div class="sub-title">Giá trị cũ (đã che)</div><pre style="white-space:pre-wrap;background:var(--ivory);border-radius:10px;padding:12px;font-size:12.5px">'+esc(JSON.stringify(d.old_values,null,2))+'</pre></div>'
      +'<div><div class="sub-title">Giá trị mới (đã che)</div><pre style="white-space:pre-wrap;background:var(--ivory);border-radius:10px;padding:12px;font-size:12.5px">'+esc(JSON.stringify(d.new_values,null,2))+'</pre></div></div></section>';
  }
  c.innerHTML=html;
  var timer=null;
  $('au-kw').addEventListener('input',function(e){clearTimeout(timer);
    timer=setTimeout(function(){aud.keyword=e.target.value.trim();aud.page=1;loadAudit();},350);});
  $('au-apply').addEventListener('click',function(){aud.action=$('au-action').value;
    aud.from=$('au-from').value;aud.to=$('au-to').value;aud.page=1;loadAudit();});
  $('au-export').addEventListener('click',function(){
    apiDownload('/admin/audit-logs/export?'+auditQuery(),'velnora-audit-logs.csv')
      .then(function(){toast('Đã xuất nhật ký kiểm toán (CSV).');})
      .catch(function(){toast('Xuất CSV thất bại.',true);});});
  var retry=$('au-retry');if(retry)retry.addEventListener('click',loadAudit);
  var prev=$('au-prev'),next=$('au-next');
  if(prev)prev.addEventListener('click',function(){aud.page--;loadAudit();});
  if(next)next.addEventListener('click',function(){aud.page++;loadAudit();});
  Array.prototype.forEach.call(document.querySelectorAll('[data-au-detail]'),function(b){
    b.addEventListener('click',function(){
      api('/admin/audit-logs/'+b.getAttribute('data-au-detail')).then(function(res){
        if(handle401(res))return;
        if(res.status===200){aud.detail=res.body.data;renderAudit();}
        else toast(firstError(res)||'Không tải được chi tiết.',true);});});});
  var close=$('au-close');if(close)close.addEventListener('click',function(){aud.detail=null;renderAudit();});
}

/* ----- Báo cáo ----- */
var rep={preset:'30d',from:'',to:'',data:null,loading:false,error:null,type:null};
var REPORT_TYPES={'report-revenue':'revenue','report-orders':'orders','report-products':'products','report-inventory':'inventory'};
function reportQuery(){var q=new URLSearchParams();q.set('preset',rep.preset);
  if(rep.preset==='custom'){q.set('from',rep.from);q.set('to',rep.to);}return q.toString();}
function loadReport(type){
  rep.type=type;rep.loading=true;rep.error=null;renderReport();
  api('/admin/reports/'+type+'?'+reportQuery()).then(function(res){
    rep.loading=false;if(handle401(res))return;
    if(res.status===200)rep.data=res.body.data;
    else{rep.data=null;rep.error=firstError(res)||'Không tải được báo cáo.';}
    if(REPORT_TYPES[state.route]===type)renderReport();
  }).catch(function(){rep.loading=false;rep.error='Không kết nối được máy chủ.';
    if(REPORT_TYPES[state.route]===type)renderReport();});
}
function barChartSVG(series,valueKey,label){
  if(!series.length)return '<div class="empty-box">Chưa có dữ liệu trong kỳ.</div>';
  var W=760,H=260,pl=64,pr=16,pt=16,pb=34,iw=W-pl-pr,ih=H-pt-pb,max=1;
  series.forEach(function(d){max=Math.max(max,d[valueKey]||0);});
  var step=iw/Math.max(series.length,1),bw=Math.max(3,step*0.62);
  var out='<svg viewBox="0 0 '+W+' '+H+'" role="img" aria-label="'+esc(label)+'">';
  for(var g=0;g<=4;g++){var gv=max*g/4,gy=pt+ih-(gv/max)*ih;
    out+='<line x1="'+pl+'" y1="'+gy+'" x2="'+(W-pr)+'" y2="'+gy+'" stroke="#E3DAD0"/>'
      +'<text x="'+(pl-8)+'" y="'+(gy+4)+'" text-anchor="end" font-size="11" fill="#71665B">'
      +esc(new Intl.NumberFormat('vi-VN',{notation:'compact'}).format(gv))+'</text>';}
  var every=Math.ceil(series.length/8);
  series.forEach(function(d,i){
    var h=Math.max(0,((d[valueKey]||0)/max)*ih),x=pl+step*i+(step-bw)/2;
    out+='<rect x="'+x+'" y="'+(pt+ih-h)+'" width="'+bw+'" height="'+h+'" rx="3" fill="#A58B72"><title>'
      +esc(d.label)+': '+esc(fmtNum(d[valueKey]))+'</title></rect>';
    if(i%every===0||i===series.length-1)
      out+='<text x="'+(pl+step*i+step/2)+'" y="'+(H-10)+'" text-anchor="middle" font-size="11" fill="#71665B">'+esc(d.label.slice(5))+'</text>';
  });
  return out+'</svg>';
}
function renderReport(){
  var type=REPORT_TYPES[state.route];if(!type)return;
  var item=ALL_ITEMS.filter(function(i){return i.id===state.route;})[0],c=$('content');
  var desc={revenue:'Doanh thu ghi nhận chỉ từ đơn đã giao/hoàn tất, trừ hoàn tiền đã hoàn tất, không cộng phí giao — cùng định nghĩa Dashboard.',
    orders:'Số đơn và giá trị đơn theo kỳ đặt hàng (múi giờ Việt Nam), kèm phân bố trạng thái.',
    products:'Sản phẩm bán chạy theo số lượng đã giao thành công thật trong kỳ.',
    inventory:'Ảnh chụp tồn kho hiện tại theo từng SKU gộp mọi kho; giá trị vốn chỉ hiện khi có quyền xem tồn kho.'}[type];
  var html=pageHead(item,desc);
  html+='<div class="dash-filters">'+PRESETS.map(function(p){
      return '<button type="button" class="preset-btn'+(rep.preset===p[0]?' active':'')+'" data-rep-preset="'+p[0]+'">'+p[1]+'</button>';}).join('')
    +(rep.preset==='custom'?'<input type="date" id="rep-from" value="'+esc(rep.from)+'"><span>→</span><input type="date" id="rep-to" value="'+esc(rep.to)+'"><button type="button" class="preset-btn active" id="rep-apply">Áp dụng</button>':'')
    +'<span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="rep-export">Xuất CSV</button></div>';
  var d=rep.data;
  if(rep.loading&&(!d||rep.type!==type))html+=skeletonPanel();
  else if(rep.error)html+=errorPanel(rep.error,'rep-retry');
  else if(!d||rep.type!==type){html+=skeletonPanel();}
  else if(type==='revenue'){
    html+='<div class="stat-grid">'
      +statCard('Doanh thu ròng',fmtMoney(d.total.net),deltaHTML(d.change_pct))
      +statCard('Doanh thu gộp',fmtMoney(d.total.gross),fmtNum(d.total.orders)+' đơn ghi nhận')
      +statCard('Hoàn tiền đã hoàn tất',fmtMoney(d.total.refunds),'Đã trừ vào doanh thu ròng')
      +statCard('Kỳ trước (ròng)',fmtMoney(d.previous_total.net),'Kỳ liền trước cùng độ dài')+'</div>'
      +'<section class="panel"><div class="panel-head"><h2>Doanh thu ròng theo '+(d.granularity==='month'?'tháng':'ngày')+'</h2></div>'
      +'<div class="chart-wrap">'+chartSVG(d.series,'bar')+'</div>'
      +'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kỳ</th><th class="num">Đơn ghi nhận</th><th class="num">Gộp</th><th class="num">Hoàn tiền</th><th class="num">Ròng</th></tr></thead><tbody>'
      +d.series.map(function(s){return '<tr><td>'+esc(s.label)+'</td><td class="num">'+fmtNum(s.orders)+'</td><td class="num">'+fmtMoney(s.gross)+'</td><td class="num">'+fmtMoney(s.refunds)+'</td><td class="num"><b>'+fmtMoney(s.net)+'</b></td></tr>';}).join('')
      +'</tbody></table></div><p style="color:var(--muted);font-size:12.5px;margin-top:10px">'+esc(d.definition||'')+'</p></section>';
  }else if(type==='orders'){
    html+='<div class="stat-grid">'
      +statCard('Tổng đơn kỳ',fmtNum(d.totals.orders),'Mọi trạng thái')
      +statCard('Tổng giá trị đơn',fmtMoney(d.totals.grand_total),'Gồm phí giao thu hộ')
      +statCard('Giá trị đơn trung bình',fmtMoney(d.totals.average_order_value),'')
      +statCard('Giảm giá',fmtMoney(d.totals.discount_total),'Phí giao: '+fmtMoney(d.totals.shipping_fee))+'</div>'
      +'<section class="panel"><div class="panel-head"><h2>Số đơn theo kỳ</h2></div>'
      +'<div class="chart-wrap">'+barChartSVG(d.series,'orders','Biểu đồ số đơn')+'</div></section>'
      +'<section class="panel" style="margin-top:16px"><div class="panel-head"><h2>Phân bố trạng thái</h2></div>'
      +d.breakdown.statuses.map(function(s){
        return '<div class="status-row" style="cursor:default"><span>'+esc(s.label)+'</span>'
          +'<span class="status-bar"><i style="width:'+s.pct+'%;background:'+(STATUS_COLORS[s.status]||'#B6A697')+'"></i></span>'
          +'<span style="text-align:right"><b>'+fmtNum(s.count)+'</b> · '+s.pct.toLocaleString('vi-VN')+'%</span></div>';}).join('')
      +'</section>';
  }else if(type==='products'){
    html+='<div class="stat-grid">'
      +statCard('Số lượng đã bán (top 20)',fmtNum(d.totals.quantity_sold),'Chỉ đơn đã giao/hoàn tất')
      +(d.revenue_visible?statCard('Doanh thu dòng (top 20)',fmtMoney(d.totals.revenue),'Chưa phân bổ hoàn tiền theo dòng'):'')
      +'</div><section class="panel"><div class="panel-head"><h2>Top sản phẩm bán chạy</h2></div>';
    if(!d.items.length)html+='<div class="empty-box">Chưa có sản phẩm nào được giao thành công trong kỳ.</div>';
    else html+='<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm</th><th class="num">Đã bán</th><th class="num">Số đơn</th>'
      +(d.revenue_visible?'<th class="num">Doanh thu</th>':'')+'<th class="num">Tồn khả dụng</th></tr></thead><tbody>'
      +d.items.map(function(t){return '<tr><td><b>'+esc(t.name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(t.sku||'')+'</span></td>'
        +'<td class="num"><b>'+fmtNum(t.quantity_sold)+'</b></td><td class="num">'+fmtNum(t.orders)+'</td>'
        +(d.revenue_visible?'<td class="num">'+fmtMoney(t.revenue)+'</td>':'')
        +'<td class="num">'+(t.stock_available==null?'—':fmtNum(t.stock_available))+'</td></tr>';}).join('')
      +'</tbody></table></div>';
    html+='<p style="color:var(--muted);font-size:12.5px;margin-top:10px">'+esc(d.definition||'')+'</p></section>';
  }else{
    html+='<div class="stat-grid">'
      +statCard('Tổng SKU',fmtNum(d.total_skus),'Hết hàng: '+fmtNum(d.totals.out_of_stock)+' · Sắp hết: '+fmtNum(d.totals.low_stock))
      +statCard('Tồn vật lý',fmtNum(d.totals.on_hand),'Giữ chỗ: '+fmtNum(d.totals.reserved))
      +statCard('Tồn khả dụng',fmtNum(d.totals.available),'')
      +(d.cost_visible?statCard('Giá trị vốn tồn',fmtMoney(d.totals.cost_value),'Bán lẻ: '+fmtMoney(d.totals.retail_value))
        :statCard('Giá trị bán lẻ tồn',fmtMoney(d.totals.retail_value),'Giá trị vốn cần quyền inventory.view'))
      +'</div><section class="panel"><div class="panel-head"><h2>Tồn kho theo SKU</h2><span class="spacer"></span>'
      +'<span style="color:var(--muted);font-size:13px">Hiển thị tối đa 200 SKU tồn thấp nhất; xuất CSV lấy cùng danh sách này</span></div>'
      +'<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Sản phẩm / SKU</th><th class="num">Vật lý</th><th class="num">Giữ chỗ</th><th class="num">Khả dụng</th><th class="num">Ngưỡng</th><th>Trạng thái</th>'
      +(d.cost_visible?'<th class="num">Giá trị vốn</th>':'')+'</tr></thead><tbody>'
      +d.items.map(function(t){return '<tr><td><b>'+esc(t.product_name)+'</b><br><span style="color:var(--muted);font-size:12px">'+esc(t.sku)+' · '+esc(t.color||'—')+' / '+esc(t.size||'—')+'</span></td>'
        +'<td class="num">'+fmtNum(t.on_hand)+'</td><td class="num">'+fmtNum(t.reserved)+'</td>'
        +'<td class="num"><b>'+fmtNum(t.available)+'</b></td><td class="num">'+fmtNum(t.reorder_point)+'</td>'
        +'<td><span class="pill '+(t.status==='out_of_stock'?'bad':t.status==='low_stock'?'warn':'ok')+'">'
        +(t.status==='out_of_stock'?'Hết hàng':t.status==='low_stock'?'Sắp hết':'Còn hàng')+'</span></td>'
        +(d.cost_visible?'<td class="num">'+fmtMoney(t.cost_value)+'</td>':'')+'</tr>';}).join('')
      +'</tbody></table></div><p style="color:var(--muted);font-size:12.5px;margin-top:10px">'+esc(d.definition||'')+'</p></section>';
  }
  c.innerHTML=html;
  Array.prototype.forEach.call(document.querySelectorAll('[data-rep-preset]'),function(b){
    b.addEventListener('click',function(){rep.preset=b.getAttribute('data-rep-preset');
      if(rep.preset!=='custom')loadReport(type);else renderReport();});});
  var apply=$('rep-apply');
  if(apply)apply.addEventListener('click',function(){rep.from=$('rep-from').value;rep.to=$('rep-to').value;loadReport(type);});
  $('rep-export').addEventListener('click',function(){
    apiDownload('/admin/reports/'+type+'/export?'+reportQuery(),'velnora-report-'+type+'.csv')
      .then(function(){toast('Đã xuất báo cáo CSV.');}).catch(function(){toast('Xuất CSV thất bại.',true);});});
  var retry=$('rep-retry');if(retry)retry.addEventListener('click',function(){loadReport(type);});
}

/* ----- Cài đặt + Nội dung ----- */
var sys={tab:'store',settings:[],note:'',banners:[],pages:[],news:[],newsMeta:null,newsKw:'',newsStatus:'',
  loading:false,error:null,loaded:{},form:null,saving:false};
function sysTabs(){
  var tabs=[];
  if(can('settings.manage'))tabs.push(['store','Cửa hàng & SEO']);
  if(can('content.manage')){tabs.push(['banners','Banner']);tabs.push(['pages','Trang nội dung']);tabs.push(['newsletters','Đăng ký nhận tin']);}
  return tabs;
}
function loadSystem(){
  sys.loading=true;sys.error=null;renderSystem();
  var path={store:'/admin/settings',banners:'/admin/content/banners',pages:'/admin/content/pages',
    newsletters:'/admin/content/newsletters?per_page=20'+(sys.newsKw?'&keyword='+encodeURIComponent(sys.newsKw):'')
      +(sys.newsStatus?'&status='+sys.newsStatus:'')}[sys.tab];
  api(path).then(function(res){
    sys.loading=false;if(handle401(res))return;
    if(res.status===200){
      if(sys.tab==='store'){sys.settings=res.body.data.settings||[];sys.note=res.body.data.note||'';}
      if(sys.tab==='banners')sys.banners=res.body.data||[];
      if(sys.tab==='pages')sys.pages=res.body.data||[];
      if(sys.tab==='newsletters'){sys.news=res.body.data||[];sys.newsMeta=res.body.meta||null;}
      sys.loaded[sys.tab]=true;
    }else sys.error=firstError(res)||'Không tải được dữ liệu hệ thống.';
    if(state.route==='settings'||state.route==='content')renderSystem();
  }).catch(function(){sys.loading=false;sys.error='Không kết nối được máy chủ.';
    if(state.route==='settings'||state.route==='content')renderSystem();});
}
function renderSystem(){
  var item=ALL_ITEMS.filter(function(i){return i.id===state.route;})[0]
    ||ALL_ITEMS.filter(function(i){return i.id==='settings';})[0],c=$('content');
  var tabs=sysTabs();
  if(!tabs.some(function(t){return t[0]===sys.tab;}))sys.tab=tabs.length?tabs[0][0]:'store';
  var html=pageHead(item,'Cài đặt cửa hàng, banner, trang nội dung và đăng ký nhận tin. Thông tin liên hệ/chính sách chưa được thương hiệu phê duyệt phải giữ trạng thái dự kiến/chờ phê duyệt.');
  html+='<div class="tabs">'+tabs.map(function(t){
    return '<button type="button" class="tab-btn'+(sys.tab===t[0]?' active':'')+'" data-sys-tab="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div>';
  if(sys.loading&&!sys.loaded[sys.tab])html+=skeletonPanel();
  else if(sys.error&&!sys.loaded[sys.tab])html+=errorPanel(sys.error,'sys-retry');
  else if(sys.tab==='store'){
    html+='<form id="sys-form" novalidate><section class="panel"><div class="panel-head"><h2>Thông tin cửa hàng</h2></div>'
      +'<p style="color:var(--muted);font-size:13.5px;margin-bottom:16px">'+esc(sys.note)+'</p><div class="form-grid">'
      +sys.settings.map(function(s){
        var input=s.type==='boolean'
          ?'<select class="input" id="set-'+esc(s.key)+'"><option value="1"'+(s.value==='1'?' selected':'')+'>Bật</option><option value="0"'+(s.value!=='1'?' selected':'')+'>Tắt</option></select>'
          :'<input class="input" id="set-'+esc(s.key)+'" value="'+esc(s.value==null?'':s.value)+'"'+(s.type==='integer'?' type="number" min="0" step="1000"':'')+'>';
        return '<div class="f-field"><label for="set-'+esc(s.key)+'">'+esc(s.label)+'</label>'+input
          +'<div class="hint"><code>'+esc(s.key)+'</code></div></div>';}).join('')
      +'</div><div class="toolbar" style="margin-top:18px"><button type="submit" class="btn btn-primary btn-sm" id="sys-save"'+(sys.saving?' disabled':'')+'>'
      +(sys.saving?'Đang lưu…':'Lưu cài đặt')+'</button></div></section></form>';
  }else if(sys.tab==='banners'){
    html+='<div class="toolbar"><span>'+fmtNum(sys.banners.length)+' banner</span><span class="spacer"></span>'
      +'<button type="button" class="btn btn-primary btn-sm" id="bn-new">＋ Thêm banner</button></div>';
    if(sys.form&&sys.form.kind==='banner')html+=bannerFormHTML(sys.form.data);
    html+='<section class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Banner</th><th>Vị trí</th><th class="num">Thứ tự</th><th>Trạng thái</th><th></th></tr></thead><tbody>'
      +sys.banners.map(function(b){
        return '<tr'+(b.deleted?' style="opacity:.55"':'')+'><td><div class="prod-cell"><img src="'+esc(b.image_path)+'" alt="">'
          +'<div><b>'+esc(b.title)+'</b><span>'+esc(b.subtitle||'')+'</span></div></div></td>'
          +'<td>'+esc(b.position)+'</td><td class="num">'+fmtNum(b.sort_order)+'</td>'
          +'<td>'+(b.deleted?'<span class="pill bad">Đã xóa</span>':b.status==='active'?'<span class="pill ok">Đang hiện</span>':'<span class="pill mut">Đang ẩn</span>')+'</td>'
          +'<td><div class="row-actions"><button type="button" class="icon-act" data-bn-edit="'+b.id+'">Sửa</button>'
          +(b.deleted?'':'<button type="button" class="icon-act danger" data-bn-del="'+b.id+'" data-name="'+esc(b.title)+'">Xóa</button>')+'</div></td></tr>';}).join('')
      +'</tbody></table></div></section>';
  }else if(sys.tab==='pages'){
    html+='<div class="toolbar"><span>'+fmtNum(sys.pages.length)+' trang · Chính sách chưa phê duyệt giữ bản dự thảo</span><span class="spacer"></span>'
      +'<button type="button" class="btn btn-primary btn-sm" id="pg-new">＋ Thêm trang</button></div>';
    if(sys.form&&sys.form.kind==='page')html+=pageFormHTML(sys.form.data);
    html+='<section class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Trang</th><th>Slug</th><th>Trạng thái</th><th>Cập nhật</th><th></th></tr></thead><tbody>'
      +sys.pages.map(function(p){
        return '<tr'+(p.deleted?' style="opacity:.55"':'')+'><td><b>'+esc(p.title)+'</b></td><td><code>'+esc(p.slug)+'</code></td>'
          +'<td>'+(p.deleted?'<span class="pill bad">Đã xóa</span>':p.status==='published'?'<span class="pill ok">Đã xuất bản</span>':'<span class="pill warn">Bản nháp</span>')+'</td>'
          +'<td style="white-space:nowrap">'+esc(fmtDateTime(p.updated_at))+'</td>'
          +'<td><div class="row-actions"><button type="button" class="icon-act" data-pg-edit="'+p.id+'">Sửa</button>'
          +(p.deleted?'':'<button type="button" class="icon-act danger" data-pg-del="'+p.id+'" data-name="'+esc(p.title)+'">Xóa</button>')+'</div></td></tr>';}).join('')
      +'</tbody></table></div></section>';
  }else{
    html+='<div class="stat-grid">'
      +statCard('Đang đăng ký',fmtNum(sys.newsMeta?sys.newsMeta.subscribed:0),'')
      +statCard('Đã hủy đăng ký',fmtNum(sys.newsMeta?sys.newsMeta.unsubscribed:0),'')+'</div>'
      +'<div class="toolbar"><input type="search" id="nw-kw" class="input" placeholder="Tìm email…" value="'+esc(sys.newsKw)+'">'
      +'<select id="nw-status" class="input"><option value="">Mọi trạng thái</option>'
      +'<option value="subscribed"'+(sys.newsStatus==='subscribed'?' selected':'')+'>Đang đăng ký</option>'
      +'<option value="unsubscribed"'+(sys.newsStatus==='unsubscribed'?' selected':'')+'>Đã hủy</option></select>'
      +'<span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="nw-export">Xuất CSV</button></div>'
      +'<section class="panel" style="padding:8px 14px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Email</th><th>Trạng thái</th><th>Nguồn</th><th>Ngày đăng ký</th><th></th></tr></thead><tbody>'
      +(sys.news.length?sys.news.map(function(n){
        return '<tr><td><b>'+esc(n.email)+'</b></td>'
          +'<td>'+(n.status==='subscribed'?'<span class="pill ok">Đang đăng ký</span>':'<span class="pill mut">Đã hủy</span>')+'</td>'
          +'<td>'+esc(n.source||'—')+'</td><td style="white-space:nowrap">'+esc(fmtDateTime(n.subscribed_at))+'</td>'
          +'<td><button type="button" class="icon-act" data-nw-toggle="'+n.id+'" data-status="'+esc(n.status)+'">'
          +(n.status==='subscribed'?'Hủy đăng ký':'Đăng ký lại')+'</button></td></tr>';}).join('')
        :'<tr><td colspan="5"><div class="empty-box">Chưa có đăng ký nhận tin nào khớp bộ lọc.</div></td></tr>')
      +'</tbody></table></div></section>';
  }
  c.innerHTML=html;
  Array.prototype.forEach.call(document.querySelectorAll('[data-sys-tab]'),function(b){
    b.addEventListener('click',function(){sys.tab=b.getAttribute('data-sys-tab');sys.form=null;sys.error=null;
      if(sys.loaded[sys.tab])renderSystem();else loadSystem();});});
  var retry=$('sys-retry');if(retry)retry.addEventListener('click',loadSystem);
  var form=$('sys-form');
  if(form)form.addEventListener('submit',function(e){e.preventDefault();
    if(sys.saving)return;sys.saving=true;renderSystem();
    var settings={};sys.settings.forEach(function(s){settings[s.key]=$('set-'+s.key).value;});
    api('/admin/settings',{method:'PUT',body:{settings:settings}}).then(function(res){
      sys.saving=false;if(handle401(res))return;
      if(res.status===200){sys.settings=res.body.data.settings;toast('Đã lưu cài đặt cửa hàng.');}
      else toast(firstError(res)||'Lưu cài đặt thất bại.',true);
      renderSystem();
    }).catch(function(){sys.saving=false;toast('Không kết nối được máy chủ.',true);renderSystem();});});
  bindBannerActions();bindPageActions();bindNewsletterActions();
}
function bannerFormHTML(d){
  d=d||{title:'',subtitle:'',image_path:'',mobile_image_path:'',link_url:'',position:'homepage_hero',status:'active',sort_order:0};
  return '<form id="bn-form" novalidate><section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'
    +(d.id?'Sửa banner':'Thêm banner')+'</h2></div><div class="form-grid">'
    +'<div class="f-field"><label>Tiêu đề *</label><input class="input" id="bn-title" value="'+esc(d.title)+'"></div>'
    +'<div class="f-field"><label>Phụ đề</label><input class="input" id="bn-subtitle" value="'+esc(d.subtitle||'')+'"></div>'
    +'<div class="f-field"><label>Ảnh *</label><input class="input" id="bn-image" value="'+esc(d.image_path)+'" placeholder="/assets/…"></div>'
    +'<div class="f-field"><label>Ảnh mobile</label><input class="input" id="bn-mobile" value="'+esc(d.mobile_image_path||'')+'"></div>'
    +'<div class="f-field"><label>Liên kết</label><input class="input" id="bn-link" value="'+esc(d.link_url||'')+'"></div>'
    +'<div class="f-field"><label>Vị trí *</label><input class="input" id="bn-position" value="'+esc(d.position)+'"></div>'
    +'<div class="f-field"><label>Thứ tự</label><input class="input" id="bn-sort" type="number" min="0" value="'+esc(d.sort_order||0)+'"></div>'
    +'<div class="f-field"><label>Trạng thái</label><select class="input" id="bn-status">'
    +'<option value="active"'+(d.status==='active'?' selected':'')+'>Đang hiện</option>'
    +'<option value="inactive"'+(d.status!=='active'?' selected':'')+'>Đang ẩn</option></select></div>'
    +'</div><div class="toolbar" style="margin-top:16px"><button type="submit" class="btn btn-primary btn-sm">Lưu banner</button>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="bn-cancel">Hủy</button></div></section></form>';
}
function bindBannerActions(){
  var n=$('bn-new');if(n)n.addEventListener('click',function(){sys.form={kind:'banner',data:null};renderSystem();});
  var cancel=$('bn-cancel');if(cancel)cancel.addEventListener('click',function(){sys.form=null;renderSystem();});
  Array.prototype.forEach.call(document.querySelectorAll('[data-bn-edit]'),function(b){
    b.addEventListener('click',function(){
      sys.form={kind:'banner',data:sys.banners.filter(function(x){return x.id==b.getAttribute('data-bn-edit');})[0]};renderSystem();});});
  Array.prototype.forEach.call(document.querySelectorAll('[data-bn-del]'),function(b){
    b.addEventListener('click',function(){
      openConfirm('Xóa banner?','Xóa mềm “'+b.getAttribute('data-name')+'”.','Xóa',function(){
        api('/admin/content/banners/'+b.getAttribute('data-bn-del'),{method:'DELETE'}).then(function(res){
          if(handle401(res))return;
          if(res.status===200){toast('Đã xóa banner.');sys.loaded.banners=false;loadSystem();}
          else toast(firstError(res)||'Xóa thất bại.',true);});},true);});});
  var f=$('bn-form');if(f)f.addEventListener('submit',function(e){e.preventDefault();
    var d=sys.form.data,body={title:$('bn-title').value.trim(),subtitle:$('bn-subtitle').value.trim()||null,
      image_path:$('bn-image').value.trim(),mobile_image_path:$('bn-mobile').value.trim()||null,
      link_url:$('bn-link').value.trim()||null,position:$('bn-position').value.trim(),
      sort_order:parseInt($('bn-sort').value||'0',10),status:$('bn-status').value};
    api('/admin/content/banners'+(d&&d.id?'/'+d.id:''),{method:d&&d.id?'PUT':'POST',body:body}).then(function(res){
      if(handle401(res))return;
      if(res.status===200||res.status===201){toast('Đã lưu banner.');sys.form=null;sys.loaded.banners=false;loadSystem();}
      else toast(firstError(res)||'Lưu banner thất bại.',true);});});
}
function pageFormHTML(d){
  d=d||{title:'',slug:'',content:'',status:'draft',meta_title:'',meta_description:''};
  return '<form id="pg-form" novalidate><section class="panel" style="margin-bottom:16px"><div class="panel-head"><h2>'
    +(d.id?'Sửa trang nội dung':'Thêm trang nội dung')+'</h2></div>'
    +'<p style="color:var(--muted);font-size:13.5px;margin-bottom:14px">Chính sách chưa được phê duyệt: giữ trạng thái bản nháp hoặc ghi rõ “dự thảo — chờ phê duyệt” trong nội dung, không công bố như cam kết chính thức.</p>'
    +'<div class="form-grid">'
    +'<div class="f-field"><label>Tiêu đề *</label><input class="input" id="pg-title" value="'+esc(d.title)+'"></div>'
    +'<div class="f-field"><label>Slug</label><input class="input" id="pg-slug" value="'+esc(d.slug||'')+'" placeholder="Tự sinh từ tiêu đề"></div>'
    +'<div class="f-field full"><label>Nội dung</label><textarea class="input" id="pg-content" rows="8">'+esc(d.content||'')+'</textarea></div>'
    +'<div class="f-field"><label>Trạng thái</label><select class="input" id="pg-status">'
    +'<option value="draft"'+(d.status!=='published'?' selected':'')+'>Bản nháp</option>'
    +'<option value="published"'+(d.status==='published'?' selected':'')+'>Đã xuất bản</option></select></div>'
    +'<div class="f-field"><label>Tiêu đề SEO</label><input class="input" id="pg-meta-title" value="'+esc(d.meta_title||'')+'"></div>'
    +'<div class="f-field full"><label>Mô tả SEO</label><input class="input" id="pg-meta-desc" value="'+esc(d.meta_description||'')+'"></div>'
    +'</div><div class="toolbar" style="margin-top:16px"><button type="submit" class="btn btn-primary btn-sm">Lưu trang</button>'
    +'<button type="button" class="btn btn-ghost btn-sm" id="pg-cancel">Hủy</button></div></section></form>';
}
function bindPageActions(){
  var n=$('pg-new');if(n)n.addEventListener('click',function(){sys.form={kind:'page',data:null};renderSystem();});
  var cancel=$('pg-cancel');if(cancel)cancel.addEventListener('click',function(){sys.form=null;renderSystem();});
  Array.prototype.forEach.call(document.querySelectorAll('[data-pg-edit]'),function(b){
    b.addEventListener('click',function(){
      sys.form={kind:'page',data:sys.pages.filter(function(x){return x.id==b.getAttribute('data-pg-edit');})[0]};renderSystem();});});
  Array.prototype.forEach.call(document.querySelectorAll('[data-pg-del]'),function(b){
    b.addEventListener('click',function(){
      openConfirm('Xóa trang nội dung?','Xóa mềm “'+b.getAttribute('data-name')+'”.','Xóa',function(){
        api('/admin/content/pages/'+b.getAttribute('data-pg-del'),{method:'DELETE'}).then(function(res){
          if(handle401(res))return;
          if(res.status===200){toast('Đã xóa trang nội dung.');sys.loaded.pages=false;loadSystem();}
          else toast(firstError(res)||'Xóa thất bại.',true);});},true);});});
  var f=$('pg-form');if(f)f.addEventListener('submit',function(e){e.preventDefault();
    var d=sys.form.data,body={title:$('pg-title').value.trim(),slug:$('pg-slug').value.trim()||null,
      content:$('pg-content').value,status:$('pg-status').value,
      meta_title:$('pg-meta-title').value.trim()||null,meta_description:$('pg-meta-desc').value.trim()||null};
    api('/admin/content/pages'+(d&&d.id?'/'+d.id:''),{method:d&&d.id?'PUT':'POST',body:body}).then(function(res){
      if(handle401(res))return;
      if(res.status===200||res.status===201){toast('Đã lưu trang nội dung.');sys.form=null;sys.loaded.pages=false;loadSystem();}
      else toast(firstError(res)||'Lưu trang thất bại.',true);});});
}
function bindNewsletterActions(){
  var kw=$('nw-kw'),timer=null;
  if(kw)kw.addEventListener('input',function(e){clearTimeout(timer);
    timer=setTimeout(function(){sys.newsKw=e.target.value.trim();loadSystem();},350);});
  var st=$('nw-status');if(st)st.addEventListener('change',function(e){sys.newsStatus=e.target.value;loadSystem();});
  var exp=$('nw-export');if(exp)exp.addEventListener('click',function(){
    apiDownload('/admin/content/newsletters/export','velnora-newsletters.csv')
      .then(function(){toast('Đã xuất danh sách đăng ký nhận tin.');})
      .catch(function(){toast('Xuất CSV thất bại.',true);});});
  Array.prototype.forEach.call(document.querySelectorAll('[data-nw-toggle]'),function(b){
    b.addEventListener('click',function(){
      var next=b.getAttribute('data-status')==='subscribed'?'unsubscribed':'subscribed';
      api('/admin/content/newsletters/'+b.getAttribute('data-nw-toggle'),{method:'PATCH',body:{status:next}}).then(function(res){
        if(handle401(res))return;
        if(res.status===200){toast('Đã cập nhật đăng ký nhận tin.');loadSystem();}
        else toast(firstError(res)||'Cập nhật thất bại.',true);});});});
}


function renderPage(){
  var item=ALL_ITEMS.filter(function(i){return i.id===state.route;})[0]||{id:state.route,group:'Sản phẩm',label:'Sản phẩm'};
  var c=$('content');
  if(item.id==='dashboard'){
    renderDashboard();
    if(!dash.data&&!dash.loading)loadDashboard();
    return;
  }
  if(item.id==='products'){
    $('crumb-current').textContent='Danh sách sản phẩm';
    renderProducts();
    loadTaxonomy(function(){if(state.route==='products')renderProducts();});
    if(!prod.items.length&&!prod.loading)loadProducts();
    return;
  }
  if(item.id==='product-create'){openProductForm('create');return;}
  if(item.id==='inventory'){
    $('crumb-current').textContent='Tồn kho';
    renderInventory();
    loadTaxonomy(function(){if(state.route==='inventory'&&inv.view==='list')renderInventory();});
    if(inv.view==='list'&&!inv.items.length&&!inv.loading)loadInventory();
    if(inv.view==='warehouses'&&!inv.warehouses.length&&!inv.loading)loadWarehouses();
    return;
  }
  if(CATALOG[item.id]){
    if(cat.type!==item.id){cat.type=item.id;cat.page=1;cat.keyword='';cat.status='';cat.trashed='';cat.sort='sort_order';cat.items=[];cat.meta=null;cat.form=null;}
    $('crumb-current').textContent=item.label;
    renderCatalog();
    if(!cat.items.length&&!cat.loading&&!cat.form)loadCatalog();
    return;
  }
  if(item.id==='orders'){
    $('crumb-current').textContent='Đơn hàng';
    if(dash.orderStatus){ord.status=dash.orderStatus;dash.orderStatus=null;ord.page=1;ord.items=[];}
    renderOrders();
    if(ord.view==='list'&&!ord.items.length&&!ord.loading)loadOrders();
    return;
  }
  if(item.id==='customers'){
    $('crumb-current').textContent='Khách hàng';
    renderCustomers();
    if(cus.view==='list'&&!cus.items.length&&!cus.loading)loadCustomers();
    return;
  }
  if(item.id==='payments'){
    $('crumb-current').textContent='Thanh toán';
    renderPayments();
    if(pay.view==='list'&&!pay.items.length&&!pay.loading)loadPayments();
    return;
  }
  if(item.id==='shipping'){
    $('crumb-current').textContent='Vận chuyển';
    renderShipping();
    if(ship.view==='list'&&ship.tab==='shipments'&&!ship.items.length&&!ship.loading)loadShipments();
    if(ship.view==='list'&&ship.tab==='methods'&&!ship.methods.length&&!ship.loading)loadShippingMethods();
    return;
  }
  if(item.id==='coupons'){
    $('crumb-current').textContent='Mã giảm giá';
    renderCoupons();
    if(cpn.view==='list'&&!cpn.form&&!cpn.items.length&&!cpn.loading)loadCoupons();
    return;
  }
  if(item.id==='reviews'){
    $('crumb-current').textContent='Đánh giá';
    renderReviews();
    if(rev.view==='list'&&!rev.items.length&&!rev.loading)loadReviews();
    return;
  }
  if(item.id==='staff'){
    $('crumb-current').textContent='Nhân viên';
    renderStaff();
    if(stf.view==='list'&&!stf.form&&!stf.items.length&&!stf.loading)loadStaff();
    return;
  }
  if(item.id==='roles'){
    $('crumb-current').textContent='Vai trò';
    renderRoles();
    if(!rol.items.length&&!rol.loading)loadRoles();
    return;
  }
  if(item.id==='permissions'){
    $('crumb-current').textContent='Phân quyền';
    renderMatrix();
    if(!prm.roles.length&&!prm.loading)loadMatrix();
    return;
  }
  if(item.id==='accounts'){
    $('crumb-current').textContent='Tài khoản';
    renderAccounts();
    if(!acc.roles.length&&!acc.loading)loadAccounts();
    return;
  }
  if(item.id==='notifications'){
    $('crumb-current').textContent='Thông báo';
    renderNotifications();
    if(!ntf.loaded&&!ntf.loading)loadNotifications();
    return;
  }
  if(item.id==='audit-logs'){
    $('crumb-current').textContent='Nhật ký kiểm toán';
    renderAudit();
    if(!aud.items.length&&!aud.loading)loadAudit();
    return;
  }
  if(REPORT_TYPES[item.id]){
    $('crumb-current').textContent=item.label;
    if(rep.type!==REPORT_TYPES[item.id]){rep.data=null;rep.error=null;}
    renderReport();
    if((!rep.data||rep.type!==REPORT_TYPES[item.id])&&!rep.loading)loadReport(REPORT_TYPES[item.id]);
    return;
  }
  if(item.id==='settings'||item.id==='content'){
    $('crumb-current').textContent=item.label;
    if(item.id==='content'&&sys.tab==='store')sys.tab='banners';
    if(item.id==='settings'&&!can('settings.manage'))sys.tab='banners';
    renderSystem();
    if(!sys.loaded[sys.tab]&&!sys.loading)loadSystem();
    return;
  }
  if(item.id==='profile'){
    $('crumb-current').textContent='Hồ sơ cá nhân';
    renderProfile();
    return;
  }
  c.innerHTML=pageHead(item,'Chức năng này chưa triển khai giao diện ở Giai đoạn 1.')
    +'<div class="card"><span class="phase-badge">Sẽ triển khai ở Giai đoạn '+item.phase+'</span>'
    +'<h2>'+esc(item.label)+'</h2>'
    +'<p>Trang này là trạng thái chờ triển khai trung thực, không hiển thị dữ liệu giả. API backend liên quan (nếu đã có) vẫn được bảo vệ bằng phân quyền RBAC ở máy chủ.</p></div>';
}

/* ---------- Sidebar mobile / dropdown ---------- */
function closeSidebar(){$('sidebar').classList.remove('open');$('overlay').classList.remove('on');}
$('hamburger').addEventListener('click',function(){$('sidebar').classList.add('open');$('overlay').classList.add('on');});
$('overlay').addEventListener('click',closeSidebar);
function toggleMenu(id){
  ['bell-menu','user-menu'].forEach(function(m){if(m!==id)$(m).classList.remove('on');});
  $(id).classList.toggle('on');
}
$('bell').addEventListener('click',function(e){e.stopPropagation();toggleMenu('bell-menu');});
$('user-chip').addEventListener('click',function(e){e.stopPropagation();toggleMenu('user-menu');});
document.addEventListener('click',function(){$('bell-menu').classList.remove('on');$('user-menu').classList.remove('on');});
Array.prototype.forEach.call(document.querySelectorAll('[data-go]'),function(b){
  b.addEventListener('click',function(){go(b.getAttribute('data-go'));});
});
var searchTimer=null;
$('menu-search').addEventListener('input',function(e){
  clearTimeout(searchTimer);
  searchTimer=setTimeout(function(){state.query=e.target.value;renderNav();},180);
});
document.addEventListener('keydown',function(e){
  if(e.key==='Escape'){closeSidebar();$('modal-wrap').classList.remove('on');$('bell-menu').classList.remove('on');$('user-menu').classList.remove('on');}
});

/* ---------- Logout ---------- */
function openLogout(){confirmCb=null;$('modal-title').textContent='Đăng xuất?';
  document.querySelector('#modal-wrap .modal p').textContent='Phiên đăng nhập quản trị trên thiết bị này sẽ bị thu hồi ngay lập tức.';
  var b=$('modal-confirm');b.textContent='Đăng xuất';b.className='btn btn-danger';
  $('modal-wrap').classList.add('on');b.focus();}
$('logout-btn').addEventListener('click',openLogout);
$('modal-cancel').addEventListener('click',function(){$('modal-wrap').classList.remove('on');});
$('modal-confirm').addEventListener('click',function(){
  if(confirmCb){var cb=confirmCb;confirmCb=null;$('modal-wrap').classList.remove('on');cb();return;}
  $('modal-confirm').disabled=true;
  api('/admin/auth/logout',{method:'POST'}).catch(function(){return {};}).then(function(){
    localStorage.removeItem(TOKEN_KEY);
    $('modal-wrap').classList.remove('on');$('modal-confirm').disabled=false;
    history.replaceState(null,'','/admin/login');
    showLogin('Đã đăng xuất khỏi khu vực quản trị.');
  });
});

/* ---------- Login ---------- */
$('pw-toggle').addEventListener('click',function(){
  var i=$('login-password');var show=i.type==='password';
  i.type=show?'text':'password';this.textContent=show?'Ẩn':'Hiện';i.focus();
});
$('login-form').addEventListener('submit',function(e){
  e.preventDefault();
  var id=$('login-id').value.trim(),pw=$('login-password').value;
  var idOk=/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(id)||/^(\+?84|0)(3|5|7|8|9)\d{8}$/.test(id.replace(/[\s.]/g,''));
  $('f-login').classList.toggle('invalid',!idOk);
  $('f-password').classList.toggle('invalid',!pw);
  $('login-alert').classList.remove('show');
  if(!idOk||!pw)return;
  var btn=$('login-submit');btn.disabled=true;btn.textContent='Đang đăng nhập…';
  api('/admin/auth/login',{method:'POST',body:{login:id,password:pw,remember:$('login-remember').checked}})
    .then(function(res){
      btn.disabled=false;btn.textContent='Đăng nhập';
      if(res.status===200&&res.body.data&&res.body.data.token){
        localStorage.setItem(TOKEN_KEY,res.body.data.token);
        state.user=res.body.data.user;state.permissions=state.user.permissions||[];
        history.replaceState(null,'','/admin#/dashboard');state.route='dashboard';
        showLayout();toast('Đăng nhập quản trị thành công.');
      }else{
        $('login-password').value='';
        var a=$('login-alert');
        a.textContent=(res.body&&res.body.message)||'Đăng nhập thất bại, vui lòng thử lại.';
        a.classList.add('show');
      }
    })
    .catch(function(){
      btn.disabled=false;btn.textContent='Đăng nhập';
      var a=$('login-alert');a.textContent='Không kết nối được máy chủ. Vui lòng kiểm tra mạng và thử lại.';a.classList.add('show');
    });
});

/* ---------- Boot: khôi phục phiên, token hết hạn/thu hồi -> login ---------- */
function boot(){
  var hash=(location.hash||'').replace('#/','');
  if(hash&&ALL_ITEMS.some(function(i){return i.id===hash;}))state.route=hash;
  if(!token()){showLogin();return;}
  api('/admin/me').then(function(res){
    if(res.status===200&&res.body.data){
      state.user=res.body.data;state.permissions=state.user.permissions||[];
      if(!visibleItems().some(function(i){return i.id===state.route;}))state.route='dashboard';
      showLayout();
    }else{
      localStorage.removeItem(TOKEN_KEY);
      showLogin(res.status===403?'Tài khoản không có quyền truy cập khu vực quản trị.':'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.');
    }
  }).catch(function(){
    $('boot').innerHTML='<div class="boot-card"><h2 style="font-family:var(--serif);margin-bottom:8px">Không kết nối được máy chủ</h2>'
      +'<p style="color:var(--muted);margin-bottom:18px">Vui lòng kiểm tra kết nối rồi thử lại.</p>'
      +'<button class="btn btn-primary" onclick="location.reload()">Thử lại</button></div>';
  });
}
boot();
})();
</script>
</body>
</html>
