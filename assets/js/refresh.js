document.addEventListener("DOMContentLoaded", () => {
    const SPINNER = ["⠋", "⠙", "⠹", "⠸", "⠼", "⠴", "⠦", "⠧", "⠇", "⠏"];

    const showOverlay = () => {
        let i = 0;
        const overlay = document.createElement("div");
        overlay.setAttribute("data-refresh-overlay", "");
        overlay.textContent = SPINNER[0];
        document.body.appendChild(overlay);
        setInterval(() => {
            overlay.textContent = SPINNER[++i % SPINNER.length];
        }, 150);
    };

    // Safari stops painting the page while a form navigation is pending, so
    // the refresh is a fetch and the page navigates after the response.
    document
        .querySelector("[data-refresh-form]")
        ?.addEventListener("submit", (event) => {
            const form = event.currentTarget;
            event.preventDefault();
            showOverlay();
            fetch(form.action, { method: "POST", body: new FormData(form) })
                .then((response) => {
                    if (!response.ok) throw new Error(response.statusText);
                    window.location.assign(response.url);
                })
                .catch(() => window.location.reload());
        });
});
