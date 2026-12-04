@props(['title' => null])

@php
    if ($title) view()->share('title', $title);
@endphp

@include('layouts.public', ['slot' => $slot])

