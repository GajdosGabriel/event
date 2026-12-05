@extends('prerender.layout')

@section('content')
    <h1>{{ $name }}</h1>

    @if ($person->bio)
        <p>{{ $person->bio }}</p>
    @endif

    <h2>{{ __('seo.page.upcoming') }} – {{ $person->name }}</h2>
    @include('prerender._events', ['events' => $events])

    @if ($pastEvents->isNotEmpty())
        <h2>{{ __('seo.page.past') }} – {{ $person->name }}</h2>
        @include('prerender._events', ['events' => $pastEvents])
    @endif

    <p><a href="{{ \App\Support\PublicUrl::persons() }}">{{ __('persons.seo_title') }}</a></p>
@endsection
