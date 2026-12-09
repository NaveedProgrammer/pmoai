<section class="pmo-quick-start mb-4" id="pmoQuickStart" hidden>
    <section class="pmo-card p-4 border-primary border-opacity-25 position-relative">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" id="pmoQuickStartDismiss" aria-label="Hide quick start"></button>
        <section class="d-flex flex-wrap gap-3 align-items-start">
            <span class="pmo-quick-start__icon"><i class="bi bi-lightbulb"></i></span>
            <section class="flex-grow-1" style="min-width:200px">
                <h2 class="h6 fw-bold mb-1">Quick start — PMO AI in 5 steps</h2>
                <p class="small text-muted mb-3">Follow this once; you can reopen the full guide anytime from <strong>Help</strong> in the menu.</p>
                <ol class="pmo-quick-start__steps small mb-3">
                    <li><strong>Home</strong> — See priority ranking and who needs attention first.</li>
                    <li><strong>Projects</strong> — Open a project; update tasks, risks, and budgets on its tabs.</li>
                    <li><strong>Run AI Analysis</strong> on Home — Refreshes predictions and rankings for all projects.</li>
                    <li><strong>Chat</strong> <i class="bi bi-chat-dots-fill text-primary"></i> (bottom-right) — Ask about the portfolio or, on a project page, that project only.</li>
                    <li><strong>Bell</strong> — Alerts when AI finds risks, deadlines, or priority changes.</li>
                </ol>
                <section class="d-flex flex-wrap gap-2">
                    <a href="{{ route('projects.index') }}" class="btn btn-primary btn-sm">Go to projects</a>
                    <a href="{{ route('help.index') }}" class="btn btn-outline-secondary btn-sm">Full user guide</a>
                </section>
            </section>
        </section>
    </section>
</section>