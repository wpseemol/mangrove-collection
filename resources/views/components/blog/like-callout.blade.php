@props(['engagement', 'signedIn' => false, 'loginUrl'])

<div {{ $attributes->twMerge('flex flex-col items-center gap-3 rounded-3xl bg-secondary/60 px-6 py-8 text-center') }}>
    <p class="font-heading text-xl font-semibold text-foreground">Found this helpful?</p>
    <x-blog.like-button :engagement="$engagement" :signed-in="$signedIn" :login-url="$loginUrl" size="lg" />
</div>
