<x-layouts::app :seo="Seo::make('Page not found', 'The page you are looking for doesn\'t exist or has been moved.')->noindex()">
    <div class="container flex flex-col items-center py-24 text-center">
        <p class="font-heading text-8xl font-semibold tracking-tight text-primary/15">404</p>
        <h1 class="font-heading -mt-4 text-3xl font-semibold text-foreground">Page not found</h1>
        <p class="mt-3 max-w-md text-muted-foreground">The page you are looking for doesn&apos;t exist or has been moved.</p>
        <div class="mt-8 flex gap-3">
            <x-ui.button size="lg" :href="route('home')" wire:navigate>Go home</x-ui.button>
            <x-ui.button size="lg" variant="outline" :href="route('shop')" wire:navigate>Browse products</x-ui.button>
        </div>
    </div>
</x-layouts::app>
