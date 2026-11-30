<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تتبّع الباص | BusTrack</title>
<meta name="description" content="تتبّع حافلات الجامعة مباشرة، اعرف وقت الوصول، وأبلغ السائق بانتظارك.">
<meta name="theme-color" content="#2457df">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/landing.css">
</head>
<body>

<header class="nav" id="nav">
  <div class="container nav-inner">
    <a class="brand" href="#top">
      <span class="brand-mark">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="3"/><path d="M3 11h18M7 17v2M17 17v2"/><circle cx="7.5" cy="14" r=".6" fill="currentColor"/><circle cx="16.5" cy="14" r=".6" fill="currentColor"/></svg>
      </span>
      <span class="brand-name">BusTrack</span>
    </a>
    <nav class="nav-links" id="navLinks">
      <a href="#top" data-i18n="nav_home">الرئيسية</a>
      <a href="#how" data-i18n="nav_how">كيف يعمل</a>
      <a href="#roles" data-i18n="nav_roles">الأدوار</a>
      <a href="#features" data-i18n="nav_features">المميزات</a>
      <a href="#contact" data-i18n="nav_contact">تواصل معنا</a>
    </nav>
    <div class="nav-actions">
      <button class="lang-btn" id="langBtn" type="button">English</button>
      <a class="btn btn-primary btn-sm" href="/login" data-i18n="nav_login">تسجيل الدخول</a>
      <button class="burger" id="burger" type="button" aria-label="menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main id="top">

<section class="hero">
  <div class="hero-bg"></div>
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="badge"><i class="dot"></i><span data-i18n="hero_badge">تتبّع مباشر لحافلات الجامعة</span></span>
      <h1 data-i18n="hero_title">اعرف أين الباص،<br><em>قبل أن تصل.</em></h1>
      <p class="lead" data-i18n="hero_sub">شاهد حركة الباص مباشرة على الخريطة، واعرف كم تبقّى على وصوله، وأبلغ السائق بانتظارك بضغطة واحدة.</p>
      <div class="hero-cta">
        <a class="btn btn-primary" href="/login" data-i18n="hero_cta1">ابدأ كطالب</a>
        <a class="btn btn-ghost" href="/login" data-i18n="hero_cta2">دخول السائق والإدارة</a>
      </div>
      <ul class="trust">
        <li><b>3</b><span data-i18n="trust1">واجهات مخصّصة</span></li>
        <li><b>Live</b><span data-i18n="trust2">موقع لحظي</span></li>
        <li><b>1</b><span data-i18n="trust3">ضغطة للتنبيه</span></li>
      </ul>
    </div>

    <div class="hero-visual">
      <div class="map-card">
        <svg viewBox="0 0 520 440" class="map-svg" aria-hidden="true">
          <defs>
            <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="1"/></pattern>
          </defs>
          <rect width="520" height="440" fill="url(#grid)"/>
          <path d="M40 360 C120 360 130 240 220 240 S330 120 400 120 L480 80" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="14" stroke-linecap="round"/>
          <path id="route" d="M40 360 C120 360 130 240 220 240 S330 120 400 120 L480 80" fill="none" stroke="#bceb54" stroke-width="4" stroke-dasharray="2 10" stroke-linecap="round"/>
          <g>
            <circle cx="40" cy="360" r="9" fill="#fff"/><circle cx="40" cy="360" r="4" fill="#2457df"/>
            <circle cx="220" cy="240" r="9" fill="#fff"/><circle cx="220" cy="240" r="4" fill="#2457df"/>
            <circle cx="480" cy="80" r="12" fill="#bceb54"/><circle cx="480" cy="80" r="5" fill="#132653"/>
          </g>
          <g class="pulse-wrap">
            <circle cx="220" cy="240" r="18" fill="none" stroke="#bceb54" stroke-width="2" class="pulse"/>
            <circle cx="220" cy="240" r="18" fill="none" stroke="#bceb54" stroke-width="2" class="pulse p2"/>
          </g>
          <g>
            <g>
              <circle r="22" fill="#bceb54" opacity=".25"/>
              <circle r="15" fill="#bceb54"/>
              <rect x="-8" y="-6" width="16" height="11" rx="2.5" fill="#132653"/>
              <rect x="-6" y="-4" width="12" height="4" rx="1" fill="#bceb54"/>
              <animateMotion dur="14s" repeatCount="indefinite" rotate="0"><mpath href="#route"/></animateMotion>
            </g>
          </g>
        </svg>

        <div class="float f1">
          <span class="ico ok">✓</span>
          <div><b data-i18n="f1_t">وصل الباص خلال ٤ دقائق</b><small data-i18n="f1_s">طبربور ← الجامعة</small></div>
        </div>
        <div class="float f2">
          <span class="ico warn">!</span>
          <div><b data-i18n="f2_t">طالب ينتظر على مسارك</b><small data-i18n="f2_s">تنبيه للسائق على الخريطة</small></div>
        </div>
        <div class="float f3">
          <span class="ico seat">18</span>
          <div><b data-i18n="f3_t">18 من 25 مقعدًا</b><small data-i18n="f3_s">سعة الباص الحالية</small></div>
        </div>
      </div>
    </div>
  </div>
  <a class="scroll-hint" href="#how"><span data-i18n="scroll">مرّر</span><i></i></a>
</section>

<section class="marquee" aria-hidden="true">
  <div class="marquee-track">
    <span>طبربور ← الجامعة</span><span>الجبيهة ← الجامعة</span><span>ماركا ← الجامعة</span><span>صويلح ← الجامعة</span><span>الوحدات ← الجامعة</span><span>خلدا ← الجامعة</span>
    <span>طبربور ← الجامعة</span><span>الجبيهة ← الجامعة</span><span>ماركا ← الجامعة</span><span>صويلح ← الجامعة</span><span>الوحدات ← الجامعة</span><span>خلدا ← الجامعة</span>
  </div>
</section>

<section class="section" id="how">
  <div class="container">
    <div class="sec-head reveal">
      <span class="eyebrow" data-i18n="how_eyebrow">كيف يعمل</span>
      <h2 data-i18n="how_title">ثلاث خطوات، وباص واحد.</h2>
    </div>
    <div class="steps">
      <article class="step reveal">
        <span class="step-num">01</span>
        <h3 data-i18n="s1_t">اختر باصك</h3>
        <p data-i18n="s1_p">اختر الباص الذي أنشأته الإدارة لمسارك، وشاهد حالته واسم سائقه فورًا.</p>
      </article>
      <article class="step reveal">
        <span class="step-num">02</span>
        <h3 data-i18n="s2_t">تابعه مباشرة</h3>
        <p data-i18n="s2_p">راقب حركة الباص على الخريطة واعرف الوقت المتبقي ليصل إليك.</p>
      </article>
      <article class="step reveal">
        <span class="step-num">03</span>
        <h3 data-i18n="s3_t">اضغط «بانتظار الباص»</h3>
        <p data-i18n="s3_p">يصل التنبيه إلى السائق ويظهر كعلامة على خريطته، فلا يفوتك الباص.</p>
      </article>
    </div>
  </div>
</section>

<section class="stats">
  <div class="container stats-grid">
    <div class="stat reveal"><b class="count" data-to="3">0</b><span data-i18n="st1">أدوار: طالب وسائق ومدير</span></div>
    <div class="stat reveal"><b class="count" data-to="25">0</b><span data-i18n="st2">مقعدًا لكل باص (مثال)</span></div>
    <div class="stat reveal"><b class="count" data-to="1">0</b><span data-i18n="st3">ضغطة لإبلاغ السائق</span></div>
    <div class="stat reveal"><b class="count" data-to="100" data-suffix="%">0</b><span data-i18n="st4">مسارات محدّدة مسبقًا</span></div>
  </div>
</section>

<section class="section showcase">
  <div class="container showcase-grid">
    <div class="phone-wrap reveal">
      <div class="phone">
        <div class="phone-top"><span>9:41</span><span class="notch"></span><span>●●●</span></div>
        <div class="phone-body">
          <p class="hello" data-i18n="ph_hello">أهلًا، أين باصك اليوم؟</p>
          <div class="field"><i class="f-dot a"></i><span data-i18n="ph_from">طبربور</span></div>
          <div class="field"><i class="f-dot b"></i><span data-i18n="ph_to">الجامعة</span></div>
          <div class="bus-row active">
            <div class="avatar">B1</div>
            <div class="grow"><b data-i18n="ph_b1">باص طبربور</b><small data-i18n="ph_d1">السائق: محمد · يصل بعد 4 د</small></div>
            <span class="tag go" data-i18n="ph_live">مباشر</span>
          </div>
          <div class="bus-row">
            <div class="avatar alt">B2</div>
            <div class="grow"><b data-i18n="ph_b2">باص الجبيهة</b><small data-i18n="ph_d2">السائق: خالد · 25/25</small></div>
            <span class="tag full" data-i18n="ph_full">ممتلئ</span>
          </div>
          <button class="wait-btn" type="button" data-i18n="ph_wait">بانتظار الباص</button>
        </div>
      </div>
    </div>

    <div class="showcase-copy reveal">
      <span class="eyebrow" data-i18n="sc_eyebrow">للطالب</span>
      <h2 data-i18n="sc_title">لا مزيد من الوقوف<br>في انتظار باص ممتلئ.</h2>
      <p class="lead" data-i18n="sc_p">يسجّل السائق كل طالب يصعد، وعندما تمتلئ سعة الباص تظهر عبارة «ممتلئ» في شاشة الطالب فلا ينتظره أحد دون فائدة.</p>
      <ul class="checks">
        <li data-i18n="sc_l1">الوقت المتبقي للوصول يتحدّث لحظيًا</li>
        <li data-i18n="sc_l2">حالة الباص واسم السائق دائمًا أمامك</li>
        <li data-i18n="sc_l3">تعليقات تصل مباشرة إلى الإدارة</li>
      </ul>
      <a class="btn btn-primary" href="/login" data-i18n="sc_cta">جرّب شاشة الطالب</a>
    </div>
  </div>
</section>

<section class="section alt" id="roles">
  <div class="container">
    <div class="sec-head reveal">
      <span class="eyebrow" data-i18n="roles_eyebrow">ثلاث واجهات</span>
      <h2 data-i18n="roles_title">لكل مستخدم شاشته.</h2>
      <p class="lead" data-i18n="roles_sub">لكل دور تسجيل دخول وملف شخصي خاص به، وواجهة تناسب مهامه.</p>
    </div>
    <div class="roles">
      <article class="role reveal">
        <div class="role-ico">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
        </div>
        <h3 data-i18n="r1_t">الطالب</h3>
        <ul>
          <li data-i18n="r1_a">يشاهد الباص يتحرك مباشرة</li>
          <li data-i18n="r1_b">يعرف الوقت المتبقي للوصول</li>
          <li data-i18n="r1_c">يضغط «بانتظار الباص»</li>
          <li data-i18n="r1_d">يكتب تعليقًا للإدارة</li>
        </ul>
        <a href="/login" class="link" data-i18n="r_open">افتح الواجهة ←</a>
      </article>
      <article class="role featured reveal">
        <div class="role-ico">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3v6.5M12 14.5V21M3.5 9.5l6 1.5M14.5 13l6 1.5"/></svg>
        </div>
        <h3 data-i18n="r2_t">السائق</h3>
        <ul>
          <li data-i18n="r2_a">يرى مساره وسعة الباص وجدول رحلاته</li>
          <li data-i18n="r2_b">يستلم تنبيه الطالب المنتظر على الخريطة</li>
          <li data-i18n="r2_c">يسجّل الركاب حتى تمتلئ السعة</li>
          <li data-i18n="r2_d">يرى أقرب سائق وهاتفه</li>
        </ul>
        <a href="/login" class="link" data-i18n="r_open">افتح الواجهة ←</a>
      </article>
      <article class="role reveal">
        <div class="role-ico">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 4.5 3.2 8 8 9 4.8-1 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <h3 data-i18n="r3_t">المدير</h3>
        <ul>
          <li data-i18n="r3_a">يتابع الباصات المباشرة على الخريطة</li>
          <li data-i18n="r3_b">ينشئ المسارات والباصات ويعيّن السائقين</li>
          <li data-i18n="r3_c">يحدّد جدول الرحلات للسائقين</li>
          <li data-i18n="r3_d">يقرأ تعليقات الطلاب ويكتب تعليقاته</li>
        </ul>
        <a href="/login" class="link" data-i18n="r_open">افتح الواجهة ←</a>
      </article>
    </div>
  </div>
</section>

<section class="section" id="features">
  <div class="container">
    <div class="sec-head reveal">
      <span class="eyebrow" data-i18n="ft_eyebrow">لماذا BusTrack</span>
      <h2 data-i18n="ft_title">كل ما تحتاجه رحلتك، في مكان واحد.</h2>
    </div>
    <div class="features">
      <article class="feature reveal"><span class="f-ico">◎</span><h3 data-i18n="ft1_t">خريطة مباشرة</h3><p data-i18n="ft1_p">موقع الباص يتحدّث لحظيًا للطالب والمدير.</p></article>
      <article class="feature reveal"><span class="f-ico">⏱</span><h3 data-i18n="ft2_t">وقت الوصول</h3><p data-i18n="ft2_p">اعرف كم تبقّى ليصل الباص إلى موقعك.</p></article>
      <article class="feature reveal"><span class="f-ico">✋</span><h3 data-i18n="ft3_t">زر الانتظار</h3><p data-i18n="ft3_p">ضغطة واحدة تُظهر علامة تنبيه على خريطة السائق.</p></article>
      <article class="feature reveal"><span class="f-ico">▣</span><h3 data-i18n="ft4_t">حالة السعة</h3><p data-i18n="ft4_p">عند امتلاء الباص تظهر عبارة «ممتلئ» للطلاب.</p></article>
      <article class="feature reveal"><span class="f-ico">⇢</span><h3 data-i18n="ft5_t">مسارات محدّدة</h3><p data-i18n="ft5_p">تنشئها الإدارة وتظهر للسائق المعيَّن عليها.</p></article>
      <article class="feature reveal"><span class="f-ico">✉</span><h3 data-i18n="ft6_t">تعليقات للإدارة</h3><p data-i18n="ft6_p">صوت الطالب يصل مباشرة إلى لوحة التحكم.</p></article>
    </div>
  </div>
</section>

<section class="cta" id="contact">
  <div class="container cta-inner reveal">
    <h2 data-i18n="cta_title">جاهز للانطلاق؟</h2>
    <p data-i18n="cta_p">افتح التطبيق، اختر باصك، وتابعه حتى يصل إليك.</p>
    <div class="hero-cta center">
      <a class="btn btn-accent" href="/login" data-i18n="cta_b1">ابدأ الآن</a>
      <a class="btn btn-outline-light" href="mailto:hello@example.com" data-i18n="cta_b2">تحدّث إلينا</a>
    </div>
  </div>
</section>

</main>

<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="brand light" href="#top"><span class="brand-mark">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="3"/><path d="M3 11h18M7 17v2M17 17v2"/></svg>
      </span><span class="brand-name">BusTrack</span></a>
      <p data-i18n="ft_about">نظام لتتبّع حافلات الجامعة مباشرة، يربط الطالب والسائق والإدارة في مكان واحد.</p>
    </div>
    <div>
      <h4 data-i18n="fh1">المشروع</h4>
      <a href="#how" data-i18n="nav_how">كيف يعمل</a>
      <a href="#roles" data-i18n="nav_roles">الأدوار</a>
      <a href="#features" data-i18n="nav_features">المميزات</a>
    </div>
    <div>
      <h4 data-i18n="fh2">الدخول</h4>
      <a href="/login" data-i18n="fl_student">واجهة الطالب</a>
      <a href="/login" data-i18n="fl_driver">واجهة السائق</a>
      <a href="/login" data-i18n="fl_admin">لوحة الإدارة</a>
    </div>
    <div>
      <h4 data-i18n="fh3">تواصل</h4>
      <a href="mailto:hello@example.com">hello@example.com</a>
      <span data-i18n="fl_city">عمّان، الأردن</span>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© 2026 BusTrack</span>
    <span data-i18n="fl_note">مشروع تخرّج</span>
  </div>
</footer>

<script src="/landing.js"></script>
</body>
</html>
