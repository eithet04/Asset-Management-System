<x-layouts.auth title="Contact support" class="about-page">
    <h1 class="auth-title">{{ $admin ? 'Support inbox' : 'Contact support' }}</h1>
    <p class="auth-subtitle">{{ $admin ? 'Open a conversation to reply to the sender or mark it resolved.' : 'Send a message to the Axora administrators and follow the conversation here.' }}</p>
    <x-flash-messages />
    @unless ($admin)
    <div class="about-features">
        @forelse ($administrators as $administrator)
            <article class="about-feature">
                <h2>{{ $administrator->name }}</h2>
                <p>Administrator</p>
                <a class="ui-link" href="mailto:{{ $administrator->email }}">{{ $administrator->email }}</a>
            </article>
        @empty
            <p>No active administrator is listed. You can still leave a message for review.</p>
        @endforelse
    </div>
    <section class="about-lifecycle">
        <h2>New message</h2>
        <form class="auth-form" method="POST" action="{{ route('support.store') }}">
            @csrf
            <x-form.field name="name" label="Your name" :value="auth()->user()?->name" required maxlength="255" />
            <x-form.field name="email" label="Email address" type="email" :value="auth()->user()?->email" required maxlength="255" />
            <x-form.field name="subject" label="Subject" required maxlength="200" />
            <x-form.field name="body" label="Message" type="textarea" required maxlength="5000" rows="5" />
            <button class="ui-btn ui-btn-primary" type="submit">Send message</button>
        </form>
        @guest
            <p>Keep this browser session to read replies here. Sign in before sending if you want the conversation saved to your account.</p>
        @endguest
    </section>
    @endunless
    <section class="about-lifecycle">
        <h2>{{ $admin ? 'All conversations' : 'Your conversations' }}</h2>
        <ul class="ui-feed">
            @forelse ($conversations as $conversation)
                <li class="support-message-row"><a class="support-message-link" href="{{ route('support.show', $conversation) }}"><span>
                    <strong>{{ $conversation->subject }}</strong>
                    <span class="ui-cell-sub">{{ $conversation->name }} · {{ $conversation->updated_at->diffForHumans() }}</span>
                </span>
                        <x-badge :status="$conversation->status" style="width: fit-content; flex: none" />
                    </a>
                </li>
            @empty
                <li>No messages yet.</li>
            @endforelse
        </ul>
        {{ $conversations->links() }}
    </section>
    <div class="about-support"><a class="ui-link" href="{{ route('about') }}">About Axora</a><a class="ui-link" href="{{ route('home') }}">Back to workspace</a></div>
</x-layouts.auth>
