(function () {
  function initRepeater(repeater) {
    const items = repeater.querySelector(".dcep-repeater-items");
    const addButton = repeater.querySelector(".dcep-add-row");
    const template = repeater.querySelector(".dcep-template");
    let counter = 0;

    if (!items || !addButton || !template) {
      return;
    }

    items.querySelectorAll("input[name]").forEach(function (input) {
      const match = input.name.match(/\[(\d+)\]\[[^\]]+\]$/);
      if (match) {
        counter = Math.max(counter, Number(match[1]) + 1);
      }
    });

    addButton.addEventListener("click", function () {
      const html = template.innerHTML.replace(/__INDEX__/g, String(counter));
      items.insertAdjacentHTML("beforeend", html);
      counter += 1;
    });

    items.addEventListener("click", function (event) {
      if (!event.target.classList.contains("dcep-remove-row")) {
        return;
      }

      const row = event.target.closest(".dcep-repeater-item");
      if (row) {
        row.remove();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-repeater]").forEach(initRepeater);
  });
})();
