/*
 * Show / hide password (DESIGN.md 7.12, V5 / V6).
 * Markup: <div class="password-field"> input + <button data-password-toggle
 * aria-controls="INPUT-ID" aria-pressed="false"> with an eye <use>.
 * The button says what it will do ("Show password" / "Hide password").
 */
(function () {
  "use strict";
  var buttons = document.querySelectorAll("[data-password-toggle]");
  Array.prototype.forEach.call(buttons, function (button) {
    var input = document.getElementById(button.getAttribute("aria-controls"));
    if (!input) return;
    var use = button.querySelector("use");
    var base = use ? use.getAttribute("href").replace(/#.*$/, "") : "";

    function render(shown) {
      input.type = shown ? "text" : "password";
      button.setAttribute("aria-pressed", shown ? "true" : "false");
      button.setAttribute("aria-label", shown ? "Hide password" : "Show password");
      button.title = shown ? "Hide password" : "Show password";
      if (use) use.setAttribute("href", base + (shown ? "#eye-off" : "#eye"));
    }

    button.addEventListener("click", function () {
      var start = input.selectionStart;
      var end = input.selectionEnd;
      render(input.type === "password");
      input.focus();
      // Keep the caret where it was.
      try { input.setSelectionRange(start, end); } catch (e) { /* ignore */ }
    });

    // Hide it again before the form is sent, so the browser saves it as a password.
    if (input.form) {
      input.form.addEventListener("submit", function () { render(false); });
    }
    render(false);
  });
})();
