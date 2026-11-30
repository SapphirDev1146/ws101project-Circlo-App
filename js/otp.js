/* ==========================================================================
   Circlo — one-time code (DESIGN.md 7.12, V7 Verify email)

   Front-end only. The backend sends, checks and expires the code.

   Markup it expects (see verify_email.html):
     <form data-otp-form>
       <fieldset class="field field--group">
         <div class="otp__digits"> six <input class="field__input otp__digit"> </div>
         <p class="field__error" id="otp-error" hidden>…</p>
       </fieldset>
       <input type="hidden" name="otp" data-otp-value>   ← the server reads this
       <button type="submit">Verify email</button>
     </form>
     <form data-otp-resend data-resend-wait="60">
       <button data-otp-resend-button>Resend code<span data-otp-timer-wrap> in
         <span data-otp-timer>1:00</span></span></button>
       <p class="visually-hidden" role="status" data-otp-announce></p>
     </form>

   Digit boxes: digits only, typing moves to the next box, Backspace on an
   empty box goes back, arrow keys / Home / End move, pasting or autofilling
   a whole code fills all six.

   States: each banner in the card has data-flash="sent | unverified | resent |
   invalid | expired | verified". The server shows one by removing "hidden"
   (or by sending ?done=WORD, which js/flash.js shows). This script reacts to
   the one that is showing: invalid → red boxes, expired → Resend works now,
   verified → boxes locked.

   Resend: a countdown (data-resend-wait seconds, default 60) keeps the button
   disabled. It counts from when the code was sent, kept in sessionStorage,
   so refreshing the page doesn't restart or skip the wait.

   FRONT-END DEMO ONLY: with data-demo-next="url" on the code form, 000000
   shows "wrong code", 111111 shows "code expired" and any other 6 digits
   shows "verified", then opens that url. With data-demo-resend on the resend
   form, Resend shows "A new code is on its way" without a POST. Remove both
   attributes when the backend handles the forms.
   ========================================================================== */
(function () {
  "use strict";

  var form = document.querySelector("[data-otp-form]");
  if (!form) return;

  var LENGTH = 6;
  var DEMO_CODES = { "000000": "invalid", "111111": "expired" };
  var STORE_KEY = "circlo-otp-sent-at";

  var card = form.closest(".auth-card") || document;
  var digits = Array.prototype.slice.call(form.querySelectorAll(".otp__digit"));
  var hiddenValue = form.querySelector("[data-otp-value]");
  var field = form.querySelector(".field");
  var error = document.getElementById("otp-error");
  var errorText = error && error.querySelector(".field__error-text");
  var submit = form.querySelector('button[type="submit"]');
  var submitLabel = submit ? submit.textContent : "";

  // ---- Banners ------------------------------------------------------------
  function banner(name) {
    return card.querySelector('[data-flash="' + name + '"]');
  }

  function isShowing(name) {
    var el = banner(name);
    return !!el && !el.hidden;
  }

  function showState(name) {
    Array.prototype.forEach.call(card.querySelectorAll("[data-flash]"), function (el) {
      el.hidden = el.getAttribute("data-flash") !== name;
    });
  }

  // ---- Digit boxes --------------------------------------------------------
  function code() {
    return digits.map(function (input) { return input.value; }).join("");
  }

  function sync() {
    digits.forEach(function (input) {
      input.classList.toggle("otp__digit--filled", input.value !== "");
    });
    if (hiddenValue) hiddenValue.value = code();
  }

  function clearDigits() {
    digits.forEach(function (input) { input.value = ""; });
    sync();
  }

  // Put several digits in, starting at box `start`; focus the box after them.
  function fill(start, text) {
    var chars = text.replace(/\D/g, "").split("");
    var index = start;
    chars.forEach(function (char) {
      if (index < LENGTH) {
        digits[index].value = char;
        index += 1;
      }
    });
    sync();
    digits[Math.min(index, LENGTH - 1)].focus();
  }

  // Red boxes. With a message it also shows the field error under the boxes;
  // without one (wrong code) the banner above says what happened.
  function setInvalid(invalid, message) {
    digits.forEach(function (input) {
      if (invalid) input.setAttribute("aria-invalid", "true");
      else input.removeAttribute("aria-invalid");
    });
    if (field) field.classList.toggle("field--error", invalid);
    if (error && errorText) {
      errorText.textContent = invalid && message ? message : "";
      error.hidden = !(invalid && message);
    }
  }

  function focusFirstEmpty() {
    var empty = digits.filter(function (input) { return input.value === ""; })[0];
    (empty || digits[0]).focus();
  }

  digits.forEach(function (input, index) {
    input.addEventListener("focus", function () {
      // Typing over a filled box replaces its digit
      window.requestAnimationFrame(function () { input.select(); });
    });

    input.addEventListener("keydown", function (event) {
      var key = event.key;
      if (/^\d$/.test(key)) {
        event.preventDefault();
        input.value = key;
        sync();
        setInvalid(false);
        if (index < LENGTH - 1) digits[index + 1].focus();
      } else if (key === "Backspace" && input.value === "" && index > 0) {
        event.preventDefault();
        digits[index - 1].value = "";
        sync();
        digits[index - 1].focus();
      } else if (key === "ArrowLeft" && index > 0) {
        event.preventDefault();
        digits[index - 1].focus();
      } else if (key === "ArrowRight" && index < LENGTH - 1) {
        event.preventDefault();
        digits[index + 1].focus();
      } else if (key === "Home") {
        event.preventDefault();
        digits[0].focus();
      } else if (key === "End") {
        event.preventDefault();
        digits[LENGTH - 1].focus();
      }
    });

    // Phone keyboards, autofill ("one-time-code") and anything keydown missed
    input.addEventListener("input", function () {
      var value = input.value.replace(/\D/g, "");
      if (value.length > 1) {
        input.value = "";
        fill(value.length >= LENGTH ? 0 : index, value.slice(0, LENGTH));
      } else {
        input.value = value;
        sync();
        if (value && index < LENGTH - 1) digits[index + 1].focus();
      }
      setInvalid(false);
    });

    input.addEventListener("paste", function (event) {
      var data = event.clipboardData || window.clipboardData;
      var pasted = data ? data.getData("text").replace(/\D/g, "") : "";
      event.preventDefault();
      if (!pasted) return;
      fill(pasted.length >= LENGTH ? 0 : index, pasted.slice(0, LENGTH));
      setInvalid(false);
    });
  });

  function setLoading(label) {
    if (!submit) return;
    submit.disabled = !!label;
    submit.textContent = label || submitLabel;
  }

  function lock() {
    digits.forEach(function (input) { input.disabled = true; });
  }

  // ---- Resend and its countdown -------------------------------------------
  var resendForm = document.querySelector("[data-otp-resend]");
  var resendButton = resendForm && resendForm.querySelector("[data-otp-resend-button]");
  var timerWrap = resendForm && resendForm.querySelector("[data-otp-timer-wrap]");
  var timer = resendForm && resendForm.querySelector("[data-otp-timer]");
  var announce = resendForm && resendForm.querySelector("[data-otp-announce]");
  var wait = resendForm ? (parseInt(resendForm.getAttribute("data-resend-wait"), 10) || 60) : 60;
  var sentAt = 0;
  var ticking = null;

  function readSentAt() {
    try { return parseInt(window.sessionStorage.getItem(STORE_KEY), 10) || 0; } catch (e) { return 0; }
  }

  function writeSentAt(time) {
    sentAt = time;
    try { window.sessionStorage.setItem(STORE_KEY, String(time)); } catch (e) { /* private mode */ }
  }

  function format(seconds) {
    var s = seconds % 60;
    return Math.floor(seconds / 60) + ":" + (s < 10 ? "0" : "") + s;
  }

  function tick() {
    if (!resendButton) return;
    var left = Math.ceil((sentAt + wait * 1000 - Date.now()) / 1000);
    if (left > 0) {
      resendButton.disabled = true;
      if (timerWrap) timerWrap.hidden = false;
      if (timer) timer.textContent = format(left);
      return;
    }
    var wasCounting = resendButton.disabled;
    resendButton.disabled = false;
    if (timerWrap) timerWrap.hidden = true;
    window.clearInterval(ticking);
    ticking = null;
    // One message when the wait ends, not one per second
    if (wasCounting && announce) announce.textContent = "You can send a new code now.";
  }

  function startCountdown(time) {
    writeSentAt(time);
    if (announce) announce.textContent = "";
    tick();
    if (!ticking) ticking = window.setInterval(tick, 1000);
  }

  // A code was just sent (sign-up, resend) or nothing is stored yet: count
  // from now. Otherwise carry on from the stored time.
  var stored = readSentAt();
  startCountdown(isShowing("sent") || isShowing("resent") || !stored ? Date.now() : stored);

  if (resendForm) {
    resendForm.addEventListener("submit", function (event) {
      if (resendButton && resendButton.disabled) {
        event.preventDefault();
        return;
      }
      if (!resendForm.hasAttribute("data-demo-resend")) return; // real POST
      event.preventDefault();
      showState("resent");
      setInvalid(false);
      clearDigits();
      startCountdown(Date.now());
      digits[0].focus();
    });
  }

  // ---- Results ------------------------------------------------------------
  function onInvalid() {
    showState("invalid");
    clearDigits();
    setInvalid(true);
    digits[0].focus();
  }

  function onExpired() {
    showState("expired");
    clearDigits();
    setInvalid(false);
    startCountdown(Date.now() - wait * 1000); // Resend works straight away
    if (resendButton) resendButton.focus();
  }

  function onVerified() {
    var next = form.getAttribute("data-demo-next");
    showState("verified");
    setInvalid(false);
    lock();
    setLoading(submit ? submit.getAttribute("data-done-label") || "Opening Circlo…" : "");
    if (resendButton) resendButton.disabled = true;
    window.clearInterval(ticking);
    try { window.sessionStorage.removeItem(STORE_KEY); } catch (e) { /* ignore */ }
    if (next) window.setTimeout(function () { window.location.href = next; }, 1400);
  }

  form.setAttribute("novalidate", "");
  form.addEventListener("submit", function (event) {
    var value = code();
    if (value.length < LENGTH) {
      event.preventDefault();
      setInvalid(true, "Enter all 6 digits of the code.");
      focusFirstEmpty();
      return;
    }
    if (!form.hasAttribute("data-demo-next")) return; // real POST

    event.preventDefault();
    setLoading(submit ? submit.getAttribute("data-loading-label") || "Checking…" : "");
    window.setTimeout(function () {
      var result = DEMO_CODES[value] || "verified";
      if (result === "verified") {
        onVerified();
        return;
      }
      setLoading("");
      if (result === "invalid") onInvalid();
      else onExpired();
    }, 700);
  });

  // ---- State shown by the server or ?done= on load -------------------------
  sync();
  if (isShowing("verified")) {
    onVerified();
  } else if (isShowing("expired")) {
    startCountdown(Date.now() - wait * 1000);
  } else if (isShowing("invalid")) {
    setInvalid(true);
    digits[0].focus();
  } else {
    digits[0].focus();
  }
})();
