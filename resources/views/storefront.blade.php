<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SunChigoz Enterprise — solar energy products, installation and maintenance. Development preview; catalogue and ordering are not yet available.">
    <title>SunChigoz Enterprise — Solar energy</title>
    @if (is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @endif
</head>
<body data-entry="storefront" class="min-h-screen font-sans">
<div id="scz-storefront" class="scz-shell scz-storefront" data-theme="green-white">
    <a class="scz-skip" href="#storefront-main">Skip to content</a>
    <header class="scz-shop-header">
        <div class="scz-shop-width scz-shop-top">
            <a class="scz-shop-brand" href="/" aria-label="SunChigoz home"><svg viewBox="0 0 32 32" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="16" cy="16" r="6"/><path d="M16 2v6m0 16v6M2 16h6m16 0h6M6 6l4 4m12 12 4 4M6 26l4-4m12-12 4-4"/></svg><span><strong>SunChigoz</strong><small>ENTERPRISE</small></span></a>
            <nav aria-label="Storefront navigation" class="scz-shop-nav"><a href="#categories">Products</a><a href="#services">Services</a><a href="#about">About us</a><a href="#contact">Contact</a></nav>
            <div id="scz-storefront-theme"></div>
        </div>
        <div class="scz-shop-notice"><div class="scz-shop-width">Development foundation · Storefront preview · Ordering is not yet available</div></div>
    </header>
    <main id="storefront-main" class="scz-shop-width scz-shop-main">
        <section class="scz-shop-hero" aria-labelledby="hero-heading">
            <div class="scz-shop-hero-copy"><p class="scz-shop-kicker">SOLAR · STORAGE · POWER</p><h1 id="hero-heading">Power your world.<br>Choose a brighter future.</h1><p>Discover SunChigoz's planned range of solar panels, inverters, energy storage and installation services for homes and businesses.</p><div class="scz-shop-actions"><a class="scz-shop-primary" href="#categories">Explore product categories</a><a class="scz-shop-secondary" href="#services">Explore services</a></div></div>
            <svg class="scz-shop-art" viewBox="0 0 480 310" fill="none" aria-hidden="true"><rect width="480" height="310" rx="20" fill="#e4f1e7"/><circle cx="373" cy="71" r="37" fill="#e8bb5e"/><path d="M0 225 122 125 229 197 327 141 480 233v77H0Z" fill="#bedac5"/><path d="M0 258 141 194 259 235 372 187 480 253v57H0Z" fill="#8ebc9e"/><path d="m60 237 52-119h253l-52 119z" fill="#102c44" stroke="#e0edf3" stroke-width="5"/><path d="m112 118-52 119m103-119-52 119m103-119-52 119m103-119-52 119m103-119-52 119M99 148h253M86 178h253M73 208h253" stroke="#8db2cf" stroke-width="2"/><path d="M95 237v34m190-34v34M75 272h230" stroke="#38576b" stroke-width="6" stroke-linecap="round"/><rect x="365" y="192" width="66" height="88" rx="9" fill="#fff" stroke="#507365" stroke-width="2"/><rect x="382" y="207" width="32" height="15" rx="3" fill="#1b6345"/><path d="m400 232-12 18h10l-4 13 15-21h-10z" fill="#1b6345"/></svg>
        </section>
        <section id="categories" class="scz-shop-section" aria-labelledby="categories-heading"><p class="scz-shop-kicker">EXPLORE OUR RANGE</p><h2 id="categories-heading">Energy solutions by category</h2><p>Product records, prices and availability will be connected during catalogue development.</p><div class="scz-shop-grid">
            @foreach ([['01','Solar panels','Capture energy from sunlight.'],['02','Inverters','Convert and manage electrical power.'],['03','Batteries','Store energy for later use.'],['04','Accessories','Components for complete solar installations.']] as $category)
                <article class="scz-shop-card"><span class="scz-shop-number">{{ $category[0] }}</span><h3>{{ $category[1] }}</h3><p>{{ $category[2] }}</p><small>Catalogue coming later</small></article>
            @endforeach
        </div></section>
        <section id="services" class="scz-shop-section" aria-labelledby="services-heading"><p class="scz-shop-kicker">SUPPORT FOR YOUR ENERGY JOURNEY</p><h2 id="services-heading">Services</h2><div class="scz-shop-grid scz-shop-services"><article class="scz-shop-card"><h3>Solar installation</h3><p>Planned system assessment and installation support.</p></article><article class="scz-shop-card"><h3>Maintenance</h3><p>Planned maintenance and after-sales support.</p></article><article class="scz-shop-card"><h3>Retail and wholesale</h3><p>Planned purchasing options for different customer needs.</p></article></div></section>
        <section id="about" class="scz-shop-section scz-shop-info"><h2>About SunChigoz</h2><p>SunChigoz Enterprise is being developed as a solar and renewable-energy business platform, integrating product information, inventory, customer ordering and service workflows.</p></section>
        <section id="contact" class="scz-shop-section scz-shop-info"><h2>Contact</h2><p>Official contact and branch details will be published after they are configured and approved. This development preview does not accept customer enquiries or payments.</p></section>
    </main>
    <footer class="scz-shop-footer"><div class="scz-shop-width"><strong>SunChigoz Enterprise</strong><span>Local development only · No live trading authorized</span></div></footer>
</div>
</body>
</html>
