{{--
    Page links for a Livewire component using `WithPagination` (real ?page= links for crawlers,
    intercepted by `gotoPage()` for visitors):
      <x-pagination :page="$products['meta']['current_page']" :last-page="$products['meta']['last_page']" />
--}}
@props(['page' => 1, 'lastPage' => 1, 'pageName' => 'page'])

@php
    $pages = collect([1, $lastPage, $page - 1, $page, $page + 1])
        ->filter(fn ($p) => $p >= 1 && $p <= $lastPage)
        ->unique()
        ->sort()
        ->values();

    $window = [];
    foreach ($pages as $index => $p) {
        if ($index > 0 && $p - $pages[$index - 1] > 1) {
            $window[] = '…';
        }
        $window[] = $p;
    }

    $url = fn (int $target) => request()->fullUrlWithQuery([$pageName => $target > 1 ? $target : null]);
    $link = 'inline-flex size-9 items-center justify-center rounded-lg text-sm font-medium transition-all hover:bg-muted';
@endphp

@if ($lastPage > 1)
    <nav role="navigation" aria-label="pagination" {{ $attributes->twMerge('mx-auto mt-8 flex w-full justify-center') }}>
        <ul class="flex items-center gap-0.5">
            <li>
                <a href="{{ $url(max(1, $page - 1)) }}" wire:click.prevent="gotoPage({{ max(1, $page - 1) }}, '{{ $pageName }}')" aria-label="Go to previous page" @class(['inline-flex h-9 items-center gap-1 rounded-lg px-2.5 pl-1.5 text-sm font-medium hover:bg-muted', 'pointer-events-none opacity-50' => $page <= 1]) @if ($page <= 1) aria-disabled="true" @endif>
                    <x-lucide-chevron-left class="size-4" /><span class="hidden sm:block">Previous</span>
                </a>
            </li>
            @foreach ($window as $item)
                @if ($item === '…')
                    <li><span aria-hidden="true" class="flex size-9 items-center justify-center"><x-lucide-ellipsis class="size-4" /></span></li>
                @else
                    <li>
                        <a href="{{ $url($item) }}" wire:click.prevent="gotoPage({{ $item }}, '{{ $pageName }}')" @if ($item === $page) aria-current="page" @endif
                            @class([$link, 'border border-border bg-background' => $item === $page])>{{ $item }}</a>
                    </li>
                @endif
            @endforeach
            <li>
                <a href="{{ $url(min($lastPage, $page + 1)) }}" wire:click.prevent="gotoPage({{ min($lastPage, $page + 1) }}, '{{ $pageName }}')" aria-label="Go to next page" @class(['inline-flex h-9 items-center gap-1 rounded-lg px-2.5 pr-1.5 text-sm font-medium hover:bg-muted', 'pointer-events-none opacity-50' => $page >= $lastPage]) @if ($page >= $lastPage) aria-disabled="true" @endif>
                    <span class="hidden sm:block">Next</span><x-lucide-chevron-right class="size-4" />
                </a>
            </li>
        </ul>
    </nav>
@endif
