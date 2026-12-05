@component('mail::message')
{{ $greeting }}

{{ __('mail.person_new_events.intro', ['person' => $personName]) }}

@foreach ($events as $event)
- **[{{ $event['name'] }}]({{ $event['url'] }})**{{ $event['when'] ? ' – '.$event['when'] : '' }}{{ $event['where'] ? ', '.$event['where'] : '' }}
@endforeach
@if ($more > 0)

{{ __('mail.person_new_events.more', ['count' => $more]) }}
@endif

@component('mail::button', ['url' => $personUrl])
{{ __('mail.person_new_events.action') }}
@endcomponent

{{ __('mail.person_new_events.outro', ['person' => $personName]) }}

@include('mail.partials.unsubscribe')
@endcomponent
