<x-layouts.auth title="Support conversation" class="about-page">
    <nav class="auth-actions" aria-label="Conversation navigation" style="margin-bottom: 1.5rem">
        <a class="ui-btn ui-btn-secondary" href="{{ route('support.index') }}"><x-icon name="chevron-left" /> Back to {{ $admin ? 'support inbox' : 'your messages' }}</a>
    </nav>
    <h1 class="auth-title">{{ $conversation->subject }}</h1>
    <p class="auth-subtitle">{{ $conversation->name }} · {{ $conversation->email }}</p>
    <x-flash-messages />
    <p class="ui-help">Status <x-badge :status="$conversation->status" style="width: fit-content; flex: none" /></p>
    <section class="about-lifecycle" aria-label="Messages">
        @foreach ($conversation->messages as $message)
            <article class="about-feature" style="margin-bottom: 1rem">
                <strong>{{ $message->from_admin ? ($message->user?->name ?? 'Administrator') : $conversation->name }}</strong>
                <span class="ui-cell-sub">{{ $message->from_admin ? 'Administrator' : 'Sender' }} · {{ $message->created_at->format('M j, Y H:i') }}</span>
                <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $message->body }}</p>
            </article>
        @endforeach
    </section>
    @if ($admin || $conversation->messages->last()?->from_admin)
    <form class="auth-form" method="POST" action="{{ route('support.reply', $conversation) }}">
        @csrf
        <x-form.field name="body" label="Reply" type="textarea" required maxlength="5000" rows="4" />
        <div><button class="ui-btn ui-btn-primary" type="submit">Send reply</button></div>
    </form>
    @else
        <p class="ui-note" role="status">Waiting for an administrator to reply. You can respond here once they answer.</p>
    @endif
    @if ($admin)
        <form class="about-support" method="POST" action="{{ route('support.status', $conversation) }}" data-confirm="{{ $conversation->status === 'resolved' ? 'Reopen this conversation?' : 'Mark this conversation as resolved?' }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $conversation->status === 'resolved' ? 'open' : 'resolved' }}">
            <button class="ui-btn ui-btn-secondary" type="submit">{{ $conversation->status === 'resolved' ? 'Reopen conversation' : 'Mark resolved' }}</button>
        </form>
    @endif
    <p class="ui-help">Replies appear here. Each user reply follows an administrator’s response.</p>
</x-layouts.auth>
