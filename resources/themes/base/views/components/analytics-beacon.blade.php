{{--
    Page view id for the analytics beacon. Put it in the <head> (partials/head.blade.php).
    The script itself is bundled by each theme: resources/themes/{theme}/js/app.js
    imports '../../base/js/analytics.js'.
    $pageViewId is shared with every view by the TrackPageView middleware (null when not tracked).
--}}
@props(['pageViewId' => null])

@php($id = $pageViewId ?? ($__env->shared('pageViewId') ?? null))

@if ($id)
    <meta name="mv-page-view" content="{{ $id }}">
@endif
