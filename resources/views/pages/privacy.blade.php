<x-app-layout title="Privacy">
    <h1 class="bas-h1">Privacy</h1>
    <p class="bas-lede">What Ibid stores about you, where it goes, and how to get it or delete it. Last updated {{ \Illuminate\Support\Carbon::parse('2026-12-06')->format('j F Y') }}.</p>

    <div class="bas-prose bas-about">
        <h2 class="bas-h2">Who runs Ibid</h2>
        <p>Ibid is a personal project run by <a href="https://azmanov.net">Victor Azmanov</a>, in Belgium. For anything about your data, write to <a href="mailto:{{ config('bas.contact_email') }}">{{ config('bas.contact_email') }}</a>.</p>

        <h2 class="bas-h2">What is stored</h2>
        <ul>
            <li><strong>Your email address</strong>, to send you login links, and when you first confirmed it.</li>
            <li><strong>Your chats</strong>: every question Ibid asked, your answers and questions, and Ibid's replies, so you can come back to them.</li>
            <li><strong>Usage</strong>: what each reply cost, and how much of your free credit you have used.</li>
            <li><strong>Your Anthropic API key</strong>, if you add one, stored encrypted and only used for your own chats.</li>
            <li><strong>Login sessions</strong>: while you are logged in, your IP address and browser name are stored with your session.</li>
        </ul>
        <p>Victor can technically read the stored chats; they are only looked at to fix problems.</p>

        <h2 class="bas-h2">Where it goes</h2>
        <ul>
            <li><strong>Anthropic.</strong> To write each reply, Ibid sends the text of the reading and your chat so far to Anthropic's Claude API. Your email address is not sent. Anthropic handles this data under its own <a href="https://www.anthropic.com/legal/commercial-terms">commercial terms</a> and <a href="https://www.anthropic.com/legal/privacy">privacy policy</a>.</li>
            <li><strong>Hosting.</strong> Ibid runs on a server rented from Hetzner in Nuremberg, Germany. The database and all stored data live there.</li>
            <li><strong>Email.</strong> Login links are sent through Fastmail, so your email address passes through their mail servers.</li>
            <li><strong>Fonts.</strong> The page fonts load from Bunny Fonts (bunny.net), which sees your IP address when it serves them.</li>
        </ul>
        <p>Ibid has no analytics, no advertising and no tracking. It uses only the cookies needed to keep you logged in and to protect forms; your light or dark mode choice is kept in your own browser.</p>

        <h2 class="bas-h2">How long it is kept</h2>
        <ul>
            <li>Your account and chats are kept until you delete them. You can delete a single chat, or your whole account, at any time.</li>
            <li>When you delete your account, everything above is deleted, except one thing: the amount of free credit you had already used is kept under a scrambled code made from your email address (a keyed hash, from which the address can't be read back). It only stops the free credit from starting again if the same address signs up again.</li>
            <li>The web server keeps access logs (IP address, time and page) to run and protect the site, and error logs are kept for 14 days.</li>
        </ul>

        <h2 class="bas-h2">Your rights</h2>
        <p>You can download all your chats (Markdown or JSON) and delete your account in <a href="{{ route('settings') }}">Settings</a>. You can also write to <a href="mailto:{{ config('bas.contact_email') }}">{{ config('bas.contact_email') }}</a> to ask what is stored about you, to correct it, or to object to how it is used. If you are not satisfied, you can complain to the Belgian Data Protection Authority (<a href="https://www.dataprotectionauthority.be">dataprotectionauthority.be</a>).</p>
    </div>
</x-app-layout>
