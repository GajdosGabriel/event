@extends('prerender.layout')

@section('content')
    <h1>{{ __('persons.seo_title') }}</h1>

    <ul>
        @foreach ($persons as $person)
            <li><a href="{{ \App\Support\PublicUrl::person($person) }}">{{ $person->name }}</a></li>
        @endforeach
    </ul>
@endsection
