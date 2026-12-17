(function () {
  function toCurrency(value, currency) {
    return new Intl.NumberFormat("en-US", {
      style: "currency",
      currency: "USD",
      maximumFractionDigits: 0,
    }).format(value).replace("$", currency);
  }

  function byLabel(items, label) {
    return items.find(function (item) {
      return item.label === label;
    }) || items[0];
  }

  function activateButton(group, value) {
    group.querySelectorAll("[data-value]").forEach(function (button) {
      button.classList.toggle("is-active", button.dataset.value === value);
    });
  }

  function initPlanner(root) {
    const rawConfig = root.getAttribute("data-dcep-config");
    if (!rawConfig) {
      return;
    }

    const config = JSON.parse(rawConfig);
    const state = {
      service: config.services[0]?.label || "",
      size: config.sizes[1]?.label || config.sizes[0]?.label || "",
      material: config.materials[0]?.label || "",
      location: config.locations[0]?.label || "",
      timeline: config.timelines[0]?.label || "",
    };

    const displays = {
      sizeInput: root.querySelector('[data-display="sizeInput"]'),
      minEstimate: root.querySelector('[data-display="minEstimate"]'),
      maxEstimate: root.querySelector('[data-display="maxEstimate"]'),
      serviceNote: root.querySelector('[data-display="serviceNote"]'),
    };

    const hiddenFields = {};
    root.querySelectorAll("[data-hidden-field]").forEach(function (field) {
      hiddenFields[field.dataset.hiddenField] = field;
    });

    function syncHiddenFields(minEstimate, maxEstimate) {
      Object.keys(state).forEach(function (key) {
        if (hiddenFields[key]) {
          hiddenFields[key].value = state[key];
        }
      });

      if (hiddenFields.min_estimate) {
        hiddenFields.min_estimate.value = String(minEstimate);
      }

      if (hiddenFields.max_estimate) {
        hiddenFields.max_estimate.value = String(maxEstimate);
      }
    }

    function updateEstimate() {
      const service = byLabel(config.services, state.service);
      const size = byLabel(config.sizes, state.size);
      const material = byLabel(config.materials, state.material);
      const location = byLabel(config.locations, state.location);
      const timeline = byLabel(config.timelines, state.timeline);

      const multiplier =
        Number(size.multiplier || 1) *
        Number(material.multiplier || 1) *
        Number(location.multiplier || 1) *
        Number(timeline.multiplier || 1);

      const minEstimate = Math.round(Number(service.base_min || 0) * multiplier);
      const maxEstimate = Math.round(Number(service.base_max || 0) * multiplier);

      if (displays.sizeInput) {
        displays.sizeInput.value = state.size;
      }

      if (displays.minEstimate) {
        displays.minEstimate.textContent = toCurrency(minEstimate, config.currency || "$");
      }

      if (displays.maxEstimate) {
        displays.maxEstimate.textContent = toCurrency(maxEstimate, config.currency || "$");
      }

      if (displays.serviceNote) {
        displays.serviceNote.textContent = service.note || config.quoteNote || "";
      }

      syncHiddenFields(minEstimate, maxEstimate);
    }

    root.querySelectorAll("[data-role='service']").forEach(function (button) {
      button.addEventListener("click", function () {
        state.service = button.dataset.value;
        activateButton(button.closest("[data-group='service']"), state.service);
        updateEstimate();
      });
    });

    root.querySelectorAll("[data-role='size']").forEach(function (button) {
      button.addEventListener("click", function () {
        state.size = button.dataset.value;
        activateButton(button.closest("[data-group='size']"), state.size);
        updateEstimate();
      });
    });

    root.querySelectorAll("[data-role='location']").forEach(function (button) {
      button.addEventListener("click", function () {
        state.location = button.dataset.value;
        activateButton(button.closest("[data-group='location']"), state.location);
        updateEstimate();
      });
    });

    root.querySelectorAll("[data-role='timeline']").forEach(function (button) {
      button.addEventListener("click", function () {
        state.timeline = button.dataset.value;
        activateButton(button.closest("[data-group='timeline']"), state.timeline);
        updateEstimate();
      });
    });

    const materialSelect = root.querySelector("[data-role='material']");
    if (materialSelect) {
      materialSelect.addEventListener("change", function () {
        state.material = materialSelect.value;
        updateEstimate();
      });
    }

    updateEstimate();
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".dcep-planner").forEach(initPlanner);
  });
})();
