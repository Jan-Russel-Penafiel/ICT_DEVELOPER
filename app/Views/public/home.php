<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/landing.css?v=9') ?>">
<script <?= csp_script_nonce() ?>>
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('js-anim-ready');
        // Fallback scroll-reveal if the main (3D/module) animation engine did not start.
        setTimeout(function () {
            if (window.__landingAnimInitialized) return;
            var nodes = document.querySelectorAll('[data-animate]');
            if (!('IntersectionObserver' in window)) {
                nodes.forEach(function (el) { el.classList.add('is-visible'); });
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    e.target.classList.toggle('is-visible', e.isIntersecting);
                    if (!e.isIntersecting) {
                        e.target.classList.toggle('is-above', e.boundingClientRect.top < 0);
                    } else {
                        e.target.classList.remove('is-above');
                    }
                });
            }, { threshold: 0.12 });
            nodes.forEach(function (el) { io.observe(el); });
        }, 1500);
    }
</script>

<div class="landing-page">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="landing-shell landing-hero-inner">
            <div class="hero-copy">
                <h1 id="landing-title" data-animate="fade-up" data-anim-delay="0">
                    One place for campus <span class="hl">technology services</span>.
                </h1>

                <p class="hero-lede" data-animate="fade-up" data-anim-delay="90">
                    Submit requests, register for your Campus ID, and check request status in one portal.
                </p>

                <div class="hero-actions" data-animate="fade-up" data-anim-delay="180">
                    <a class="landing-btn landing-primary" href="<?= site_url('id') ?>">
                        <span>Submit a Request</span>
                        <span class="landing-btn-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                    <a class="landing-btn landing-secondary" href="#available-services">
                        <span>Explore Services</span>
                    </a>
                    <a class="landing-btn landing-secondary" href="<?= site_url('id') ?>?request=track">
                        <span>Track Status</span>
                    </a>
                </div>
            </div>

            <div class="hero-visual" data-animate="scale-in" data-anim-delay="120">
                <div
                    class="hero-3d-stage"
                    data-logo-url="<?= base_url('ict.png') ?>"
                    role="button"
                    tabindex="0"
                    title="Click or flick to toss the 3D ICT Coin"
                    aria-label="Interactive 3D ICT logo coin — click, tap, or flick to toss"
                >
                    <canvas id="hero-3d-canvas"></canvas>

                    <div class="hero-3d-fallback" aria-hidden="true">
                        <img class="hero-visual-logo" src="<?= base_url('ict.png') ?>" alt="">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section">
        <div class="landing-shell landing-intro">
            <div data-animate="fade-right">
                <h2>Request and track campus technology services.</h2>
            </div>
            <div class="landing-copy" data-animate="fade-left" data-anim-delay="90">
                <p>The SKSU-IOMS Service Portal brings together common student and office ICT transactions. It is designed to make submissions straightforward, provide a clear next step, and keep request status easy to check.</p>
                <p>Choose a service below to begin. Staff access is available separately for authorized personnel.</p>
            </div>
        </div>
    </section>

    <section id="available-services" class="landing-services-wrap" aria-label="Available services">
        <div class="landing-services">
            <a class="landing-service" data-service-key="service-id" data-animate="fade-up" data-anim-delay="0" href="<?= site_url('id') ?>">
                <div class="landing-service-top">
                    <span class="landing-service-number">01</span>
                    <div class="service-3d-slot" data-3d-scene="service-id" data-service-key="service-id" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-card"></use></svg>
                    </div>
                </div>
                <h3>Campus ID</h3>
                <p>Register for an available Campus ID cycle published by your Registrar.</p>
                <span class="landing-service-cta">View registration links <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="landing-service" data-service-key="service-repair" data-animate="fade-up" data-anim-delay="70" href="<?= site_url('id') ?>?request=repair">
                <div class="landing-service-top">
                    <span class="landing-service-number">02</span>
                    <div class="service-3d-slot" data-3d-scene="service-repair" data-service-key="service-repair" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-repair"></use></svg>
                    </div>
                </div>
                <h3>ICT Service Request</h3>
                <p>Request ICT services including network, hardware, software, and IT assistance support.</p>
                <span class="landing-service-cta">Submit service request <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="landing-service" data-service-key="service-email" data-animate="fade-up" data-anim-delay="140" href="<?= site_url('id') ?>?request=institutional-email">
                <div class="landing-service-top">
                    <span class="landing-service-number">03</span>
                    <div class="service-3d-slot" data-3d-scene="service-email" data-service-key="service-email" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-accounts"></use></svg>
                    </div>
                </div>
                <h3>Institutional email repair</h3>
                <p>Report an error or problem with an existing institutional email account.</p>
                <span class="landing-service-cta">Submit email repair <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="landing-service" data-service-key="service-reset" data-anim-delay="210" data-animate="fade-up" href="<?= site_url('id') ?>?request=reset">
                <div class="landing-service-top">
                    <span class="landing-service-number">04</span>
                    <div class="service-3d-slot" data-3d-scene="service-reset" data-service-key="service-reset" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-reset"></use></svg>
                    </div>
                </div>
                <h3>Password reset</h3>
                <p>Request account assistance. Identity verification is completed before access is reset.</p>
                <span class="landing-service-cta">Request a reset <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="landing-service" data-service-key="service-replacement" data-anim-delay="280" data-animate="fade-up" href="<?= site_url('id') ?>?request=replacement">
                <div class="landing-service-top">
                    <span class="landing-service-number">05</span>
                    <div class="service-3d-slot" data-3d-scene="service-replacement" data-service-key="service-replacement" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-replace"></use></svg>
                    </div>
                </div>
                <h3>Lost-ID replacement</h3>
                <p>Request a replacement for a lost Campus ID and receive a reference for follow-up.</p>
                <span class="landing-service-cta">Request replacement <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="landing-service" data-service-key="service-track" data-anim-delay="350" data-animate="fade-up" href="<?= site_url('id') ?>?request=track">
                <div class="landing-service-top">
                    <span class="landing-service-number">06</span>
                    <div class="service-3d-slot" data-3d-scene="service-track" data-service-key="service-track" aria-hidden="true">
                        <svg class="service-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#icon-activity"></use></svg>
                    </div>
                </div>
                <h3>Request tracking</h3>
                <p>Check the latest status of your Campus ID, repair, email repair, reset, or replacement request.</p>
                <span class="landing-service-cta">Check status <span class="landing-service-cta-arrow" aria-hidden="true">&rarr;</span></span>
            </a>
        </div>
    </section>

    <section class="landing-section landing-steps">
        <div class="landing-shell landing-steps-grid">
            <div data-animate="fade-right">
                <h2>A simple process from submission to resolution.</h2>

                <div class="workflow-3d-panel" aria-hidden="true">
                    <div class="workflow-3d-slot" data-3d-scene="workflow-pipeline">
                        <svg class="workflow-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><use href="#icon-task"></use></svg>
                    </div>
                    <div class="workflow-3d-caption">
                        <span class="workflow-stage-badge" data-workflow-stage-badge>Step 01</span>
                        <strong data-workflow-stage-label>Select service &amp; submit form</strong>
                    </div>
                </div>
            </div>

            <ol class="landing-process">
                <li class="is-active" data-workflow-step="0" tabindex="0" data-animate="fade-left" data-anim-delay="60">
                    <strong>01</strong>
                    <div>
                        <h3>Choose a service</h3>
                        <p>Select the option that matches your concern and complete the required details.</p>
                    </div>
                </li>
                <li data-workflow-step="1" tabindex="0" data-animate="fade-left" data-anim-delay="150">
                    <strong>02</strong>
                    <div>
                        <h3>Keep your reference number</h3>
                        <p>Your submission is assigned a reference number for status checks and follow-up.</p>
                    </div>
                </li>
                <li data-workflow-step="2" tabindex="0" data-animate="fade-left" data-anim-delay="240">
                    <strong>03</strong>
                    <div>
                        <h3>Follow the update</h3>
                        <p>Use the tracking page to view progress while the responsible office processes your request.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="landing-campus-map" aria-labelledby="campus-map-heading">
        <div class="landing-shell">
            <div class="campus-map-header" data-animate="fade-up">
                <div class="campus-map-title-group">
                    <div class="map-pin-3d-slot" data-3d-scene="campus-pin" aria-hidden="true">
                        <svg class="map-pin-3d-fallback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 21s-7-5.8-7-11a7 7 0 1 1 14 0c0 5.2-7 11-7 11Z"></path>
                            <circle cx="12" cy="10" r="2.5"></circle>
                        </svg>
                    </div>
                    <div>
                        <h2 id="campus-map-heading">Sultan Kudarat State University &mdash; ACCESS Campus</h2>
                        <p class="campus-map-address">EJC Montilla, Tacurong City, Sultan Kudarat, Philippines</p>
                    </div>
                </div>

                <a
                    class="landing-btn landing-secondary"
                    href="https://www.google.com/maps/search/?api=1&amp;query=Sultan+Kudarat+State+University+ACCESS+Campus+EJC+Montilla+Tacurong+City+Sultan+Kudarat"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <span>Open in Google Maps</span>
                    <span class="landing-btn-arrow" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="campus-map-card" data-animate="scale-in" data-anim-delay="100">
                <iframe
                    class="campus-map-iframe"
                    title="Map of Sultan Kudarat State University ACCESS Campus"
                    src="https://maps.google.com/maps?q=Sultan+Kudarat+State+University+ACCESS+Campus,+EJC+Montilla,+Tacurong+City,+Sultan+Kudarat&amp;t=&amp;z=16&amp;ie=UTF8&amp;iwloc=&amp;output=embed"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="no-referrer-when-downgrade"
                ></iframe>
            </div>
        </div>
    </section>
</div>

<script type="module" src="<?= base_url('assets/js/landing-3d.js?v=4') ?>"></script>
<?= $this->endSection() ?>
