@component('mail::message')
{{ $greeting }}

{{ __('mail.person_follow.intro', ['person' => $personName]) }}

@component('mail::button', ['url' => $personUrl])
{{ __('mail.person_follow.action') }}
@endcomponent

{{ __('mail.person_follow.outro') }}

@include('mail.partials.unsubscribe')
@endcomponent
