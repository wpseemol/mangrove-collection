{{-- Custom body code from the dashboard; runs once per full page load, like the head code. --}}
@php($customBody = Site::setting('custom_body_script'))

@if (filled($customBody))
    {!! preg_replace('/<script\b/i', '<script data-navigate-once', $customBody) !!}
@endif
