{{-- Plain text part: no HTML escaping, nothing here is rendered as HTML. --}}
{!! __('Your sign in code') !!}: {!! $code !!}

{!! __('Enter this code on :store to sign in. It works for :minutes minutes.', ['store' => app(App\Support\StoreSettings::class)->siteName(), 'minutes' => $minutes]) !!}

{!! __('Did not ask for this? Ignore this email, nobody can sign in without the code.') !!}
