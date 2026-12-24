{{-- Оновлення панелі в реальному часі (частина 2, п. 7.11): канали — за роллю працівника.
     Швидкий запасний інтервал — для «Залу» й «Кухні», повільний — для дашборда, розкладу й дзвіночка. --}}
@php
    use App\Support\Live;

    $channels = Live::staffChannelsFor(auth()->user());
@endphp

@auth
    <div
        hidden
        data-live="{{ json_encode([...Live::pageConfig(private: $channels, fallback: 10, slowFallback: 30, keepAlive: 60), 'sharedEcho' => true]) }}"
    ></div>

    @vite('resources/js/admin-live.js')
@endauth
