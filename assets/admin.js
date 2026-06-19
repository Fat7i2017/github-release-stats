document.addEventListener("DOMContentLoaded", function () {
  var buttons = document.querySelectorAll(".grs-copy-button");

  buttons.forEach(function (button) {
    button.addEventListener("click", function () {
      var text = button.getAttribute("data-copy-text") || "";
      var original = button.textContent;

      var afterCopy = function () {
        button.textContent = "Copied";
        button.classList.add("is-copied");
        window.setTimeout(function () {
          button.textContent = original;
          button.classList.remove("is-copied");
        }, 1600);
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(afterCopy);
        return;
      }

      var helper = document.createElement("textarea");
      helper.value = text;
      helper.setAttribute("readonly", "readonly");
      helper.style.position = "absolute";
      helper.style.left = "-9999px";
      document.body.appendChild(helper);
      helper.select();
      document.execCommand("copy");
      document.body.removeChild(helper);
      afterCopy();
    });
  });
});
