// Password strength meter and in-page confirmation dialogs.
(function () {
  var pw = document.querySelector("[data-strength]");
  var meter = document.getElementById("meter");
  var text = document.getElementById("meter-text");
  if (pw && meter) {
    pw.addEventListener("input", function () {
      var v = pw.value,
        score = 0,
        missing = [];
      var checks = [
        [v.length >= 8, "8+ characters"],
        [/[A-Z]/.test(v), "uppercase"],
        [/[a-z]/.test(v), "lowercase"],
        [/\d/.test(v), "number"],
        [/[^A-Za-z0-9]/.test(v), "special character"],
        [/^[\x20-\x7E]*$/.test(v), "ASCII characters only (no emoji or Unicode)"],
      ];
      checks.forEach(function (c) {
        if (c[0]) {
          score++;
        } else {
          missing.push(c[1]);
        }
      });
      meter.className = "meter s" + score;
      text.textContent =
        score === 6 ? "Strong password" : "Still needs: " + missing.join(", ");
    });
  }

  var forms = document.querySelectorAll("form[data-confirm]");
  if (!forms.length) {
    return;
  }

  var dialog = document.createElement("dialog");
  dialog.className = "confirm-dialog";
  dialog.setAttribute("aria-labelledby", "confirm-dialog-message");

  var message = document.createElement("p");
  message.id = "confirm-dialog-message";
  var actions = document.createElement("div");
  actions.className = "confirm-dialog-actions";
  var cancel = document.createElement("button");
  cancel.type = "button";
  cancel.className = "btn secondary";
  cancel.textContent = "Cancel";
  var accept = document.createElement("button");
  accept.type = "button";
  accept.className = "btn";
  accept.textContent = "Continue";

  actions.appendChild(cancel);
  actions.appendChild(accept);
  dialog.appendChild(message);
  dialog.appendChild(actions);
  document.body.appendChild(dialog);

  var pendingForm = null;
  var pendingSubmitter = null;
  cancel.addEventListener("click", function () {
    dialog.close();
    pendingForm = null;
    pendingSubmitter = null;
  });
  accept.addEventListener("click", function () {
    var form = pendingForm;
    var submitter = pendingSubmitter;
    dialog.close();
    pendingForm = null;
    pendingSubmitter = null;
    if (!form) {
      return;
    }

    form.dataset.confirmed = "true";
    if (typeof form.requestSubmit === "function") {
      if (submitter) {
        form.requestSubmit(submitter);
      } else {
        form.requestSubmit();
      }
    } else {
      form.submit();
    }
  });

  forms.forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (form.dataset.confirmed === "true") {
        delete form.dataset.confirmed;
        return;
      }

      event.preventDefault();
      pendingForm = form;
      pendingSubmitter = event.submitter || null;
      message.textContent =
        form.getAttribute("data-confirm") || "Are you sure you want to continue?";
      dialog.showModal();
      cancel.focus();
    });
  });
})();
