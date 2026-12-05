<div class="mt-4 flex flex-wrap gap-3" x-data="{ busy: false }">
    <form method="POST" action="{{ \App\Http\Controllers\SignupController::signed('signups.approve', $user) }}" @submit="busy = true">
        @csrf
        <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="busy">Approve</button>
    </form>
    @unless ($user->declined_at)
        <form method="POST" action="{{ \App\Http\Controllers\SignupController::signed('signups.decline', $user) }}" @submit="busy = true">
            @csrf
            <button type="submit" class="rp-btn" x-bind:disabled="busy">Decline</button>
        </form>
    @endunless
</div>
