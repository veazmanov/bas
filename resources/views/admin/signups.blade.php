<x-app-layout title="Sign-up requests">
    <h1 class="bas-h1">Sign-up requests</h1>
    <p class="bas-lede">New readers wait here until you approve them; approving sends them a login link. {{ \App\Models\User::whereNotNull('approved_at')->count() }} of {{ config('bas.max_users') }} places are taken.</p>

    @if (session('status'))
        <div class="rp-flash mb-4">{{ session('status') }}</div>
    @endif

    <h2 class="bas-h2">Waiting</h2>
    @forelse ($pending as $user)
        <div class="bas-course flex flex-wrap items-center justify-between gap-3">
            <div>
                <strong>{{ $user->email }}</strong>
                <div class="bas-meta">asked {{ $user->created_at->diffForHumans() }}</div>
            </div>
            @include('admin.decide', ['user' => $user])
        </div>
    @empty
        <p class="bas-meta">No requests waiting.</p>
    @endforelse

    @if ($recent->isNotEmpty())
        <h2 class="bas-h2 mt-8">Decided</h2>
        <ul class="bas-list">
            @foreach ($recent as $user)
                <li>
                    <span>{{ $user->email }}</span>
                    <span class="bas-meta">
                        @if ($user->approved_at) approved {{ $user->approved_at->diffForHumans() }}
                        @else declined {{ $user->declined_at->diffForHumans() }} · <a href="{{ \App\Http\Controllers\SignupController::signed('signups.review', $user) }}">approve after all</a>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
