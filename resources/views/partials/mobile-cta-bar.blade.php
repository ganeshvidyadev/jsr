<style>
    .jsr-mobile-cta {
        display: none;
    }
    @media (max-width: 768px) {
        body {
            padding-bottom: calc(70px + env(safe-area-inset-bottom, 0px));
        }
        .jsr-mobile-cta {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 55;
            display: grid;
            grid-template-columns: 1fr 1fr 1.25fr;
            gap: 8px;
            padding: 10px 12px calc(10px + env(safe-area-inset-bottom, 0px));
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid #cbd5e1;
            box-shadow: 0 -6px 20px rgba(15, 23, 42, 0.08);
        }
        .jsr-mobile-cta a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 10px;
            border-radius: 9999px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .jsr-mobile-cta .mcta-call {
            background: #f1f5f9;
            color: #0b2e4f;
            border: 1px solid #cbd5e1;
        }
        .jsr-mobile-cta .mcta-wa {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .jsr-mobile-cta .mcta-quote {
            background: #0b2e4f;
            color: #ffffff;
            border: 1px solid #0b2e4f;
        }
    }
</style>
<nav class="jsr-mobile-cta" aria-label="Quick contact actions">
    <a class="mcta-call" href="tel:+918595941674">Call Now</a>
    <a class="mcta-wa" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    <a class="mcta-quote" href="{{ $quoteUrl ?? route('flights.create') }}">Instant Quote</a>
</nav>
