{!! $communication->body_text !!}

--
{{ $communication->from_name ?: config('mail.from.name') }} · {{ $communication->from_email ?: config('mail.from.address') }}
