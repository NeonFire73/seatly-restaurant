@props([
    // Головна закінчується темним блоком з адресою й годинами роботи: підвал продовжує його без шва й без повтору контактів
    'joined' => false,
])

@php
    use App\Services\SiteContent;

    $contacts = SiteContent::contacts();
    $socials = array_filter($contacts['socials']);
@endphp

<footer @class(['on-dark bg-river text-surface', 'mt-24' => ! $joined])>
    <div @class(['container-site', 'pt-14' => ! $joined])>
        <div @class(['flex flex-wrap items-start justify-between gap-x-16 gap-y-8 pb-10', 'border-t border-white/25 pt-10' => $joined])>
            <x-site.logo />

            <nav aria-label="{{ __('site.nav.footer') }}">
                <ul class="flex flex-wrap gap-x-7">
                    @foreach (['menu', 'booking' => 'book', 'about', 'contacts'] as $route => $label)
                        @php
                            if (is_int($route)) {
                                $route = $label;
                            }
                        @endphp
                        <li><a href="{{ locale_route($route) }}" class="inline-flex min-h-11 items-center font-medium hover:text-saffron">{{ __('site.nav.'.$label) }}</a></li>
                    @endforeach
                </ul>
            </nav>

            @unless ($joined)
                <address class="not-italic">
                    @if (SiteContent::address())
                        <p class="flex min-h-11 items-center">{{ SiteContent::address() }}</p>
                    @endif
                    @if ($contacts['phone'])
                        <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="inline-flex min-h-11 items-center font-semibold hover:text-saffron">{{ $contacts['phone'] }}</a></p>
                    @endif
                    @if ($contacts['email'])
                        <p><a href="mailto:{{ $contacts['email'] }}" class="inline-flex min-h-11 items-center hover:text-saffron">{{ $contacts['email'] }}</a></p>
                    @endif
                </address>
            @endunless

            @if ($socials)
                <ul class="-ml-3 flex gap-1" aria-label="{{ __('site.contacts.socials') }}">
                    @foreach ($socials as $network => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex size-11 items-center justify-center hover:text-saffron">
                                <x-site.icon :name="$network" />
                                <span class="sr-only">{{ ucfirst($network) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="flex flex-col gap-x-8 gap-y-1 border-t border-white/25 py-6 text-sm text-white/78 sm:flex-row sm:items-center sm:justify-between">
            <p>{{ __('site.demo_notice') }}</p>
            <ul class="flex flex-wrap gap-x-6">
                <li><a href="{{ locale_route('offer') }}" class="inline-flex min-h-11 items-center hover:text-surface hover:underline">{{ __('site.footer.offer') }}</a></li>
                <li><a href="{{ locale_route('privacy') }}" class="inline-flex min-h-11 items-center hover:text-surface hover:underline">{{ __('site.footer.privacy') }}</a></li>
            </ul>
        </div>
    </div>
</footer>
