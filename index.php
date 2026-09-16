<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=mintatobbi;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'logo_url' LIMIT 1");
    $row = $stmt->fetch();
    $logo_url = ($row && $row['setting_value']) ? htmlspecialchars($row['setting_value']) : '';
} catch (Exception $e) {
    $logo_url = '';
}

function logoHtml($logo_url, $svgFill = '#3061c7') {
    if ($logo_url) {
        return '<img src="' . $logo_url . '" alt="Logó" style="height:44px;width:auto;object-fit:contain;display:block;">';
    }
    return '<span class="logo-icon"><svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="24" cy="24" r="20" fill="' . $svgFill . '"/>
        <circle cx="24" cy="24" r="14" fill="#ff8c42"/>
        <circle cx="24" cy="24" r="8" fill="#43b581"/>
        <path d="M30 10L38 18" stroke="#ffc843" stroke-width="3" stroke-linecap="round"/>
        <path d="M10 30L18 38" stroke="#ff6b9d" stroke-width="3" stroke-linecap="round"/>
        <circle cx="36" cy="36" r="4" fill="#9b6dff"/>
    </svg></span>';
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url=fooldal.html">
    <title>Átirányítás...</title>
    <meta name="description" content="Mint a többi ember Alapítvány honlapja – Minden segítség esély, támogass bennünket!">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Decorative floating shapes (globally visible) -->
    <div class="floating-shapes" aria-hidden="true">
        <div class="fshape fshape-1"></div>
        <div class="fshape fshape-2"></div>
        <div class="fshape fshape-3"></div>
        <div class="fshape fshape-4"></div>
        <div class="fshape fshape-5"></div>
        <div class="fshape fshape-6"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <a href="#" class="nav-logo">
                <?= logoHtml($logo_url, '#3061c7') ?>
                <span class="logo-text">Mint a többi ember<span class="logo-sub">Alapítvány</span></span>
            </a>
            <ul class="nav-links" id="navLinks">
                <li><a href="#about">Rolunk</a></li>
                <li><a href="#programs">Programok</a></li>
                <li><a href="#news">Hirek</a></li>
                <li><a href="#contact">Kapcsolat</a></li>
                <li><a href="#" class="nav-btn">Tamogatok</a></li>
            </ul>
            <button class="nav-toggle" id="navToggle" aria-label="Menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="hero">
        <div class="hero-bg">
            <div class="hero-blob hero-blob-1"></div>
            <div class="hero-blob hero-blob-2"></div>
            <div class="hero-blob hero-blob-3"></div>
            <div class="hero-blob hero-blob-4"></div>
            <div class="hero-blob hero-blob-5"></div>
        </div>
        <div class="container hero-container">
            <div class="hero-content">
                <div class="hero-badge">
                    <span class="badge-dot"></span>
                    Alapitvanyunk
                </div>
                <h1 class="hero-title">
                    ,,Minden segitseg <span class="text-rainbow">esely</span> &mdash; tamogass bennunket!"
                </h1>
                <p class="hero-subtitle">
                    Olyan vilagban elunk, ahol egy-egy kis segitseggel hatalmas valtozas erheto el.
                    Celunk, hogy eselyt adjunk mindazoknak, akik tamogatasra szorulnak.
                </p>
                <div class="hero-actions">
                    <a href="#programs" class="btn btn-primary">Ismerd meg tevékenységünket</a>
                    <a href="#support" class="btn btn-orange">Tamogass minket</a>
                </div>
                <div class="hero-stats">
                    <div class="stat stat-blue">
                        <span class="stat-number" data-target="150">0</span>
                        <span class="stat-label">Segitett csalad</span>
                    </div>
                    <div class="stat stat-orange">
                        <span class="stat-number" data-target="25">0</span>
                        <span class="stat-label">Rendezveny</span>
                    </div>
                    <div class="stat stat-green">
                        <span class="stat-number" data-target="10">0</span>
                        <span class="stat-label">Ev tapasztalat</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="hero-card">
                    <div class="hero-card-rainbow"></div>
                    <blockquote class="hero-quote">
                        <p>&bdquo;Amit a teknősbéka nem tud megtenni szárazon, azt alighanem megteszi a vízben.&rdquo;</p>
                        <cite>&mdash; Jules Verne: A rejtelmes sziget</cite>
                    </blockquote>
                </div>
            </div>
        </div>
        <div class="hero-scroll">
            <a href="#about" class="scroll-indicator">
                <span>Tudj meg többet</span>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M12 5v14M5 12l7 7 7-7"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- About Section -->
    <section class="section about" id="about">
        <div class="container">
            <div class="section-header">
                <span class="section-tag tag-blue">Rolunk</span>
                <h2 class="section-title">Kik vagyunk es mit csinalunk?</h2>
                <p class="section-desc">Alapítványunk célja, hogy segítséget nyújtsunk azoknak, akik a leginkább rászorulnak, és közösségi programokon keresztül építsük a kapcsolatokat.</p>
            </div>
            <div class="about-grid">
                <div class="about-card card-blue" data-animate>
                    <div class="about-icon-wrap icon-blue">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M24 4l6 12h14l-11 8 4 14-13-9-13 9 4-14L4 16h14z"/>
                        </svg>
                    </div>
                    <h3>Közösségépítés</h3>
                    <p>Rendezvények és programok szervezésével erősítjük a helyi közösséget.</p>
                </div>
                <div class="about-card card-orange" data-animate>
                    <div class="about-icon-wrap icon-orange">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <circle cx="24" cy="16" r="8"/>
                            <path d="M8 44c0-8.8 7.2-16 16-16s16 7.2 16 16"/>
                            <path d="M32 20l4-4 4 4M8 20l4-4 4 4"/>
                        </svg>
                    </div>
                    <h3>Segítségnyújtás</h3>
                    <p>Családok és egyének támogatása különböző programjaink révén.</p>
                </div>
                <div class="about-card card-green" data-animate>
                    <div class="about-icon-wrap icon-green">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <path d="M24 4v8M24 36v8M4 24h8M36 24h8"/>
                            <circle cx="24" cy="24" r="8"/>
                            <path d="M10 10l6 6M32 32l6 6M10 38l6-6M32 16l6-6"/>
                        </svg>
                    </div>
                    <h3>Természetvédelem</h3>
                    <p>Természetvédelmi táborok szervezése a fiatal generáció számára.</p>
                </div>
                <div class="about-card card-purple" data-animate>
                    <div class="about-icon-wrap icon-purple">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 8h24v32H12z"/>
                            <path d="M8 40h32M18 16h12M18 22h12M18 28h8"/>
                        </svg>
                    </div>
                    <h3>Oktatás</h3>
                    <p>Oktatási programok és workshopok a tudás megosztása érdekében.</p>
                </div>
                <div class="about-card card-pink" data-animate>
                    <div class="about-icon-wrap icon-pink">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <path d="M24 44c-11 0-20-9-20-20S13 4 24 4s20 9 20 20"/>
                            <path d="M30 18c-3-4-9-4-12 0s-3 10 0 14 9 4 12 0"/>
                            <path d="M24 14v6l4 2"/>
                        </svg>
                    </div>
                    <h3>Felvilágosítás</h3>
                    <p>Figyelemfelkeltés fontos társadalmi és környezetvédelmi kérdésekben.</p>
                </div>
                <div class="about-card card-yellow" data-animate>
                    <div class="about-icon-wrap icon-yellow">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6v10l-4 4h16l-4-4V6"/>
                            <path d="M12 34h24M16 42h16"/>
                            <path d="M20 20v14M28 20v14"/>
                        </svg>
                    </div>
                    <h3>Partnerség</h3>
                    <p>Együttműködés más szervezetekkel a nagyobb hatás eléréséért.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Programs Section -->
    <section class="section programs" id="programs">
        <div class="container">
            <div class="section-header">
                <span class="section-tag tag-green">Programjaink</span>
                <h2 class="section-title">Főbb tevékenységeink</h2>
                <p class="section-desc">Alapítványunk különböző programokon keresztül nyújt segítséget és építi a közösséget.</p>
            </div>
            <div class="programs-grid">
                <div class="program-card program-orange" data-animate>
                    <div class="program-card-content">
                        <h3>Civil rendezvények</h3>
                        <p>Részvétel helyi fesztiválokon és civil szervezetek programjain.</p>
                        <a href="#" class="program-link">
                            Bővebben
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
                <div class="program-card program-purple" data-animate>
                    <div class="program-card-content">
                        <h3>Közösségi programok</h3>
                        <p>Közösségépítő és szociális programok szervezése a helyi lakosság számára.</p>
                        <a href="#" class="program-link">
                            Bővebben
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quote Section -->
    <section class="section quote-section">
        <div class="container">
            <div class="quote-block" data-animate>
                <div class="quote-rainbow-line"></div>
                <svg class="quote-mark" viewBox="0 0 60 48" fill="currentColor">
                    <path d="M0 48V28.8C0 12.8 9.6 3.2 28.8 0l3.2 6.4C19.2 11.2 14.4 19.2 14.4 28.8H28.8V48H0zm32 0V28.8C32 12.8 41.6 3.2 60.8 0l3.2 6.4C51.2 11.2 46.4 19.2 46.4 28.8H60.8V48H32z"/>
                </svg>
                <blockquote>
                    Azt hittem, Cyrus úr &ndash; mentegetődzött Harbert &ndash;, hogy a hátára fordított teknősbéka, különösen az ilyen nagy fajta, nem tud saját erejéből a lábára állni&hellip;
                    <br><br>
                    &ndash; Ez igaz is, fiam &ndash; felelte Cyrus Smith.
                    <br><br>
                    &ndash; Hát akkor ennek mégis hogyan sikerült&hellip;?
                    <br><br>
                    &ndash; Nos, akkor egyszerű az eset &ndash; jelentette ki a mérnök. &ndash; Amit a teknősbéka nem tud megtenni szárazon, azt alighanem megteszi a vízben.
                </blockquote>
                <cite>Jules Verne: A rejtelmes sziget</cite>
            </div>
        </div>
    </section>

    <!-- News Section -->
    <section class="section news" id="news">
        <div class="container">
            <div class="section-header">
                <span class="section-tag tag-orange">Hírek</span>
                <h2 class="section-title">Legfrissebb eseményeink</h2>
                <p class="section-desc">Kövesse nyomon alapítványunk legújabb eseményeit és programjait.</p>
            </div>
            <div class="news-grid">
                <article class="news-card news-green" data-animate>
                    <div class="news-card-image">
                        <div class="news-card-placeholder">
                            <svg viewBox="0 0 120 80" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="4" y="4" width="112" height="72" rx="8"/>
                                <circle cx="40" cy="30" r="12"/>
                                <path d="M4 60l30-20 20 15 25-18 37 28"/>
                            </svg>
                        </div>
                        <span class="news-date-badge badge-green">Jul 21, 2025</span>
                    </div>
                    <div class="news-card-body">
                        <span class="news-category cat-green">Alapítvány</span>
                        <h3>Természetvédelmi tábor a Tápió Naturparkban</h3>
                        <p>Felhívjuk figyelmüket, hogy nyári természetvédelmi tábort szervezünk.</p>
                        <a href="#" class="news-link link-green">Olvass tovább</a>
                    </div>
                </article>
                <article class="news-card news-orange" data-animate>
                    <div class="news-card-image">
                        <div class="news-card-placeholder">
                            <svg viewBox="0 0 120 80" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="4" y="4" width="112" height="72" rx="8"/>
                                <path d="M30 60V35M45 60V25M60 60V40M75 60V30M90 60V20"/>
                                <circle cx="30" cy="32" r="3"/><circle cx="45" cy="22" r="3"/>
                                <circle cx="60" cy="37" r="3"/><circle cx="75" cy="27" r="3"/>
                                <circle cx="90" cy="17" r="3"/>
                            </svg>
                        </div>
                        <span class="news-date-badge badge-orange">Szept 7, 2024</span>
                    </div>
                    <div class="news-card-body">
                        <span class="news-category cat-orange">Alapítvány</span>
                        <h3>Gödöllői Belvárosi Napok Civil Utca</h3>
                        <p>Mi is részt vettünk a gödöllői Belvárosi Napok Civil Utca rendezvényén.</p>
                        <a href="#" class="news-link link-orange">Olvass tovább</a>
                    </div>
                </article>
                <article class="news-card news-purple" data-animate>
                    <div class="news-card-image">
                        <div class="news-card-placeholder">
                            <svg viewBox="0 0 120 80" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="4" y="4" width="112" height="72" rx="8"/>
                                <circle cx="60" cy="40" r="25"/>
                                <path d="M50 40l7 7 13-14"/>
                            </svg>
                        </div>
                        <span class="news-date-badge badge-purple">Febr 3, 2023</span>
                    </div>
                    <div class="news-card-body">
                        <span class="news-category cat-purple">Alapítvány</span>
                        <h3>Bemutatkozás</h3>
                        <p>Ismerje meg alapítványunkat, céljainkat és tevékenységünket.</p>
                        <a href="#" class="news-link link-purple">Olvass tovább</a>
                    </div>
                </article>
            </div>
            <div class="news-cta">
                <a href="#" class="btn btn-outline">Összes hír megtekintése</a>
            </div>
        </div>
    </section>

    <!-- Support / CTA Section -->
    <section class="section support" id="support">
        <div class="container">
            <div class="support-card" data-animate>
                <div class="support-rainbow"></div>
                <div class="support-content">
                    <span class="section-tag tag-light">Támogatás</span>
                    <h2>Segítsen Ön is!</h2>
                    <p>Minden támogatás számít. Legyen szó anyagi segítségről, önkéntes munkáról vagy akár csak megosztásról &ndash; minden apró gesztus hozzájárul céljaink eléréséhez.</p>
                    <div class="support-actions">
                        <a href="#contact" class="btn btn-white">Kapcsolatfelvétel</a>
                        <a href="#" class="btn btn-ghost">Adományozás</a>
                    </div>
                </div>
                <div class="support-visual">
                    <div class="support-hearts">
                        <svg viewBox="0 0 200 200" fill="none">
                            <path d="M100 170s-60-40-60-80c0-22 18-40 40-40s40 18 40 40c0 40-60 80-60 80z" fill="rgba(255,255,255,0.2)" stroke="rgba(255,255,255,0.4)" stroke-width="2"/>
                            <path d="M150 130s-30-20-30-40c0-11 9-20 20-20s20 9 20 20c0 20-30 40-30 40z" fill="rgba(255,255,255,0.12)" stroke="rgba(255,255,255,0.25)" stroke-width="1.5"/>
                            <circle cx="160" cy="60" r="15" fill="rgba(255,200,67,0.3)"/>
                            <circle cx="45" cy="155" r="10" fill="rgba(67,181,129,0.3)"/>
                            <rect x="150" y="150" width="20" height="20" rx="4" fill="rgba(255,107,157,0.25)" transform="rotate(15 160 160)"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="section contact" id="contact">
        <div class="container">
            <div class="section-header">
                <span class="section-tag tag-purple">Kapcsolat</span>
                <h2 class="section-title">Lépjen velünk kapcsolatba</h2>
                <p class="section-desc">Kérdése van? Szívesen válaszolunk!</p>
            </div>
            <div class="contact-grid">
                <form class="contact-form" data-animate>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Név</label>
                            <input type="text" id="name" placeholder="Az Ön neve" required>
                        </div>
                        <div class="form-group">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" placeholder="pelda@email.hu" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="subject">Tárgy</label>
                        <input type="text" id="subject" placeholder="Üzenet tárgya">
                    </div>
                    <div class="form-group">
                        <label for="message">Üzenet</label>
                        <textarea id="message" rows="5" placeholder="Írja le üzenetét..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Üzenet küldése</button>
                </form>
                <div class="contact-info" data-animate>
                    <div class="contact-info-card">
                        <div class="contact-icon ci-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </div>
                        <div>
                            <h4>E-mail</h4>
                            <p>info@mintatobbiember.hu</p>
                        </div>
                    </div>
                    <div class="contact-info-card">
                        <div class="contact-icon ci-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </div>
                        <div>
                            <h4>Helyszín</h4>
                            <p>Gödöllő, Magyarország</p>
                        </div>
                    </div>
                    <div class="contact-socials">
                        <h4>Közösségi média</h4>
                        <div class="social-links">
                            <a href="https://www.facebook.com/mintatobbiember" target="_blank" rel="noopener" class="social-link sl-blue" aria-label="Facebook">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            </a>
                            <a href="https://www.youtube.com/@mintatobbiember" target="_blank" rel="noopener" class="social-link sl-red" aria-label="YouTube">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-rainbow"></div>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="#" class="nav-logo">
                        <?= logoHtml($logo_url, '#4a7de6') ?>
                        <span class="logo-text">Mint a többi ember<span class="logo-sub">Alapítvány</span></span>
                    </a>
                    <p class="footer-desc">Minden segítség esély &mdash; támogass bennünket!</p>
                </div>
                <div class="footer-links-group">
                    <h4>Belső linkek</h4>
                    <ul>
                        <li><a href="#about">Rólunk</a></li>
                        <li><a href="#programs">Programok</a></li>
                        <li><a href="#news">Hírek</a></li>
                        <li><a href="#contact">Kapcsolat</a></li>
                    </ul>
                </div>
                <div class="footer-links-group">
                    <h4>Fontos linkek</h4>
                    <ul>
                        <li><a href="#">Horváth Zoli naplója</a></li>
                        <li><a href="#">Korábbi weboldalunk</a></li>
                        <li><a href="#">Beszámolók</a></li>
                        <li><a href="#">Adatvédelmi szabályzat</a></li>
                    </ul>
                </div>
                <div class="footer-links-group">
                    <h4>Közösségi média</h4>
                    <ul>
                        <li><a href="https://www.facebook.com/mintatobbiember" target="_blank" rel="noopener">Facebook</a></li>
                        <li><a href="https://www.youtube.com/@mintatobbiember" target="_blank" rel="noopener">YouTube</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 Mint a többi ember Alapítvány. Minden jog fenntartva.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>
