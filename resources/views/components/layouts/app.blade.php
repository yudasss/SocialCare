@props(['title' => null, 'pageTitle' => null])

@php
    if ($title) view()->share('title', $title);
    if ($pageTitle ?? $title) view()->share('pageTitle', $pageTitle ?? $title);
@endphp

@include('layouts.app', ['slot' => $slot])

