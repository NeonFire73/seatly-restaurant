@php
    use App\Services\SiteContent;

    $contacts = SiteContent::contacts();
    $socials = array_filter($contacts['socials']);
@endphp

<x-layouts::app seo="contacts">
    <div class="container-site grid gap-x-18 gap-y-12 pt-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:pt-18">
        <div>
            <h1 class="text-hero">{{ __('site.nav.contacts') }}</h1>

            <dl class="mt-9 space-y-5">
                @if (SiteContent::address())
                    <div>
                        <dt class="text-ink-soft">{{ __('site.contacts.address') }}</dt>
                        <dd class="mt-1 font-display text-[1.75rem] leading-tight font-medium">{{ SiteContent::address() }}</dd>
                    </div>
                @endif
                @if ($contacts['phone'])
                    <div>
                        <dt class="text-ink-soft">{{ __('site.contacts.phone') }}</dt>
                        <dd class="mt-0.5 text-lg font-semibold"><a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="inline-flex min-h-11 items-center underline decoration-1 underline-offset-6 hover:text-brand">{{ $contacts['phone'] }}</a></dd>
                    </div>
                @endif
                @if ($contacts['email'])
                    <div>
                        <dt class="text-ink-soft">{{ __('site.contacts.email') }}</dt>
                        <dd class="mt-0.5 text-lg font-semibold"><a href="mailto:{{ $contacts['email'] }}" class="inline-flex min-h-11 items-center underline decoration-1 underline-offset-6 hover:text-brand">{{ $contacts['email'] }}</a></dd>
                    </div>
                @endif
            </dl>

            <h2 class="mt-12 text-block">{{ __('site.contacts.hours') }}</h2>
            <x-site.hours class="mt-4" />

            @if ($socials)
                <h2 class="mt-12 text-block">{{ __('site.contacts.socials') }}</h2>
                <ul class="mt-3 flex gap-2">
                    @foreach ($socials as $network => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-card border border-line px-4 font-medium hover:border-ink">
                                <x-site.icon :name="$network" class="size-4" />
                                {{ ucfirst($network) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <x-site.map />
        </div>
    </div>
</x-layouts::app>
