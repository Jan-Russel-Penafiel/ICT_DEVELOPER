<?php
$assistantIsSignedIn = auth()->loggedIn();
$hidePortalSearch = $hidePortalSearch ?? false;
?>
<?php if ($assistantIsSignedIn && ! $hidePortalSearch): ?>
    <section
        class="portal-search-widget"
        data-portal-search
        data-endpoint="<?= esc(site_url('assistant/search')) ?>"
        aria-label="Search portal records"
    >
        <form class="portal-search-form" data-portal-search-form role="search">
            <label class="portal-search-sr-only" for="portal-search-query">Search records available to your account</label>
            <input
                class="portal-search-input"
                id="portal-search-query"
                name="query"
                type="search"
                minlength="2"
                maxlength="300"
                placeholder="Search all portal records..."
                autocomplete="off"
                required
            >
        </form>
        <div class="portal-search-results" data-portal-search-results hidden>
            <p class="portal-search-status" data-portal-search-status role="status" aria-live="polite"></p>
            <ul class="portal-search-list" data-portal-search-list></ul>
        </div>
    </section>
    <script src="<?= base_url('assets/js/portal-search.js?v=5') ?>" defer></script>
<?php endif ?>
<?php if (! empty($showAssistantChat)): ?>
<section
    class="assistant-widget assistant-widget-public"
    data-assistant-widget
    data-endpoint="<?= esc(site_url('assistant/chat')) ?>"
    aria-label="Support Chat"
>
    <button class="assistant-launcher" type="button" data-assistant-toggle aria-expanded="false" aria-controls="assistant-panel">
        <svg class="assistant-launcher-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-chat"></use></svg>
        <span class="assistant-launcher-label">Open Support Chat</span>
    </button>
    <div class="assistant-panel" id="assistant-panel" data-assistant-panel hidden>
        <header class="assistant-header">
            <div>
                <strong>Support Chat</strong>
                <small>Answers based on information in this system</small>
            </div>
            <button type="button" class="assistant-close" data-assistant-close aria-label="Close assistant">×</button>
        </header>
        <div class="assistant-privacy">
            AI responses may be inaccurate. Messages and chat history are sent to Google Gemini; do not share passwords or personal information.
        </div>
        <div class="assistant-messages" data-assistant-messages aria-live="polite" aria-relevant="additions">
            <p class="assistant-message assistant-message-bot">Hi! Ask about portal services, requests, Campus ID, or ICT support.</p>
        </div>
        <form class="assistant-form" data-assistant-form>
            <label class="assistant-sr-only" for="assistant-question">Your question</label>
            <textarea id="assistant-question" name="question" rows="2" maxlength="1000" placeholder="Type your message..." required></textarea>
            <button class="button" type="submit">Send</button>
        </form>
        <p class="assistant-status" data-assistant-status role="status"></p>
    </div>
</section>
<script src="<?= base_url('assets/js/assistant.js?v=11') ?>" defer></script>
<?php endif ?>
