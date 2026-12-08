// Password strength meter and confirm dialogs (kept in a file because the CSP blocks inline scripts).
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
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!window.confirm(f.getAttribute("data-confirm"))) {
        e.preventDefault();
      }
    });
  });
})();
