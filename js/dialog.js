
(function () {
  "use strict";

  Array.prototype.forEach.call(document.querySelectorAll("[data-dialog]"), function (button) {
    button.addEventListener("click", function () {
      var dialog = document.getElementById(button.getAttribute("data-dialog"));
      if (!dialog || typeof dialog.showModal !== "function") return;

      var name = button.getAttribute("data-name") || "";
      var value = button.getAttribute("data-value");

      Array.prototype.forEach.call(dialog.querySelectorAll("[data-dialog-name]"), function (el) {
        el.textContent = name;
      });
      Array.prototype.forEach.call(dialog.querySelectorAll('input[name="id"]'), function (input) {
        input.value = button.getAttribute("data-id") || "";
      });
      Array.prototype.forEach.call(dialog.querySelectorAll("[data-dialog-value]"), function (field) {
        field.value = value !== null ? value : name;
        field.removeAttribute("aria-invalid");
        var wrapper = field.closest(".field");
        if (wrapper) wrapper.classList.remove("field--error");
        var error = field.id && document.getElementById(field.id + "-error");
        if (error) error.hidden = true;
      });

      dialog.openedBy = button;
      dialog.showModal();
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll("dialog"), function (dialog) {
    Array.prototype.forEach.call(dialog.querySelectorAll("[data-dialog-close]"), function (close) {
      close.addEventListener("click", function () {
        dialog.close();
      });
    });
    dialog.addEventListener("close", function () {
      if (dialog.openedBy) dialog.openedBy.focus();
    });
  });
})();
