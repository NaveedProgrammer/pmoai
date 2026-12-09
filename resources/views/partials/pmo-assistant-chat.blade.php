@php
    $chatUrl = $pmoAssistantChatUrl ?? route('ai.chat');
    $chatScope = $pmoAssistantChatScope ?? 'global';
    $chatTitle = $pmoAssistantChatTitle ?? 'Ask PMO AI';
    $chatSubtitle = $pmoAssistantChatSubtitle ?? 'Portfolio & all projects';
    $chatIntro = $pmoAssistantChatIntro ?? 'Ask about projects, priorities, risks, and budgets.';
@endphp
<button type="button" class="pmo-project-chat-fab" id="pmoAssistantChatFab" aria-label="Open PMO AI chat" title="PMO AI chat">
    <i class="bi bi-chat-dots-fill"></i>
</button>

<aside class="pmo-project-chat is-closed" id="pmoAssistantChat"
    data-chat-url="{{ $chatUrl }}"
    data-chat-scope="{{ $chatScope }}"
    role="dialog"
    aria-label="{{ $chatTitle }}">
    <header class="pmo-project-chat__head">
        <p class="pmo-project-chat__title mb-0">
            <i class="bi bi-robot"></i>
            <span>{{ $chatTitle }}</span>
            @if($chatSubtitle)<span class="small">{{ $chatSubtitle }}</span>@endif
        </p>
        <button type="button" class="btn btn-sm btn-light border pmo-project-chat-close" title="Close chat" aria-label="Close chat"><i class="bi bi-x-lg"></i></button>
    </header>
    <section class="pmo-project-chat__body">
        <div class="pmo-project-chat__messages" id="pmoAssistantChatMessages" role="log" aria-live="polite" aria-relevant="additions">
            <div class="pmo-project-chat__bubble pmo-project-chat__bubble--ai pmo-project-chat__bubble--rich">{{ $chatIntro }}</div>
        </div>
        <div class="pmo-project-chat__thinking is-hidden" id="pmoAssistantChatThinking" aria-hidden="true">
            <div class="pmo-project-chat__bubble pmo-project-chat__bubble--ai pmo-project-chat__bubble--thinking mb-0">
                <span class="pmo-chat-typing"><span></span><span></span><span></span></span> Thinking…
            </div>
        </div>
        <form class="pmo-project-chat__form" id="pmoAssistantChatForm" autocomplete="off">
            <input type="text" class="form-control form-control-sm" id="pmoAssistantChatInput"
                placeholder="{{ $chatScope === 'project' ? 'Ask about this project…' : 'Ask about the portfolio…' }}"
                maxlength="2000" required>
            <button type="submit" class="btn btn-primary btn-sm" id="pmoAssistantChatSend"><i class="bi bi-send-fill"></i></button>
        </form>
    </section>
</aside>