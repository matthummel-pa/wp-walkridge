@extends('layouts.app')

@section('content')
  @while(have_posts()) @php(the_post())
    {{-- The home hero and page intro blocks can print the h1. Show the title only when they didn't:
         a blank intro, a password form or page 2 of a split page still needs it. --}}
    @php($body = view()->first(['partials.content-page', 'partials.content'])->render())
    @unless(str_contains($body, '<h1'))
      @include('partials.page-header')
    @endunless
    {!! $body !!}
  @endwhile
@endsection
