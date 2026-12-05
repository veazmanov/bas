<x-app-layout title="Sign-up request">
    <h1 class="bas-h1">Sign-up request</h1>

    @if (session('status'))
        <div class="rp-flash mb-4">{{ session('status') }}</div>
    @endif

    <div class="bas-prose bas-about">
        <p><strong>{{ $user->email }}</strong> asked to join Ibid {{ $user->created_at->diffForHumans() }}.</p>

        @if ($user->approved_at)
            <p>Approved {{ $user->approved_at->diffForHumans() }}.</p>
        @elseif ($user->declined_at)
            <p>Declined {{ $user->declined_at->diffForHumans() }}.</p>
        @endif
    </div>

    @if (! $user->approved_at)
        @include('admin.decide', ['user' => $user])
    @endif
</x-app-layout>
