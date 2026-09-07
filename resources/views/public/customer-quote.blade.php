<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $quote->quote_number }}</title>
    <style>*{box-sizing:border-box}body{margin:0;padding:35px 18px;background:#07111f;color:#edf4ff;font-family:Inter,system-ui,sans-serif}.wrap{max-width:850px;margin:auto}.brand{color:#dfbb72;font-weight:900;letter-spacing:.1em}.card{padding:25px;margin:18px 0;border:1px solid #29415e;border-radius:16px;background:#0d1b2e}.price{font-size:2rem;color:#dfbb72}button{padding:13px 20px;border:0;border-radius:8px;background:#dfbb72;font-weight:900}</style>
</head>
<body>
<main class="wrap">
    <div class="brand">AeroBroker India</div>
    <h1>Your helicopter charter options</h1>
    <p>Quotation {{ $quote->quote_number }} · Valid until {{ $quote->valid_until->format('d M Y H:i') }}</p>

    @foreach($quote->options as $option)
        <section class="card">
            <h2>{{ $option->title }}</h2>
            <p>Aircraft: {{ $option->operatorQuote->aircraft->type->name }} · Capacity {{ $option->operatorQuote->aircraft->passenger_capacity }} passengers</p>
            <p class="price">₹{{ number_format($option->total_amount / 100, 2) }}</p>
            <form method="POST" action="{{ URL::temporarySignedRoute('customer-quotes.accept', $quote->valid_until, ['customerQuote' => $quote]) }}">
                @csrf
                <input type="hidden" name="option_id" value="{{ $option->id }}">
                <button>Accept this option</button>
            </form>
        </section>
    @endforeach

    @if($quote->inclusions)
        <section><h3>Inclusions</h3><p>{{ $quote->inclusions }}</p></section>
    @endif

    @if($quote->exclusions)
        <section><h3>Exclusions</h3><p>{{ $quote->exclusions }}</p></section>
    @endif
</main>
</body>
</html>
