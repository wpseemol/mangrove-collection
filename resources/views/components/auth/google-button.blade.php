{{--
    Backward-compatible alias for the multi-provider social buttons.
    Prefer <x-auth.social-buttons /> for new markup.
--}}
@props(['label' => null, 'divider' => true, 'redirect' => null])

<x-auth.social-buttons :divider="$divider" :redirect="$redirect" :signup="filled($label) && str_contains(strtolower((string) $label), 'sign up')" />
