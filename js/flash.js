
(function () {
  "use strict";

  var params = new URLSearchParams(window.location.search);
  var done = params.get("done");
  if (!done) return;

  var alert = document.querySelector('[data-flash="' + CSS.escape(done) + '"]');
  if (alert) alert.hidden = false;

  params.delete("done");
  var rest = params.toString();
  window.history.replaceState(null, "", window.location.pathname + (rest ? "?" + rest : "") + window.location.hash);
})();
