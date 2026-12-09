@component('mail::message')
{{ $greeting }}

{{ __('mail.canal_message.intro', ['canal' => $canalName]) }}

@foreach ($lines as $line)
{{ $line }}

@endforeach
@component('mail::button', ['url' => $canalUrl])
{{ __('mail.canal_message.action') }}
@endcomponent

@include('mail.partials.unsubscribe')
@endcomponent
