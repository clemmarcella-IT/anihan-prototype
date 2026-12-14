<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title>A.N.I.H.A.N. — Agricultural Network for Innovative Harvest Allocation &amp; Navigation</title>
  <meta name="description" content="A web-based agricultural coordination platform connecting Filipino farmers, agri-workers, and local suppliers through a centralized harvest marketplace.">
  <link rel="stylesheet" href="<?= base_url('css/styles.css?v=' . filemtime(FCPATH . 'css/styles.css')) ?>">
  <script src="<?= base_url('js/app.js?v=' . filemtime(FCPATH . 'js/app.js')) ?>" defer></script>
  <script id="root-url-shell" src="<?= base_url('js/root-url-shell.js?v=' . filemtime(FCPATH . 'js/root-url-shell.js')) ?>" defer></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
  <script src="https://assets.codepen.io/16327/MorphSVGPlugin3.min.js"></script>
  <style>
    body{background:#fff}
    .land-nav{position:fixed;top:0;left:0;right:0;z-index:100;transition:all .3s}
    .land-nav.scrolled{background:rgba(255,255,255,.97);border-bottom:1px solid var(--border);box-shadow:var(--shadow-s)}
    .land-nav-inner{max-width:1280px;margin:0 auto;padding:0 28px;height:70px;display:flex;align-items:center;justify-content:space-between;gap:12px}
    .land-brand{display:flex;align-items:center;gap:10px}
    .land-brand-mark{width:40px;height:40px;background:var(--white);border-radius:11px;display:grid;place-items:center}
    .land-brand-mark svg{width:24px;height:24px;color:var(--green)}
    .land-brand-text strong{display:block;font-size:15px;font-weight:800;color:#fff}
    .land-brand-text small{display:block;font-size:9px;letter-spacing:.12em;color:rgba(255,255,255,.78);font-weight:600}
    .land-nav.scrolled .land-brand-text strong{color:var(--green)}
    .land-nav.scrolled .land-brand-text small{color:var(--muted)}
    .land-nav.scrolled .land-brand-mark{background:var(--green)}
    .land-nav.scrolled .land-brand-mark svg{color:#fff}
    .land-nav-actions{display:flex;gap:8px;align-items:center}
    .btn-land-login{border:1.5px solid rgba(255,255,255,.7);border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;color:#fff;background:transparent}
    .land-nav.scrolled .btn-land-login{border-color:var(--border);color:var(--ink2)}
    .btn-land-join{border:0;border-radius:8px;padding:9px 18px;font-size:13px;font-weight:700;background:var(--gold);color:#fff}
    .hero{min-height:100vh;display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden}
    .hero-bg{position:absolute;inset:0;background-image:url('<?= base_url('assets/banaue-rice-terraces.jpg') ?>');background-size:cover;background-position:center;z-index:0}
    .hero-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(14,38,20,.86) 0%,rgba(30,70,40,.7) 60%,rgba(14,38,20,.58) 100%);z-index:1}
    .hero-content{position:relative;z-index:2;max-width:1280px;margin:0 auto;padding:110px 28px 64px;display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center}
    .hero-eyebrow{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.22);border-radius:20px;padding:6px 14px;font-size:11px;font-weight:700;color:rgba(255,255,255,.92);letter-spacing:.1em;text-transform:uppercase;margin-bottom:18px}
    .hero-h1{font-size:50px;font-weight:800;color:#fff;line-height:1.1;margin-bottom:18px}
    .hero-h1 span{color:#f0c060}
    .hero-desc{font-size:16px;color:rgba(255,255,255,.88);line-height:1.7;margin-bottom:28px;max-width:520px}
    .hero-cta{display:flex;gap:12px;flex-wrap:wrap}
    .hero-stats{display:flex;gap:28px;margin-top:34px;flex-wrap:wrap}
    .hero-stat-item strong{display:block;font-size:26px;font-weight:800;color:#fff}
    .hero-stat-item small{font-size:12px;color:rgba(255,255,255,.75)}
    .hero-cards{display:flex;flex-direction:column;gap:14px}
    .hero-card{background:rgba(255,255,255,.12);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.22);border-radius:14px;padding:18px;color:#fff}
    .hero-card-label{font-size:9px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;opacity:.75;margin-bottom:6px}
    .hero-card-title{font-size:15px;font-weight:700;margin-bottom:4px}
    .hero-card-sub{font-size:12px;opacity:.82}
    .hero-card-badges{display:flex;gap:6px;margin-top:10px;flex-wrap:wrap}
    .hc-badge{border-radius:20px;padding:3px 10px;font-size:10px;font-weight:700}
    .hc-g{background:rgba(100,200,120,.25);color:#b7f4c3;border:1px solid rgba(100,200,120,.35)}
    .hc-gold{background:rgba(240,192,96,.22);color:#fde68a;border:1px solid rgba(240,192,96,.35)}
    section{padding:72px 0}
    .section-wrap{max-width:1280px;margin:0 auto;padding:0 28px}
    .section-head{text-align:center;margin-bottom:46px}
    .section-head h2{font-size:34px;font-weight:800;margin-bottom:12px}
    .section-head p{font-size:15px;color:var(--muted);max-width:620px;margin:0 auto}
    .obj-section{background:var(--cream)}
    .obj-box{background:var(--white);border-radius:16px;border:1px solid var(--border);box-shadow:var(--shadow-m);overflow:hidden}
    .obj-header{background:linear-gradient(135deg,var(--green-dk),var(--green-lt));padding:28px 36px;color:#fff}
    .obj-header h3{font-size:21px;font-weight:800;margin-bottom:8px;color:#fff}
    .obj-body{padding:28px 36px}
    .obj-list{list-style:none;display:flex;flex-direction:column;gap:16px}
    .obj-item{display:flex;gap:14px;align-items:flex-start}
    .obj-num{width:34px;height:34px;border-radius:50%;background:var(--green-soft);color:var(--green);display:grid;place-items:center;font-size:12px;font-weight:800;flex-shrink:0}
    .users-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:22px}
    .user-card{border-radius:16px;border:1px solid var(--border);box-shadow:var(--shadow-s);overflow:hidden;background:var(--white);display:flex;flex-direction:column}
    .user-card-photo{height:185px;object-fit:cover;width:100%}
    .user-card-body{padding:20px;flex:1;display:flex;flex-direction:column}
    .user-card-body .role-label{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--green);margin-bottom:6px}
    .user-card-body h3{font-size:17px;font-weight:800;margin-bottom:8px}
    .user-card-body p{font-size:13px;color:var(--muted);line-height:1.6;flex:1}
    .user-card-body .login-role-btn{margin-top:14px;width:100%}
    .hiw-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:28px}
    .hiw-step{text-align:center;padding:24px 18px}
    .hiw-num{width:50px;height:50px;border-radius:50%;background:var(--green);color:#fff;display:grid;place-items:center;font-size:20px;font-weight:800;margin:0 auto 14px}
    .cta-section{background:linear-gradient(135deg,var(--green-dk),var(--green-lt));padding:70px 0;text-align:center;color:#fff}
    .cta-section h2{font-size:32px;font-weight:800;color:#fff;margin-bottom:12px}
    footer{background:var(--ink);color:rgba(255,255,255,.78);padding:28px 18px;text-align:center;font-size:13px}
    footer strong{color:#fff}
    .auth-tabs{display:grid;grid-template-columns:1fr 1fr;background:var(--cream);border-radius:8px;padding:4px;margin-bottom:16px}
    .auth-tab{border:0;background:transparent;padding:9px;font-size:13px;font-weight:600;color:var(--muted);border-radius:6px}
    .auth-tab.active{background:#fff;color:var(--green);box-shadow:0 1px 4px rgba(0,0,0,.08)}
    .role-picker{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:16px}
    .role-choice{border:1.5px solid var(--border);border-radius:8px;padding:10px 4px;text-align:center;cursor:pointer;position:relative}
    .role-choice input{position:absolute;opacity:0;width:0;height:0}
    .role-choice svg{width:22px;height:22px;display:block;margin:0 auto 4px;color:var(--muted)}
    .role-choice strong{display:block;font-size:11px;font-weight:700;color:var(--muted)}
    .role-choice.active{border-color:var(--green);background:var(--green-soft)}
    .role-choice.active svg,.role-choice.active strong{color:var(--green)}
    .yeti-container{position:relative;width:116px;height:116px;margin:0 auto 10px;border-radius:50%;pointer-events:none}
    .yeti-container>div{position:relative;width:100%;height:0;overflow:hidden;border-radius:50%;padding-bottom:100%}
    .yeti-container .mySVG{position:absolute;left:0;top:0;width:100%;height:100%}
    .yeti-container::after{content:"";position:absolute;inset:0;z-index:10;border:2.5px solid var(--green);border-radius:50%}
    .yeti-show-pw-toggle{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--muted);margin-top:8px;cursor:pointer}
    .yeti-show-pw-toggle input{width:15px;height:15px;accent-color:var(--green)}
    @media(max-width:900px){
      .hero-content{grid-template-columns:1fr;padding:96px 18px 48px;gap:28px}
      .hero-h1{font-size:34px}
      .hiw-grid{grid-template-columns:1fr}
      .section-wrap{padding:0 18px}
      .land-nav-inner{padding:0 16px}
      .obj-header,.obj-body{padding:22px 20px}
      .role-picker{grid-template-columns:repeat(2,1fr)}
    }
    @media(max-width:480px){
      .land-brand-text small{display:none}
      .btn-land-login,.btn-land-join{padding:8px 12px;font-size:12px}
      .hero-h1{font-size:29px}
      .hero-cta .btn{width:100%}
      .hero-stats{gap:18px}
      .section-head h2{font-size:25px}
    }
  </style>
</head>
<body>
  <nav class="land-nav" id="landNav">
    <div class="land-nav-inner">
      <a href="<?= site_url('/') ?>" class="land-brand">
        <div class="land-brand-mark">
          <svg viewBox="0 0 48 48" fill="none">
            <path d="M24 40V18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M24 27c-9 0-14-4-14-11 8 0 13 3 14 11Z" fill="#EAA023"/>
            <path d="M24 20c1-8 6-12 14-12 0 7-5 12-14 12Z" fill="currentColor"/>
          </svg>
        </div>
        <div class="land-brand-text">
          <strong>A.N.I.H.A.N.</strong>
          <small>Harvests &amp; Livestock Connected</small>
        </div>
      </a>
      <div class="land-nav-actions">
        <?php if (! empty($user)): ?>
          <a href="<?= site_url(role_home_path($user['role_code'])) ?>" class="btn-land-join">Open Dashboard</a>
        <?php else: ?>
          <button type="button" class="btn-land-login" onclick="openRoleLogin('farmer', false)">Log in</button>
          <button type="button" class="btn-land-join" onclick="openRoleLogin('farmer', true)">Register</button>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <div>
        <div class="hero-eyebrow">Isulan, Sultan Kudarat Agricultural Network</div>
        <h1 class="hero-h1">Good food.<br>Fairer prices.<br><span>Connected harvests.</span></h1>
        <p class="hero-desc">A.N.I.H.A.N. connects Filipino farmers, barangay agri-workers, and local suppliers through a centralized harvest marketplace — with barangay-regulated pricing, listing selling periods, and direct Supplier Pickup.</p>
        <div class="hero-cta">
          <button type="button" class="btn btn-lg" style="background:#f0c060;color:#3a2800;font-weight:800" onclick="openRoleLogin('supplier', true)">Register as Supplier</button>
          <button type="button" class="btn btn-lg" style="background:rgba(255,255,255,.15);color:#fff;border:1.5px solid rgba(255,255,255,.4)" onclick="openRoleLogin('farmer', false)">Sign In</button>
        </div>
        <div class="hero-stats">
          <div class="hero-stat-item"><strong><?= (int) ($farmerCount + $supplierCount) ?>+</strong><small>Active farmers &amp; suppliers</small></div>
          <div class="hero-stat-item"><strong><?= (int) $activeCount ?> Live</strong><small>Active harvest listings</small></div>
          <div class="hero-stat-item"><strong>Pickup Only</strong><small>Direct farm-gate collection</small></div>
        </div>
      </div>

      <div class="hero-cards">
        <?php foreach ($heroListings as $item): ?>
          <div class="hero-card">
            <div class="hero-card-label">Active Listing &bull; <?= esc($item['category_name']) ?></div>
            <div class="hero-card-title"><?= esc($item['product_name']) ?> &mdash; <?= esc($item['barangay_name']) ?>, <?= esc($item['municipality_name']) ?></div>
            <div class="hero-card-sub">
              Selling: <?= esc($item['selling_start_date']) ?> to <?= esc($item['selling_end_date']) ?> &bull;
              <?php if ($item['pricing_method'] === 'per_kg_liveweight'): ?>
                <?= format_php((float) $item['unit_price']) ?>/kg &times; <?= number_format((float) $item['livestock_weight_kg'], 1) ?>kg = <?= format_php((float) $item['display_unit_price']) ?>/head
              <?php else: ?>
                <?= format_php((float) $item['unit_price']) ?> / <?= esc($item['unit_label']) ?>
              <?php endif; ?>
              &bull; <?= (int) $item['available_qty'] ?> available
            </div>
            <div class="hero-card-badges">
              <span class="hc-badge hc-g">Supplier Pickup Only</span>
              <span class="hc-badge hc-gold">Order Limit: <?= (int) $item['min_order_qty'] ?>&ndash;<?= (int) $item['max_order_qty'] ?> <?= esc($item['unit_label']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="obj-section" id="objectives">
    <div class="section-wrap">
      <div class="section-head">
        <div class="eyebrow">Platform Capabilities</div>
        <h2>Project Objectives of A.N.I.H.A.N.</h2>
        <p>Built for Filipino agriculture with normalized barangay pricing, selling periods, order quantity limits, and Supplier Pickup coordination.</p>
      </div>
      <div class="obj-box">
        <div class="obj-header">
          <h3>General Objective</h3>
          <p>To streamline the local produce supply chain by connecting farmers, barangay agri-workers, and verified suppliers through a centralized marketplace with fair barangay pricing and direct farm-gate pickup.</p>
        </div>
        <div class="obj-body">
          <ul class="obj-list">
            <li class="obj-item"><span class="obj-num">01</span><div><strong>Barangay-Based Pricing &amp; Automatic Total Calculation</strong><p>Agri-Workers set product prices per barangay. Agricultural crops calculate by kg or sack, livestock calculates automatically from liveweight (kg) &times; price/kg, and eggs calculate per egg without weight measurement.</p></div></li>
            <li class="obj-item"><span class="obj-num">02</span><div><strong>Inclusive Assistance for Low-Literacy Farmers</strong><p>Agri-Workers register low-literacy farmers, manage barangay pricing, and assist with harvest listings using secure Pass Codes.</p></div></li>
            <li class="obj-item"><span class="obj-num">03</span><div><strong>Automated Selling Period Management</strong><p>Every product listing specifies start and end selling dates. Expired listings automatically close and leave active marketplace displays.</p></div></li>
            <li class="obj-item"><span class="obj-num">04</span><div><strong>Supplier Pickup Only &amp; Farmer Order Control</strong><p>Suppliers select a preferred pickup date and collect directly from the farm gate, while farmers accept or reject orders on pickup review.</p></div></li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <section id="users" style="background:var(--cream);padding-top:10px">
    <div class="section-wrap">
      <div class="section-head">
        <div class="eyebrow">Target Users</div>
        <h2>Who Uses A.N.I.H.A.N.?</h2>
        <p>Four role-tailored portals optimized for both desktop and phone screens.</p>
      </div>
      <div class="users-grid">
        <div class="user-card">
          <img class="user-card-photo" src="https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=600&q=80" alt="Farmer" loading="lazy">
          <div class="user-card-body">
            <div class="role-label">Farmer / Grower</div>
            <h3>Magsasaka — Sell Your Harvest</h3>
            <p>Post crops, livestock, and eggs with min/max order limits and selling dates. Accept or reject supplier pickup orders.</p>
            <button type="button" class="btn btn-primary login-role-btn" onclick="openRoleLogin('farmer', false)">Log in as Farmer</button>
          </div>
        </div>
        <div class="user-card">
          <img class="user-card-photo" src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=600&q=80" alt="Supplier" loading="lazy">
          <div class="user-card-body">
            <div class="role-label">Supplier</div>
            <h3>Supplier — Direct Farm Pickup</h3>
            <p>Browse active barangay harvests, respect min/max order limits, choose a preferred pickup date, and collect directly from farmers.</p>
            <button type="button" class="btn btn-primary login-role-btn" onclick="openRoleLogin('supplier', false)">Log in as Supplier</button>
          </div>
        </div>
        <div class="user-card">
          <img class="user-card-photo" src="https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=600&q=80" alt="Agri-Worker" loading="lazy">
          <div class="user-card-body">
            <div class="role-label">Barangay Agri-Worker</div>
            <h3>Agri-Worker — Accounts &amp; Pricing</h3>
            <p>Create accounts for farmers with low literacy levels, set product prices per barangay, and monitor assisted farmer pickups.</p>
            <button type="button" class="btn btn-primary login-role-btn" onclick="openRoleLogin('ag_worker', false)">Log in as Agri-Worker</button>
          </div>
        </div>
        <div class="user-card" style="border-top:4px solid var(--green)">
          <img class="user-card-photo" src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=600&q=80" alt="LGU Admin" loading="lazy">
          <div class="user-card-body">
            <div class="role-label">LGU Agriculture Office</div>
            <h3>LGU Admin — Surveillance</h3>
            <p>Approve accounts, monitor 3 predictive over-harvest graphs, and supervise municipal supplier pickup distribution.</p>
            <button type="button" class="btn btn-primary login-role-btn" onclick="openRoleLogin('lgu_admin', false)">Log in as LGU Admin</button>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="how-it-works" style="background:#fff">
    <div class="section-wrap">
      <div class="section-head">
        <div class="eyebrow">Platform Workflow</div>
        <h2>How A.N.I.H.A.N. Works</h2>
      </div>
      <div class="hiw-grid">
        <div class="hiw-step">
          <div class="hiw-num">1</div>
          <h3>Agri-Worker Sets Barangay Prices</h3>
          <p>Barangay prices are set per crop unit (kg/sack), livestock weight/kg, or per egg. Farmers list products with selling start/end dates and min/max order quantities.</p>
        </div>
        <div class="hiw-step">
          <div class="hiw-num">2</div>
          <h3>Suppliers Order for Pickup</h3>
          <p>Suppliers select quantities within min/max limits, pick a preferred pickup date, and get automatic total price calculation.</p>
        </div>
        <div class="hiw-step">
          <div class="hiw-num">3</div>
          <h3>Farmer Accepts &amp; Hands Over</h3>
          <p>On pickup coordination, the farmer accepts or rejects the order. Accepted orders progress cleanly to farm-gate collection.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="cta-section">
    <div class="section-wrap">
      <h2>Ready to Join the Network?</h2>
      <p style="opacity:.9;margin-bottom:24px">Connect farmers, barangay agri-workers, and verified suppliers across all 17 barangays of Isulan, Sultan Kudarat.</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <button type="button" class="btn btn-lg" style="background:#f0c060;color:#3a2800;font-weight:800" onclick="openRoleLogin('farmer', true)">Register as Farmer</button>
        <button type="button" class="btn btn-lg" style="background:rgba(255,255,255,.15);color:#fff;border:1.5px solid rgba(255,255,255,.45)" onclick="openRoleLogin('supplier', true)">Register as Supplier</button>
      </div>
    </div>
  </section>

  <footer>
    <strong>A.N.I.H.A.N.</strong> — Agricultural Network for Innovative Harvest Allocation &amp; Navigation<br>
    <span>Built for Filipino farmers, agri-workers, suppliers, and local agriculture offices. &copy; 2026</span>
  </footer>

  <!-- AUTH MODAL -->
  <div class="modal-backdrop hidden" id="authModal">
    <div class="modal-box" style="max-width:480px">
      <div class="modal-head">
        <h2 id="authModalTitle">Log in to Your Account</h2>
        <button type="button" class="modal-close" data-close-modal>&times;</button>
      </div>
      <div class="modal-body">
        <div class="yeti-container" id="yetiContainer">
          <div>
            <svg class="mySVG" id="yetiSVG" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 200 200">
              <defs><circle id="armMaskPath" cx="100" cy="100" r="100"/></defs>
              <clipPath id="armMask"><use href="#armMaskPath" xlink:href="#armMaskPath" overflow="visible"/></clipPath>
              <circle cx="100" cy="100" r="100" fill="#a9ddf3"/>
              <g class="yeti-body">
                <path class="yeti-bodyBGchanged" style="display:none" fill="#FFFFFF" d="M200,122h-35h-14.9V72c0-27.6-22.4-50-50-50s-50,22.4-50,50v50H35.8H0l0,91h200L200,122z"/>
                <path class="yeti-bodyBGnormal" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="#FFFFFF" d="M200,158.5c0-20.2-14.8-36.5-35-36.5h-14.9V72.8c0-27.4-21.7-50.4-49.1-50.8c-28-0.5-50.9,22.1-50.9,50v50 H35.8C16,122,0,138,0,157.8L0,213h200L200,158.5z"/>
                <path fill="#DDF1FA" d="M100,156.4c-22.9,0-43,11.1-54.1,27.7c15.6,10,34.2,15.9,54.1,15.9s38.5-5.8,54.1-15.9 C143,167.5,122.9,156.4,100,156.4z"/>
              </g>
              <g class="yeti-earL">
                <g class="yeti-outerEarL" fill="#ddf1fa" stroke="#3a5e77" stroke-width="2.5">
                  <circle cx="47" cy="83" r="11.5"/>
                  <path d="M46.3 78.9c-2.3 0-4.1 1.9-4.1 4.1 0 2.3 1.9 4.1 4.1 4.1" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <g class="yeti-earHairL">
                  <rect x="51" y="64" fill="#FFFFFF" width="15" height="35"/>
                  <path d="M53.4 62.8C48.5 67.4 45 72.2 42.8 77c3.4-.1 6.8-.1 10.1.1-4 3.7-6.8 7.6-8.2 11.6 2.1 0 4.2 0 6.3.2-2.6 4.1-3.8 8.3-3.7 12.5 1.2-.7 3.4-1.4 5.2-1.9" fill="#fff" stroke="#3a5e77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
              </g>
              <g class="yeti-earR">
                <g class="yeti-outerEarR">
                  <circle fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" cx="153" cy="83" r="11.5"/>
                  <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M153.7,78.9 c2.3,0,4.1,1.9,4.1,4.1c0,2.3-1.9,4.1-4.1,4.1"/>
                </g>
                <g class="yeti-earHairR">
                  <rect x="134" y="64" fill="#FFFFFF" width="15" height="35"/>
                  <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M146.6,62.8 c4.9,4.6,8.4,9.4,10.6,14.2c-3.4-0.1-6.8-0.1-10.1,0.1c4,3.7,6.8,7.6,8.2,11.6c-2.1,0-4.2,0-6.3,0.2c2.6,4.1,3.8,8.3,3.7,12.5 c-1.2-0.7-3.4-1.4-5.2-1.9"/>
                </g>
              </g>
              <path class="yeti-chin" d="M84.1 121.6c2.7 2.9 6.1 5.4 9.8 7.5l.9-4.5c2.9 2.5 6.3 4.8 10.2 6.5 0-1.9-.1-3.9-.2-5.8 3 1.2 6.2 2 9.7 2.5-.3-2.1-.7-4.1-1.2-6.1" fill="none" stroke="#3a5e77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              <path class="yeti-face" fill="#DDF1FA" d="M134.5,46v35.5c0,21.815-15.446,39.5-34.5,39.5s-34.5-17.685-34.5-39.5V46"/>
              <path class="yeti-hair" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M81.457,27.929 c1.755-4.084,5.51-8.262,11.253-11.77c0.979,2.565,1.883,5.14,2.712,7.723c3.162-4.265,8.626-8.27,16.272-11.235 c-0.737,3.293-1.588,6.573-2.554,9.837c4.857-2.116,11.049-3.64,18.428-4.156c-2.403,3.23-5.021,6.391-7.852,9.474"/>
              <g class="yeti-eyebrow">
                <path fill="#FFFFFF" d="M138.142,55.064c-4.93,1.259-9.874,2.118-14.787,2.599c-0.336,3.341-0.776,6.689-1.322,10.037 c-4.569-1.465-8.909-3.222-12.996-5.226c-0.98,3.075-2.07,6.137-3.267,9.179c-5.514-3.067-10.559-6.545-15.097-10.329 c-1.806,2.889-3.745,5.73-5.816,8.515c-7.916-4.124-15.053-9.114-21.296-14.738l1.107-11.768h73.475V55.064z"/>
                <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M63.56,55.102 c6.243,5.624,13.38,10.614,21.296,14.738c2.071-2.785,4.01-5.626,5.816-8.515c4.537,3.785,9.583,7.263,15.097,10.329 c1.197-3.043,2.287-6.104,3.267-9.179c4.087,2.004,8.427,3.761,12.996,5.226c0.545-3.348,0.986-6.696,1.322-10.037 c4.913-0.481,9.857-1.34,14.787-2.599"/>
              </g>
              <g class="yeti-eyeL">
                <circle cx="85.5" cy="78.5" r="3.5" fill="#3a5e77"/>
                <circle cx="84" cy="76" r="1" fill="#fff"/>
              </g>
              <g class="yeti-eyeR">
                <circle cx="114.5" cy="78.5" r="3.5" fill="#3a5e77"/>
                <circle cx="113" cy="76" r="1" fill="#fff"/>
              </g>
              <g class="yeti-mouth">
                <path class="yeti-mouthBG" fill="#617E92" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8 c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2 c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
                <path style="display:none" class="yeti-mouthSmallBG" fill="#617E92" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8 c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2 c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
                <path style="display:none" class="yeti-mouthMediumBG" d="M95,104.2c-4.5,0-8.2-3.7-8.2-8.2v-2c0-1.2,1-2.2,2.2-2.2h22c1.2,0,2.2,1,2.2,2.2v2 c0,4.5-3.7,8.2-8.2,8.2H95z"/>
                <path style="display:none" class="yeti-mouthLargeBG" d="M100 110.2c-9 0-16.2-7.3-16.2-16.2 0-2.3 1.9-4.2 4.2-4.2h24c2.3 0 4.2 1.9 4.2 4.2 0 9-7.2 16.2-16.2 16.2z" fill="#617e92" stroke="#3a5e77" stroke-linejoin="round" stroke-width="2.5"/>
                <defs>
                  <path id="yetiMouthMaskPath" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8 c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2 c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
                </defs>
                <clipPath id="yetiMouthMask"><use href="#yetiMouthMaskPath" xlink:href="#yetiMouthMaskPath" overflow="visible"/></clipPath>
                <g clip-path="url(#yetiMouthMask)">
                  <g class="yeti-tongue">
                    <circle cx="100" cy="107" r="8" fill="#cc4a6c"/>
                    <ellipse cx="100" cy="100.5" rx="3" ry="1.5" opacity=".1" fill="#fff"/>
                  </g>
                </g>
                <path clip-path="url(#yetiMouthMask)" class="yeti-tooth" style="fill:#FFFFFF" d="M106,97h-4c-1.1,0-2-0.9-2-2v-2h8v2C108,96.1,107.1,97,106,97z"/>
                <path class="yeti-mouthOutline" fill="none" stroke="#3A5E77" stroke-width="2.5" stroke-linejoin="round" d="M100.2,101c-0.4,0-1.4,0-1.8,0c-2.7-0.3-5.3-1.1-8-2.5c-0.7-0.3-0.9-1.2-0.6-1.8 c0.2-0.5,0.7-0.7,1.2-0.7c0.2,0,0.5,0.1,0.6,0.2c3,1.5,5.8,2.3,8.6,2.3s5.7-0.7,8.6-2.3c0.2-0.1,0.4-0.2,0.6-0.2 c0.5,0,1,0.3,1.2,0.7c0.4,0.7,0.1,1.5-0.6,1.9c-2.6,1.4-5.3,2.2-7.9,2.5C101.7,101,100.5,101,100.2,101z"/>
              </g>
              <path class="yeti-nose" d="M97.7 79.9h4.7c1.9 0 3 2.2 1.9 3.7l-2.3 3.3c-.9 1.3-2.9 1.3-3.8 0l-2.3-3.3c-1.3-1.6-.2-3.7 1.8-3.7z" fill="#3a5e77"/>
              <g class="yeti-arms" clip-path="url(#armMask)">
                <g class="yeti-armL" style="visibility:hidden">
                  <polygon fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" points="121.3,98.4 111,59.7 149.8,49.3 169.8,85.4"/>
                  <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M134.4,53.5l19.3-5.2c2.7-0.7,5.4,0.9,6.1,3.5v0c0.7,2.7-0.9,5.4-3.5,6.1l-10.3,2.8"/>
                  <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M150.9,59.4l26-7c2.7-0.7,5.4,0.9,6.1,3.5v0c0.7,2.7-0.9,5.4-3.5,6.1l-21.3,5.7"/>
                  <g class="yeti-twoFingers">
                    <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M158.3,67.8l23.1-6.2c2.7-0.7,5.4,0.9,6.1,3.5v0c0.7,2.7-0.9,5.4-3.5,6.1l-23.1,6.2"/>
                    <path fill="#A9DDF3" d="M180.1,65l2.2-0.6c1.1-0.3,2.2,0.3,2.4,1.4v0c0.3,1.1-0.3,2.2-1.4,2.4l-2.2,0.6L180.1,65z"/>
                    <path fill="#DDF1FA" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" d="M160.8,77.5l19.4-5.2c2.7-0.7,5.4,0.9,6.1,3.5v0c0.7,2.7-0.9,5.4-3.5,6.1l-18.3,4.9"/>
                    <path fill="#A9DDF3" d="M178.8,75.7l2.2-0.6c1.1-0.3,2.2,0.3,2.4,1.4v0c0.3,1.1-0.3,2.2-1.4,2.4l-2.2,0.6L178.8,75.7z"/>
                  </g>
                  <path fill="#A9DDF3" d="M175.5,55.9l2.2-0.6c1.1-0.3,2.2,0.3,2.4,1.4v0c0.3,1.1-0.3,2.2-1.4,2.4l-2.2,0.6L175.5,55.9z"/>
                  <path fill="#A9DDF3" d="M152.1,50.4l2.2-0.6c1.1-0.3,2.2,0.3,2.4,1.4v0c0.3,1.1-0.3,2.2-1.4,2.4l-2.2,0.6L152.1,50.4z"/>
                  <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M123.5,97.8 c-41.4,14.9-84.1,30.7-108.2,35.5L1.2,81c33.5-9.9,71.9-16.5,111.9-21.8"/>
                  <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M108.5,60.4 c7.7-5.3,14.3-8.4,22.8-13.2c-2.4,5.3-4.7,10.3-6.7,15.1c4.3,0.3,8.4,0.7,12.3,1.3c-4.2,5-8.1,9.6-11.5,13.9 c3.1,1.1,6,2.4,8.7,3.8c-1.4,2.9-2.7,5.8-3.9,8.5c2.5,3.5,4.6,7.2,6.3,11c-4.9-0.8-9-0.7-16.2-2.7"/>
                  <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M94.5,103.8 c-0.6,4-3.8,8.9-9.4,14.7c-2.6-1.8-5-3.7-7.2-5.7c-2.5,4.1-6.6,8.8-12.2,14c-1.9-2.2-3.4-4.5-4.5-6.9c-4.4,3.3-9.5,6.9-15.4,10.8 c-0.2-3.4,0.1-7.1,1.1-10.9"/>
                  <path fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M97.5,63.9 c-1.7-2.4-5.9-4.1-12.4-5.2c-0.9,2.2-1.8,4.3-2.5,6.5c-3.8-1.8-9.4-3.1-17-3.8c0.5,2.3,1.2,4.5,1.9,6.8c-5-0.6-11.2-0.9-18.4-1 c2,2.9,0.9,3.5,3.9,6.2"/>
                </g>
                <g class="yeti-armR" style="visibility:hidden">
                  <path fill="#ddf1fa" stroke="#3a5e77" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="2.5" d="M265.4 97.3l10.4-38.6-38.9-10.5-20 36.1z"/>
                  <path fill="#ddf1fa" stroke="#3a5e77" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="2.5" d="M252.4 52.4L233 47.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l10.3 2.8M226 76.4l-19.4-5.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l18.3 4.9M228.4 66.7l-23.1-6.2c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l23.1 6.2M235.8 58.3l-26-7c-2.7-.7-5.4.9-6.1 3.5-.7 2.7.9 5.4 3.5 6.1l21.3 5.7"/>
                  <path fill="#a9ddf3" d="M207.9 74.7l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM206.7 64l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM211.2 54.8l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8zM234.6 49.4l-2.2-.6c-1.1-.3-2.2.3-2.4 1.4-.3 1.1.3 2.2 1.4 2.4l2.2.6 1-3.8z"/>
                  <path fill="#fff" stroke="#3a5e77" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M263.3 96.7c41.4 14.9 84.1 30.7 108.2 35.5l14-52.3C352 70 313.6 63.5 273.6 58.1"/>
                  <path fill="#fff" stroke="#3a5e77" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M278.2 59.3l-18.6-10 2.5 11.9-10.7 6.5 9.9 8.7-13.9 6.4 9.1 5.9-13.2 9.2 23.1-.9M284.5 100.1c-.4 4 1.8 8.9 6.7 14.8 3.5-1.8 6.7-3.6 9.7-5.5 1.8 4.2 5.1 8.9 10.1 14.1 2.7-2.1 5.1-4.4 7.1-6.8 4.1 3.4 9 7 14.7 11 1.2-3.4 1.8-7 1.7-10.9M314 66.7s5.4-5.7 12.6-7.4c1.7 2.9 3.3 5.7 4.9 8.6 3.8-2.5 9.8-4.4 18.2-5.7.1 3.1.1 6.1 0 9.2 5.5-1 12.5-1.6 20.8-1.9-1.4 3.9-2.5 8.4-2.5 8.4"/>
                </g>
              </g>
            </svg>
          </div>
        </div>

        <div class="auth-tabs">
          <button type="button" class="auth-tab active" id="tabLogin" onclick="setAuthMode('login')">Log in</button>
          <button type="button" class="auth-tab" id="tabReg" onclick="setAuthMode('register')">Registration</button>
        </div>

        <div class="role-picker" id="rolePicker">
          <label class="role-choice active" id="rc-farmer" onclick="selectRole('farmer')">
            <input type="radio" name="role_ui" value="farmer" checked>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22V12"/><path d="M12 16c-5 0-8-2.5-8-6.5 4.5 0 7.5 2 8 6.5Z"/><path d="M12 12c.5-4.5 3.5-7 8-7 0 4-3 7-8 7Z"/></svg>
            <strong>Farmer</strong>
          </label>
          <label class="role-choice" id="rc-supplier" onclick="selectRole('supplier')">
            <input type="radio" name="role_ui" value="supplier">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
            <strong>Supplier</strong>
          </label>
          <label class="role-choice" id="rc-ag_worker" onclick="selectRole('ag_worker')">
            <input type="radio" name="role_ui" value="ag_worker">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            <strong>Agri-Worker</strong>
          </label>
          <label class="role-choice" id="rc-lgu_admin" onclick="selectRole('lgu_admin')">
            <input type="radio" name="role_ui" value="lgu_admin">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
            <strong>LGU Admin</strong>
          </label>
        </div>

        <form id="authForm" method="post" action="<?= site_url('auth/login') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="role_code" id="authRoleCode" value="farmer">

          <div class="form-group hidden" id="nameGroup">
            <label for="authName">Full Name</label>
            <input type="text" name="full_name" id="authName" placeholder="e.g. Juan Dela Cruz">
          </div>

          <div class="form-group">
            <label for="authEmail">Email or Mobile Number</label>
            <input type="text" name="identifier" id="authEmail" placeholder="Enter your email or mobile number" required value="" autocomplete="off">
          </div>

          <div class="form-group">
            <label for="authPass">Password</label>
            <input type="password" name="password" id="authPass" placeholder="Enter password" required value="" autocomplete="current-password">
            <label class="yeti-show-pw-toggle" id="yetiShowPwToggle">
              <input type="checkbox" id="yetiShowPwCheck"> Show password
            </label>
          </div>

          <div id="regBlock" class="hidden">
            <div style="background:#fdfbf7;border:1.5px solid var(--border);border-radius:10px;padding:12px;margin-bottom:12px">
              <div style="font-size:12px;font-weight:700;margin-bottom:8px;color:var(--ink)">Address / Isulan Barangay Location</div>
              <div class="form-row">
                <div class="form-group" style="margin-bottom:8px">
                  <label>Purok / Street</label>
                  <input type="text" name="purok" id="authPurok" placeholder="e.g. Purok 4">
                </div>
                <div class="form-group" style="margin-bottom:8px">
                  <label>Barangay (Isulan Only)</label>
                  <select name="barangay_id" id="authBarangay">
                    <?php foreach ($barangays as $b): ?>
                      <option value="<?= (int) $b['id'] ?>"><?= esc($b['barangay_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="margin-bottom:8px">
                  <label>Municipality</label>
                  <input type="text" name="municipality" id="authMunicipality" value="Isulan" readonly style="background:var(--cream)">
                </div>
                <div class="form-group" style="margin-bottom:8px">
                  <label>Province</label>
                  <input type="text" name="province" id="authProvince" value="Sultan Kudarat" readonly style="background:var(--cream)">
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="authNote">RSBSA / Business Note (optional)</label>
              <input type="text" name="notes" id="authNote" placeholder="e.g. RSBSA #03-49-08-004 or Market Stall">
            </div>
          </div>

          <div style="background:var(--cream);border:1px solid var(--border);border-radius:8px;padding:8px 12px;font-size:11px;color:var(--muted);margin-bottom:12px">
            Demo accounts: <strong>juan@anihan.ph</strong> (Farmer), <strong>maria@anihan.ph</strong> (Supplier), <strong>enrique@anihan.ph</strong> (Agri-Worker) — password: <code>password123</code> | <strong>admin@anihan.ph</strong> — password: <code>admin123</code>
          </div>

          <button class="btn btn-primary btn-full btn-lg" type="submit" id="authSubmitBtn">Log in &amp; Open Dashboard</button>
        </form>
      </div>
    </div>
  </div>

  <div id="toastEl" class="toast-notif"></div>

  <script>
    var DEMO_CREDS = {
      farmer:    { email: 'juan@anihan.ph',    pass: 'password123', muni: 'Isulan' },
      supplier:  { email: 'maria@anihan.ph',   pass: 'password123', muni: 'Isulan' },
      ag_worker: { email: 'enrique@anihan.ph', pass: 'password123', muni: 'Isulan' },
      lgu_admin: { email: 'admin@anihan.ph',   pass: 'admin123',    muni: 'Isulan' }
    };

    var _authMode = 'login';
    var _selectedRole = 'farmer';

    function openRoleLogin(role, isRegister) {
      setAuthMode(isRegister ? 'register' : 'login');
      selectRole(isRegister && role === 'lgu_admin' ? 'farmer' : (role || 'farmer'));
      openModal('authModal');
    }

    function setAuthMode(mode) {
      _authMode = mode;
      var isReg = mode === 'register';
      document.getElementById('rolePicker').style.display = isReg ? 'grid' : 'none';
      document.getElementById('tabLogin').classList.toggle('active', !isReg);
      document.getElementById('tabReg').classList.toggle('active', isReg);
      document.getElementById('nameGroup').classList.toggle('hidden', !isReg);
      document.getElementById('regBlock').classList.toggle('hidden', !isReg);
      document.getElementById('authName').required = isReg;
      document.getElementById('authRoleCode').value = isReg ? _selectedRole : '';
      document.getElementById('rc-lgu_admin').style.display = isReg ? 'none' : 'block';
      document.getElementById('authModalTitle').textContent = isReg ? 'Account Registration' : 'Log in to Your Account';
      document.getElementById('authSubmitBtn').textContent = isReg ? 'Complete Registration' : 'Log in & Open Dashboard';
      document.getElementById('authForm').action = isReg ? '<?= site_url('auth/register') ?>' : '<?= site_url('auth/login') ?>';

      if (isReg && _selectedRole === 'lgu_admin') {
        selectRole('farmer');
      } else {
        updateDemoInputs();
      }
    }

    function selectRole(role) {
      _selectedRole = role;
      document.getElementById('authRoleCode').value = _authMode === 'register' ? role : '';
      document.querySelectorAll('.role-choice').forEach(function (el) { el.classList.remove('active'); });
      var target = document.getElementById('rc-' + role);
      if (target) target.classList.add('active');
      updateDemoInputs();
    }

    function updateDemoInputs() {
      var emailEl = document.getElementById('authEmail');
      var passEl = document.getElementById('authPass');
      var muniEl = document.getElementById('authMunicipality');
      var cfg = DEMO_CREDS[_selectedRole] || DEMO_CREDS.farmer;

      emailEl.value = '';
      passEl.value = '';
      if (_authMode === 'login') {
        emailEl.placeholder = 'Enter your email or mobile number';
      } else {
        emailEl.placeholder = 'Enter your email or mobile number';
        if (muniEl) muniEl.value = cfg.muni;
      }
    }

    window.addEventListener('scroll', function () {
      var nav = document.getElementById('landNav');
      if (nav) nav.classList.toggle('scrolled', window.scrollY > 40);
    });
  </script>

  <!-- YETI INTERACTIVE ANIMATION SCRIPT -->
  <script>
  (function () {
    var yetiBlinking = null;
    var yetiEyeScale = 1;
    var yetiEyesCovered = false;
    var yetiActiveEl = null;
    var yetiShowPwClicked = false;
    var hasMorphPlugin = false;

    function getYetiEls() {
      return {
        mySVG:        document.getElementById('yetiContainer'),
        twoFingers:   document.querySelector('.yeti-twoFingers'),
        armL:         document.querySelector('.yeti-armL'),
        armR:         document.querySelector('.yeti-armR'),
        eyeL:         document.querySelector('.yeti-eyeL'),
        eyeR:         document.querySelector('.yeti-eyeR'),
        nose:         document.querySelector('.yeti-nose'),
        mouth:        document.querySelector('.yeti-mouth'),
        mouthBG:      document.querySelector('.yeti-mouthBG'),
        mouthSmallBG: document.querySelector('.yeti-mouthSmallBG'),
        mouthMediumBG:document.querySelector('.yeti-mouthMediumBG'),
        mouthLargeBG: document.querySelector('.yeti-mouthLargeBG'),
        mouthMaskPath:document.getElementById('yetiMouthMaskPath'),
        mouthOutline: document.querySelector('.yeti-mouthOutline'),
        tooth:        document.querySelector('.yeti-tooth'),
        tongue:       document.querySelector('.yeti-tongue'),
        chin:         document.querySelector('.yeti-chin'),
        face:         document.querySelector('.yeti-face'),
        eyebrow:      document.querySelector('.yeti-eyebrow'),
        outerEarL:    document.querySelector('.yeti-outerEarL'),
        outerEarR:    document.querySelector('.yeti-outerEarR'),
        earHairL:     document.querySelector('.yeti-earHairL'),
        earHairR:     document.querySelector('.yeti-earHairR'),
        hair:         document.querySelector('.yeti-hair'),
        bodyBG:       document.querySelector('.yeti-bodyBGnormal'),
        bodyBGchanged:document.querySelector('.yeti-bodyBGchanged'),
        email:        document.getElementById('authEmail'),
        password:     document.getElementById('authPass'),
        showPwCheck:  document.getElementById('yetiShowPwCheck'),
        showPwToggle: document.getElementById('yetiShowPwToggle')
      };
    }

    function getPos(el) {
      if (!el) return { x: 0, y: 0 };
      var rect = el.getBoundingClientRect();
      return { x: rect.left + window.scrollX, y: rect.top + window.scrollY };
    }

    function getAngle(x1, y1, x2, y2) { return Math.atan2(y1 - y2, x1 - x2); }
    function randInt(max) { return Math.floor(Math.random() * max); }

    function setMouthShape(els, targetShape, shapeIndex) {
      if (!targetShape) return;
      if (hasMorphPlugin) {
        gsap.to([els.mouthBG, els.mouthOutline, els.mouthMaskPath], 0.8, {
          morphSVG: targetShape,
          shapeIndex: shapeIndex || 'auto',
          ease: 'expo.out'
        });
      } else {
        var d = targetShape.getAttribute('d');
        [els.mouthBG, els.mouthOutline, els.mouthMaskPath].forEach(function (node) {
          if (node && d) node.setAttribute('d', d);
        });
      }
    }

    function startYetiBlinking(els, delay) {
      if (yetiBlinking) { yetiBlinking.kill(); yetiBlinking = null; }
      delay = delay ? randInt(delay) + 1 : 1;
      yetiBlinking = gsap.to([els.eyeL, els.eyeR], 0.1, {
        delay: delay, scaleY: 0, yoyo: true, repeat: 1,
        transformOrigin: 'center center',
        onComplete: function () { startYetiBlinking(els, 8); }
      });
    }

    function yetiCoverEyes(els) {
      gsap.killTweensOf([els.armL, els.armR]);
      gsap.set([els.armL, els.armR], { visibility: 'visible' });
      gsap.to(els.armL, 0.45, { x: -93, y: 10, rotation: 0, ease: 'quad.out' });
      gsap.to(els.armR, 0.45, { x: -93, y: 10, rotation: 0, ease: 'quad.out', delay: 0.1 });
      if (hasMorphPlugin && els.bodyBGchanged) {
        gsap.to(els.bodyBG, 0.45, { morphSVG: els.bodyBGchanged, ease: 'quad.out' });
      }
      yetiEyesCovered = true;
    }

    function yetiUncoverEyes(els) {
      gsap.killTweensOf([els.armL, els.armR]);
      gsap.to(els.armL, 1.0, { y: 220, ease: 'quad.out' });
      gsap.to(els.armL, 1.0, { rotation: 105, ease: 'quad.out', delay: 0.1 });
      gsap.to(els.armR, 1.0, { y: 220, ease: 'quad.out' });
      gsap.to(els.armR, 1.0, {
        rotation: -105, ease: 'quad.out', delay: 0.1,
        onComplete: function () {
          if (!yetiEyesCovered) gsap.set([els.armL, els.armR], { visibility: 'hidden' });
        }
      });
      if (hasMorphPlugin) {
        gsap.to(els.bodyBG, 0.45, { morphSVG: els.bodyBG, ease: 'quad.out' });
      }
      yetiEyesCovered = false;
    }

    function yetiResetFace(els) {
      gsap.to([els.eyeL, els.eyeR], 0.8, { x: 0, y: 0, ease: 'expo.out' });
      gsap.to(els.nose, 0.8, { x: 0, y: 0, rotation: 0, scaleX: 1, scaleY: 1, ease: 'expo.out' });
      gsap.to(els.mouth, 0.8, { x: 0, y: 0, rotation: 0, ease: 'expo.out' });
      gsap.to(els.chin, 0.8, { x: 0, y: 0, scaleY: 1, ease: 'expo.out' });
      gsap.to([els.face, els.eyebrow], 0.8, { x: 0, y: 0, skewX: 0, ease: 'expo.out' });
      gsap.to([els.outerEarL, els.outerEarR, els.earHairL, els.earHairR, els.hair], 0.8, { x: 0, y: 0, scaleY: 1, ease: 'expo.out' });
    }

    function yetiSpreadFingers(els) {
      gsap.to(els.twoFingers, 0.35, { transformOrigin: 'bottom left', rotation: 30, x: -9, y: -2, ease: 'power2.inOut' });
    }

    function yetiCloseFingers(els) {
      gsap.to(els.twoFingers, 0.35, { transformOrigin: 'bottom left', rotation: 0, x: 0, y: 0, ease: 'power2.inOut' });
    }

    function yetiCalcFaceMove(els) {
      var email = els.email;
      if (!email || !els.mySVG || !els.mySVG.offsetWidth) return;
      var svgCoords = getPos(els.mySVG);
      var emailCoords = getPos(email);
      var screenCenter = svgCoords.x + (els.mySVG.offsetWidth / 2);
      var emailScrollMax = email.scrollWidth || email.offsetWidth;

      var carPos = email.selectionEnd != null ? email.selectionEnd : email.value.length;
      var div = document.createElement('div');
      var span = document.createElement('span');
      var copyStyle = getComputedStyle(email);
      [].forEach.call(copyStyle, function (p) { div.style[p] = copyStyle[p]; });
      div.style.position = 'absolute';
      div.style.visibility = 'hidden';
      div.style.whiteSpace = 'pre';
      document.body.appendChild(div);
      div.textContent = email.value.substr(0, carPos);
      span.textContent = email.value.substr(carPos) || '.';
      div.appendChild(span);

      var eyeLCoords = { x: svgCoords.x + 84, y: svgCoords.y + 76 };
      var eyeRCoords = { x: svgCoords.x + 113, y: svgCoords.y + 76 };
      var noseCoords = { x: svgCoords.x + 97, y: svgCoords.y + 81 };
      var mouthCoords = { x: svgCoords.x + 100, y: svgCoords.y + 100 };

      var cpos = getPos(span);
      var relCaretX = Math.min(emailScrollMax, Math.max(0, cpos.x - emailCoords.x));
      var caretX = emailCoords.x + relCaretX;
      var dFromC = screenCenter - caretX;

      var ey = emailCoords.y + 25;
      var eyeLAngle = getAngle(eyeLCoords.x, eyeLCoords.y, caretX, ey);
      var eyeRAngle = getAngle(eyeRCoords.x, eyeRCoords.y, caretX, ey);
      var noseAngle = getAngle(noseCoords.x, noseCoords.y, caretX, ey);
      var mouthAngle = getAngle(mouthCoords.x, mouthCoords.y, caretX, ey);

      var eyeLX = Math.cos(eyeLAngle) * 20, eyeLY = Math.sin(eyeLAngle) * 10;
      var eyeRX = Math.cos(eyeRAngle) * 20, eyeRY = Math.sin(eyeRAngle) * 10;
      var noseX = Math.cos(noseAngle) * 23, noseY = Math.sin(noseAngle) * 10;
      var mouthX = Math.cos(mouthAngle) * 23, mouthY = Math.sin(mouthAngle) * 10;
      var mouthR = Math.cos(mouthAngle) * 6;
      var chinX = mouthX * 0.8, chinY = mouthY * 0.5;
      var chinS = 1 - ((dFromC * 0.15) / 100);
      if (chinS > 1) { chinS = 1 - (chinS - 1); if (chinS < 0.5) chinS = 0.5; }
      var faceX = mouthX * 0.3, faceY = mouthY * 0.4;
      var faceSkew = Math.cos(mouthAngle) * 5;
      var eyebrowSkew = Math.cos(mouthAngle) * 25;
      var outerEarX = Math.cos(mouthAngle) * 4, outerEarY = Math.cos(mouthAngle) * 5;
      var hairX = Math.cos(mouthAngle) * 6;

      gsap.to(els.eyeL, 0.8, { x: -eyeLX, y: -eyeLY, ease: 'expo.out' });
      gsap.to(els.eyeR, 0.8, { x: -eyeRX, y: -eyeRY, ease: 'expo.out' });
      gsap.to(els.nose, 0.8, { x: -noseX, y: -noseY, rotation: mouthR, transformOrigin: 'center center', ease: 'expo.out' });
      gsap.to(els.mouth, 0.8, { x: -mouthX, y: -mouthY, rotation: mouthR, transformOrigin: 'center center', ease: 'expo.out' });
      gsap.to(els.chin, 0.8, { x: -chinX, y: -chinY, scaleY: chinS, ease: 'expo.out' });
      gsap.to(els.face, 0.8, { x: -faceX, y: -faceY, skewX: -faceSkew, transformOrigin: 'center top', ease: 'expo.out' });
      gsap.to(els.eyebrow, 0.8, { x: -faceX, y: -faceY, skewX: -eyebrowSkew, transformOrigin: 'center top', ease: 'expo.out' });
      gsap.to(els.outerEarL, 0.8, { x: outerEarX, y: -outerEarY, ease: 'expo.out' });
      gsap.to(els.outerEarR, 0.8, { x: outerEarX, y: outerEarY, ease: 'expo.out' });
      gsap.to(els.earHairL, 0.8, { x: -outerEarX, y: -outerEarY, ease: 'expo.out' });
      gsap.to(els.earHairR, 0.8, { x: -outerEarX, y: outerEarY, ease: 'expo.out' });
      gsap.to(els.hair, 0.8, { x: hairX, scaleY: 1.2, transformOrigin: 'center bottom', ease: 'expo.out' });
      document.body.removeChild(div);
    }

    function yetiOnEmailInput(els) {
      yetiCalcFaceMove(els);
      var v = els.email.value || '';
      if (v.length > 0) {
        if (v.indexOf('@') !== -1) {
          setMouthShape(els, els.mouthLargeBG);
          gsap.to(els.tooth, 0.8, { x: 3, y: -2, ease: 'expo.out' });
          gsap.to(els.tongue, 0.8, { y: 2, ease: 'expo.out' });
          gsap.to([els.eyeL, els.eyeR], 0.8, { scaleX: 0.65, scaleY: 0.65, ease: 'expo.out', transformOrigin: 'center center' });
          yetiEyeScale = 0.65;
        } else {
          setMouthShape(els, els.mouthMediumBG, 8);
          gsap.to(els.tooth, 0.8, { x: 0, y: 0, ease: 'expo.out' });
          gsap.to(els.tongue, 0.8, { x: 0, y: 1, ease: 'expo.out' });
          gsap.to([els.eyeL, els.eyeR], 0.8, { scaleX: 0.85, scaleY: 0.85, ease: 'expo.out', transformOrigin: 'center center' });
          yetiEyeScale = 0.85;
        }
      } else {
        setMouthShape(els, els.mouthSmallBG, 9);
        gsap.to(els.tooth, 0.8, { x: 0, y: 0, ease: 'expo.out' });
        gsap.to(els.tongue, 0.8, { y: 0, ease: 'expo.out' });
        gsap.to([els.eyeL, els.eyeR], 0.8, { scaleX: 1, scaleY: 1, ease: 'expo.out', transformOrigin: 'center center' });
        yetiEyeScale = 1;
      }
    }

    window.initYeti = function () {
      if (typeof gsap === 'undefined') {
        setTimeout(window.initYeti, 100);
        return;
      }
      if (typeof MorphSVGPlugin !== 'undefined' && !hasMorphPlugin) {
        try { gsap.registerPlugin(MorphSVGPlugin); hasMorphPlugin = true; } catch (e) { hasMorphPlugin = false; }
      }
      var els = getYetiEls();
      if (!els.mySVG || !els.email || !els.password) return;

      yetiEyeScale = 1;
      yetiEyesCovered = false;
      yetiActiveEl = null;
      yetiShowPwClicked = false;

      gsap.set(els.armL, { x: -93, y: 220, rotation: 105, transformOrigin: 'top left', visibility: 'hidden' });
      gsap.set(els.armR, { x: -93, y: 220, rotation: -105, transformOrigin: 'top right', visibility: 'hidden' });
      gsap.set(els.mouth, { transformOrigin: 'center center' });
      yetiCloseFingers(els);
      if (els.showPwCheck) {
        els.showPwCheck.checked = false;
        els.password.type = 'password';
      }

      if (!els.email.dataset.yetiBound) {
        els.email.dataset.yetiBound = '1';
        els.email.addEventListener('focus', function () {
          yetiActiveEl = 'email';
          yetiOnEmailInput(els);
        });
        els.email.addEventListener('input', function () { yetiOnEmailInput(els); });
        els.email.addEventListener('click', function () { yetiOnEmailInput(els); });
        els.email.addEventListener('keyup', function () { yetiOnEmailInput(els); });
        els.email.addEventListener('blur', function () {
          yetiActiveEl = null;
          setTimeout(function () { if (yetiActiveEl !== 'email') yetiResetFace(els); }, 100);
        });

        els.password.addEventListener('focus', function () {
          yetiActiveEl = 'password';
          if (!yetiEyesCovered) yetiCoverEyes(els);
        });
        els.password.addEventListener('blur', function () {
          yetiActiveEl = null;
          setTimeout(function () {
            if (yetiActiveEl !== 'toggle' && yetiActiveEl !== 'password') yetiUncoverEyes(els);
          }, 100);
        });

        if (els.showPwCheck) {
          els.showPwCheck.addEventListener('focus', function () {
            yetiActiveEl = 'toggle';
            if (!yetiEyesCovered) yetiCoverEyes(els);
          });
          els.showPwCheck.addEventListener('blur', function () {
            yetiActiveEl = null;
            if (!yetiShowPwClicked) {
              setTimeout(function () {
                if (yetiActiveEl !== 'password' && yetiActiveEl !== 'toggle') yetiUncoverEyes(els);
              }, 100);
            }
          });
          els.showPwCheck.addEventListener('change', function () {
            if (els.showPwCheck.checked) {
              els.password.type = 'text';
              if (!yetiEyesCovered) yetiCoverEyes(els);
              yetiSpreadFingers(els);
            } else {
              els.password.type = 'password';
              yetiCloseFingers(els);
            }
          });
          els.showPwCheck.addEventListener('mousedown', function () { yetiShowPwClicked = true; });
          els.showPwCheck.addEventListener('mouseup', function () { yetiShowPwClicked = false; });
        }
      }

      yetiResetFace(els);
      startYetiBlinking(els, 4);
    };

    document.addEventListener('DOMContentLoaded', function () {
      var origOpenModal = window.openModal;
      if (typeof origOpenModal === 'function') {
        window.openModal = function (id) {
          origOpenModal(id);
          if (id === 'authModal') {
            setTimeout(window.initYeti, 80);
          }
        };
      }
      var authModalEl = document.getElementById('authModal');
      if (authModalEl && !authModalEl.classList.contains('hidden')) {
        setTimeout(window.initYeti, 80);
      }
    });
  })();
  </script>

  <?php if (session()->getFlashdata('success')): ?>
    <script>document.addEventListener('DOMContentLoaded', function(){ showToast(<?= json_encode((string) session()->getFlashdata('success')) ?>, 'success'); });</script>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <script>document.addEventListener('DOMContentLoaded', function(){ showToast(<?= json_encode((string) session()->getFlashdata('error')) ?>, 'error'); openModal('authModal'); });</script>
  <?php endif; ?>
</body>
</html>
