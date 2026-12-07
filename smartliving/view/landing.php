<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoPulse Smart City — Report, Discuss & Fund a Greener City</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="view/assets/css/smartcity.css">
</head>
<body>
<canvas id="smartcity-canvas"></canvas>

<?php if (!empty($flashMessage)): ?>
<div class="toast-alert <?= $flashType === 'error' ? 'toast-error' : '' ?>">
    <i class="fa-solid <?= $flashType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
    <span><?= htmlspecialchars($flashMessage) ?></span>
</div>
<?php endif; ?>

<div class="app-wrapper">
    <!-- Navbar -->
    <nav class="landing-nav" id="landingNav">
        <a href="index.php?page=landing" class="brand-logo">
            <div class="brand-icon"><i class="fa-solid fa-city"></i></div>
            <div>EcoPulse SmartCity <span class="brand-subtitle">Citizen-Powered City</span></div>
        </a>
        <div class="landing-nav-links">
            <a href="#features" class="link">Modules</a>
            <a href="#impact" class="link">Impact</a>
            <a href="#campaigns" class="link">Campaigns</a>
            <a href="#how" class="link">How it works</a>
            <?php if ($currentUser): ?>
                <span class="role-pill <?= $currentUser['role'] === 'admin' ? 'admin' : '' ?>">
                    <i class="fa-solid fa-user-check"></i> <?= htmlspecialchars($currentUser['full_name']) ?>
                </span>
                <a href="index.php?page=<?= $currentUser['role'] === 'admin' ? 'admin' : 'user' ?>" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-gauge-high"></i> My Dashboard
                </a>
                <a href="index.php?action=logout" class="btn btn-outline btn-sm" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
            <?php else: ?>
                <a href="view/auth/login.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-to-bracket"></i> Log in</a>
                <a href="view/auth/signup.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Sign up</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero -->
    <header class="landing-hero">
        <div class="reveal">
            <span class="hero-eyebrow"><i class="fa-solid fa-leaf"></i> Smart, green & participative</span>
            <h1>Build a city that is <br><span class="gradient-text typed-word" id="typedWord">smarter</span></h1>
            <p class="lead">
                EcoPulse connects citizens and the municipality: report urban issues in seconds,
                co-create ideas in the community forum, and fund green projects transparently.
            </p>
            <div class="hero-ctas">
                <?php if ($currentUser): ?>
                    <a href="index.php?page=<?= $currentUser['role'] === 'admin' ? 'admin' : 'user' ?>" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-rocket"></i> Open my dashboard
                    </a>
                <?php else: ?>
                    <a href="view/auth/signup.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-user-plus"></i> Join for free</a>
                    <a href="view/auth/login.php" class="btn btn-outline btn-lg"><i class="fa-solid fa-right-to-bracket"></i> I already have an account</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-visual reveal">
            <div class="sun"></div>
            <div class="city-building" style="left:6%;width:12%;height:46%;animation-delay:.1s;"></div>
            <div class="city-building" style="left:20%;width:10%;height:68%;animation-delay:.25s;"></div>
            <div class="city-building" style="left:32%;width:14%;height:54%;animation-delay:.4s;"></div>
            <div class="city-building" style="left:48%;width:9%;height:78%;animation-delay:.55s;"></div>
            <div class="city-building" style="left:59%;width:13%;height:60%;animation-delay:.7s;"></div>
            <div class="wind-turbine" style="left:80%;"><div class="blades"></div></div>
            <div class="wind-turbine" style="left:90%;height:110px;"><div class="blades" style="animation-duration:2.2s;"></div></div>

            <div class="floating-chip" style="top:28px;left:24px;"><i class="fa-solid fa-satellite-dish"></i> <?= (int)$stats['incidents'] ?> urban reports</div>
            <div class="floating-chip" style="top:120px;right:24px;animation-delay:1s;"><i class="fa-solid fa-comments"></i> <?= (int)$stats['posts'] ?> discussions</div>
            <div class="floating-chip" style="bottom:170px;left:40px;animation-delay:2s;"><i class="fa-solid fa-seedling"></i> <?= number_format($stats['raised'], 0) ?> TND raised</div>
        </div>
    </header>

    <!-- Modules -->
    <section class="landing-section" id="features">
        <h2 class="section-title reveal">Three modules, one connected city</h2>
        <p class="section-sub reveal">Every module is linked to your citizen account, so you can follow the life of your reports, ideas and donations.</p>
        <div class="feature-grid">
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="fa-solid fa-map-location-dot"></i></div>
                <h3>Urban Reporting</h3>
                <p style="color:var(--slate-700);">Signal broken smart streetlights, full IoT bins, EV charger faults or irrigation leaks.</p>
                <ul>
                    <li><i class="fa-solid fa-check"></i> Categorised incidents with severity</li>
                    <li><i class="fa-solid fa-check"></i> Live status: Pending → In Progress → Resolved</li>
                    <li><i class="fa-solid fa-check"></i> Edit or withdraw your own reports</li>
                </ul>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="fa-solid fa-comments"></i></div>
                <h3>Community Forum</h3>
                <p style="color:var(--slate-700);">Propose ideas on mobility, renewable energy and urban agriculture, and debate them.</p>
                <ul>
                    <li><i class="fa-solid fa-check"></i> Posts, replies and upvotes</li>
                    <li><i class="fa-solid fa-check"></i> Official answers highlighted by the city</li>
                    <li><i class="fa-solid fa-check"></i> Topics & tags to find discussions</li>
                </ul>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <h3>Green Donations</h3>
                <p style="color:var(--slate-700);">Back tree planting, solar micro-grids or accessible transit with transparent crowdfunding.</p>
                <ul>
                    <li><i class="fa-solid fa-check"></i> Real-time progress bars</li>
                    <li><i class="fa-solid fa-check"></i> Public donor wall (or anonymous)</li>
                    <li><i class="fa-solid fa-check"></i> Several eco payment methods</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Impact stats -->
    <section class="landing-section" id="impact" style="padding-top:1rem;">
        <div class="stats-band reveal">
            <div><h3 class="counter-value" data-target="<?= (int)$stats['incidents'] ?>">0</h3><span>Urban reports</span></div>
            <div><h3 class="counter-value" data-target="<?= (int)$stats['resolved'] ?>">0</h3><span>Issues resolved</span></div>
            <div><h3 class="counter-value" data-target="<?= (int)$stats['posts'] ?>">0</h3><span>Forum ideas</span></div>
            <div><h3 class="counter-value" data-target="<?= (int)$stats['citizens'] ?>">0</h3><span>Smart citizens</span></div>
            <div><h3 class="counter-value" data-target="<?= (int)$stats['raised'] ?>" data-currency="true">0</h3><span>Green funds</span></div>
        </div>
    </section>

    <!-- Featured campaigns -->
    <section class="landing-section" id="campaigns">
        <h2 class="section-title reveal">Campaigns you can support today</h2>
        <p class="section-sub reveal">Create an account to contribute and appear on the community impact wall.</p>
        <div class="cards-grid">
            <?php foreach ($featuredCampaigns as $camp):
                $pct = $camp['target_amount'] > 0 ? min(100, round(($camp['collected_amount'] / $camp['target_amount']) * 100, 1)) : 0; ?>
            <div class="entity-card reveal">
                <div>
                    <span class="badge badge-blue"><?= htmlspecialchars($camp['category_badge']) ?></span>
                    <h3 style="color:var(--blue-900);margin:0.7rem 0 0.4rem;"><?= htmlspecialchars($camp['title']) ?></h3>
                    <p style="font-size:0.88rem;color:var(--slate-700);"><?= htmlspecialchars($camp['description']) ?></p>
                </div>
                <div style="margin-top:1rem;">
                    <div style="display:flex;justify-content:space-between;font-size:0.84rem;font-weight:800;">
                        <span style="color:var(--green-700);"><?= number_format((float)$camp['collected_amount'], 0) ?> TND</span>
                        <span style="color:var(--blue-700);"><?= $pct ?>%</span>
                    </div>
                    <div class="progress-track"><div class="progress-fill" data-progress="<?= $pct ?>"></div></div>
                    <a href="<?= $currentUser ? 'index.php?page=user&tab=donations' : 'view/auth/signup.php' ?>" class="btn btn-green btn-sm" style="margin-top:0.6rem;">
                        <i class="fa-solid fa-heart"></i> Support this project
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($featuredCampaigns)): ?>
                <p style="text-align:center;color:var(--slate-500);">No active campaigns right now — check back soon!</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Latest discussions -->
    <section class="landing-section" style="padding-top:0;">
        <h2 class="section-title reveal">Latest ideas from citizens</h2>
        <p class="section-sub reveal">A glimpse of the conversations happening in the forum.</p>
        <div class="cards-grid">
            <?php foreach ($latestPosts as $p): ?>
            <div class="entity-card reveal">
                <div>
                    <span class="badge badge-green"><?= htmlspecialchars($p['topic']) ?></span>
                    <h4 style="color:var(--blue-900);margin:0.6rem 0 0.35rem;"><?= htmlspecialchars($p['title']) ?></h4>
                    <p style="font-size:0.86rem;color:var(--slate-700);"><?= htmlspecialchars(mb_strimwidth($p['content'], 0, 140, '…')) ?></p>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:0.8rem;color:var(--slate-500);margin-top:0.9rem;">
                    <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($p['author_name'] ?? 'Citizen') ?></span>
                    <span><i class="fa-solid fa-thumbs-up" style="color:var(--green-600);"></i> <?= (int)$p['likes_count'] ?> · <i class="fa-solid fa-comment" style="color:var(--blue-600);"></i> <?= (int)$p['comments_count'] ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- How it works -->
    <section class="landing-section" id="how" style="padding-top:0;">
        <h2 class="section-title reveal">How it works</h2>
        <p class="section-sub reveal">Four steps from citizen to city changer.</p>
        <div class="steps-grid">
            <div class="step-card reveal"><div class="step-num">1</div><h4>Create your account</h4><p style="font-size:0.86rem;color:var(--slate-500);">Sign up in 30 seconds and get instant access to your citizen hub.</p></div>
            <div class="step-card reveal"><div class="step-num">2</div><h4>Report an issue</h4><p style="font-size:0.86rem;color:var(--slate-500);">Pick a category, describe the problem and its location.</p></div>
            <div class="step-card reveal"><div class="step-num">3</div><h4>Discuss & upvote</h4><p style="font-size:0.86rem;color:var(--slate-500);">Share proposals and support the best ideas.</p></div>
            <div class="step-card reveal"><div class="step-num">4</div><h4>Fund green projects</h4><p style="font-size:0.86rem;color:var(--slate-500);">Contribute to campaigns and follow their progress.</p></div>
        </div>
    </section>

    <?php if (!$currentUser): ?>
    <section class="landing-section" style="padding-top:0;">
        <div class="cta-band reveal">
            <h2>Ready to make your city greener?</h2>
            <p style="opacity:0.92;margin-bottom:1.4rem;">Join EcoPulse and start making an impact today.</p>
            <a href="view/auth/signup.php" class="btn btn-lg" style="background:#fff;color:var(--blue-700);"><i class="fa-solid fa-user-plus"></i> Create my free account</a>
        </div>
    </section>
    <?php endif; ?>

    <footer class="landing-footer">
        <div class="brand-logo" style="justify-content:center;color:#fff;margin-bottom:0.6rem;">
            <div class="brand-icon"><i class="fa-solid fa-city"></i></div> EcoPulse SmartCity
        </div>
        <p style="font-size:0.85rem;">Urban Reporting · Community Forum · Green Donations — &copy; <?= date('Y') ?> EcoPulse</p>
    </footer>
</div>

<script src="view/assets/js/smartcity.js"></script>
<script>
// Landing page animations (in-page)
(function () {
    // Typed rotating word
    const words = ['smarter', 'greener', 'safer', 'connected', 'yours'];
    const el = document.getElementById('typedWord');
    let w = 0, c = words[0].length, deleting = true;
    function tick() {
        const word = words[w];
        el.textContent = word.substring(0, c);
        if (deleting) {
            c--;
            if (c < 0) { deleting = false; w = (w + 1) % words.length; c = 0; }
        } else {
            c++;
            if (c > words[w].length) { deleting = true; setTimeout(tick, 1600); return; }
        }
        setTimeout(tick, deleting ? 60 : 110);
    }
    setTimeout(tick, 1800);

    // Reveal on scroll
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('.reveal').forEach((r, i) => {
        r.style.transitionDelay = (i % 4) * 0.08 + 's';
        io.observe(r);
    });

    // Navbar shadow on scroll
    const nav = document.getElementById('landingNav');
    window.addEventListener('scroll', () => nav.classList.toggle('scrolled', window.scrollY > 10));
})();
</script>
</body>
</html>
