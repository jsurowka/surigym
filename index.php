<?php
// Suri Gym - Landing Page
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Suri Gym - Zbuduj swoją formę</title>
    <meta name="description" content="Suri Gym - nowoczesna siłownia z trenerami personalnymi, nowoczesnym sprzętem i motywującą atmosferą." />
    <link rel="stylesheet" href="css/style.css" />
</head>
<body class="app-shell">
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="#hero" class="nav-logo">
                <span class="nav-logo-dot"></span>
                <span>Suri Gym</span>
            </a>
            <nav class="nav-links">
                <a href="#about">O nas</a>
                <a href="#pricing">Cennik</a>
                <a href="#contact">Kontakt</a>
            </nav>
            <div class="nav-actions">
                <a href="login.php" class="btn btn-ghost">Zaloguj się</a>
                <a href="register.php" class="btn btn-primary">Zarejestruj się</a>
                <button class="nav-toggle" aria-label="Otwórz menu">
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <main>
        <!-- HERO -->
        <section id="hero" class="hero">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <div class="hero-label">
                        <span class="hero-label-pill">Nowoczesna siłownia 24/7</span>
                        <span>Warszawa &bull; 2025</span>
                    </div>
                    <h1 class="hero-title">
                        Zbuduj swoją formę<br />
                        w <span class="hero-highlight">Suri Gym</span>
                    </h1>
                    <p class="hero-subtitle">
                        Personalizowane plany treningowe, nowoczesny sprzęt i aplikacja,
                        która śledzi Twój progres. Trenuj mądrzej, nie tylko ciężej.
                    </p>
                    <div class="hero-actions">
                        <a href="register.php" class="btn btn-primary">Rozpocznij darmowy tydzień</a>
                        <a href="#pricing" class="btn btn-ghost">Zobacz karnety</a>
                    </div>
                    <div class="hero-meta">
                        <div class="hero-meta-item">
                            <span class="badge-soft">🔥 Streak tracking</span>
                        </div>
                        <div class="hero-meta-item">
                            <span>Inteligentny planer treningów</span>
                        </div>
                        <div class="hero-meta-item">
                            <span>Dark mode &amp; bento dashboard</span>
                        </div>
                    </div>
                </div>

                <div class="hero-media">
                    <div class="card hero-media-card">
                        <div class="hero-media-overlay"></div>
                        <img src="https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1200&q=80" alt="Trening w siłowni" loading="lazy" />
                        <div class="hero-floating">
                            <div class="hero-chip">
                                <strong>+1200</strong> aktywnych członków
                            </div>
                            <div class="hero-chip">
                                Średni wzrost siły <strong>+32%</strong> po 3 mies.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ABOUT / FEATURES -->
        <section id="about" class="section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Dlaczego <span class="hero-highlight">Suri Gym</span>?</h2>
                    <p class="section-subtitle">
                        Połącz realny trening z cyfrowym doświadczeniem. Twoje cele, nasze narzędzia.
                    </p>
                </div>

                <div class="features-grid">
                    <article class="feature-item">
                        <div class="feature-icon">🏋️</div>
                        <h3 class="feature-title">Profesjonalni trenerzy</h3>
                        <p class="feature-desc">
                            Certyfikowani trenerzy personalni pomogą Ci dobrać plan dopasowany do Twoich celów i stylu życia.
                        </p>
                    </article>

                    <article class="feature-item">
                        <div class="feature-icon">⚙️</div>
                        <h3 class="feature-title">Nowoczesny sprzęt</h3>
                        <p class="feature-desc">
                            Strefa wolnych ciężarów, maszyny premium, strefa cardio i sala funkcjonalna przygotowane na każdy typ treningu.
                        </p>
                    </article>

                    <article class="feature-item">
                        <div class="feature-icon">✨</div>
                        <h3 class="feature-title">Atmosfera &amp; community</h3>
                        <p class="feature-desc">
                            Kameralna atmosfera, wyzwania społeczności i tablica challengy motywująca do kolejnych treningów.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <!-- PRICING -->
        <section id="pricing" class="section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Wybierz swój karnet</h2>
                    <p class="section-subtitle">
                        Transparentne ceny, bez haczyków. Możesz anulować w dowolnym momencie.
                    </p>
                </div>

                <div class="pricing-grid">
                    <!-- OPEN -->
                    <article class="card pricing-card">
                        <div class="card-inner">
                            <h3 class="pricing-name">Karnet Open</h3>
                            <p class="pricing-price">129 zł <span class="pricing-period">/ mies.</span></p>
                            <p class="pricing-meta">Dostęp do siłowni 6:00 - 23:00, 7 dni w tygodniu.</p>
                            <ul class="pricing-features">
                                <li>Nieograniczony dostęp do stref treningowych</li>
                                <li>Aplikacja Suri Gym z podstawowymi statystykami</li>
                                <li>1 konsultacja z trenerem na start</li>
                            </ul>
                            <div class="mt-3">
                                <a href="register.php" class="btn btn-ghost">Wybierz Open</a>
                            </div>
                        </div>
                    </article>

                    <!-- STUDENT -->
                    <article class="card pricing-card">
                        <div class="pricing-badge">Student</div>
                        <div class="card-inner">
                            <h3 class="pricing-name">Karnet Student</h3>
                            <p class="pricing-price">99 zł <span class="pricing-period">/ mies.</span></p>
                            <p class="pricing-meta">Pełen dostęp dla uczniów i studentów z ważną legitymacją.</p>
                            <ul class="pricing-features">
                                <li>Wszystko z pakietu Open</li>
                                <li>Dostęp do kreatora treningu i kalendarza</li>
                                <li>Zniżki na treningi personalne</li>
                            </ul>
                            <div class="mt-3">
                                <a href="register.php" class="btn btn-primary">Wybierz Student</a>
                            </div>
                        </div>
                    </article>

                    <!-- PREMIUM -->
                    <article class="card pricing-card">
                        <div class="pricing-badge">Premium</div>
                        <div class="card-inner">
                            <h3 class="pricing-name">Karnet Premium</h3>
                            <p class="pricing-price">189 zł <span class="pricing-period">/ mies.</span></p>
                            <p class="pricing-meta">Dla osób, które chcą maksymalnie wykorzystać potencjał aplikacji i siłowni.</p>
                            <ul class="pricing-features">
                                <li>24/7 access + strefa VIP</li>
                                <li>Pełny dostęp do statystyk, wykresów i wyzwań</li>
                                <li>2 treningi personalne w miesiącu</li>
                            </ul>
                            <div class="mt-3">
                                <a href="register.php" class="btn btn-ghost">Wybierz Premium</a>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- CONTACT / FOOTER TOP -->
        <section id="contact" class="section">
            <div class="container bento-grid">
                <div class="card">
                    <div class="card-inner">
                        <h3 class="section-title">Odwiedź Suri Gym</h3>
                        <p class="section-subtitle">
                            Al. Przykładowa 10, Warszawa &bull; poziom -1 w kompleksie Suri Plaza.
                        </p>
                        <p class="footer-text mt-3">
                            Godziny otwarcia: <br />
                            Pon - Pt: 6:00 - 23:00<br />
                            Sob - Niedz: 8:00 - 21:00
                        </p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-inner">
                        <h3 class="section-title">Dołącz do społeczności</h3>
                        <p class="footer-text">
                            Śledź nasze wyzwania, ogłoszenia i zajawkę z życia klubu.
                        </p>
                        <div class="footer-social">
                            <a href="#" aria-label="Instagram">IG</a>
                            <a href="#" aria-label="Facebook">FB</a>
                            <a href="#" aria-label="TikTok">TT</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="nav-logo mb-2">
                        <span class="nav-logo-dot"></span>
                        <span>Suri Gym</span>
                    </div>
                    <p class="footer-text">
                        Nowoczesna siłownia połączona z aplikacją webową, która pilnuje Twojego progresu.
                    </p>
                </div>
                <div>
                    <h4 class="footer-section-title">Kontakt</h4>
                    <p class="footer-text">
                        Tel.: +48 500 000 000<br />
                        E-mail: kontakt@surigym.pl
                    </p>
                </div>
                <div>
                    <h4 class="footer-section-title">Nawigacja</h4>
                    <p class="footer-text">
                        <a href="#hero">Strona główna</a><br />
                        <a href="#about">O nas</a><br />
                        <a href="#pricing">Cennik</a>
                    </p>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="flex-between">
                    <span>© <?php echo date('Y'); ?> Suri Gym. Wszystkie prawa zastrzeżone.</span>
                    <span class="footer-text">Projekt aplikacji treningowej by Suri Gym.</span>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
