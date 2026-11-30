/* ==========================================================================
   Circlo — list filter (List template, DESIGN.md 6.2 and 7.12)

   Filters a list of cards with the toolbar's search and selects, using the
   same GET parameters the form sends (?q=&type=&urgency=&location=), so a
   filtered page can be bookmarked and the back button works.
   Without JavaScript the form still submits and the full list is shown.

   Markup it expects:
     <form class="toolbar" data-filter-form="ID"> … </form>
     <ul id="ID" data-filter-list>
       <li data-type="flood" data-urgency="high" data-location="zone-1">…</li>
     </ul>
     <div class="empty-state" data-filter-empty="ID" hidden>…</div>
     <p class="visually-hidden" role="status" data-filter-status="ID"></p>

   - The search input (name="q") matches the text of each card, or only the
     parts marked data-filter-text when a card has them (for example the item
     name in a table row, so the words in a status select don't match).
   - Every select matches the <li> data attribute with the same name.
   - Pagination is hidden while filters are on: the sample data fits one page.
     Once data storage is decided (DESIGN.md 12.4 #1), the server filters and
     pages the results instead.
   ========================================================================== */
(function () {
  "use strict";

  function normalize(text) {
    return (text || "").toLowerCase().replace(/\s+/g, " ").trim();
  }

  function setUp(form) {
    var listId = form.getAttribute("data-filter-form");
    var list = document.getElementById(listId);
    if (!list) return;

    var items = Array.prototype.slice.call(list.children);
    var empty = document.querySelector('[data-filter-empty="' + listId + '"]');
    var status = document.querySelector('[data-filter-status="' + listId + '"]');
    var pagination = document.querySelector(".pagination");
    var search = form.querySelector('input[name="q"]');
    var noun = list.getAttribute("data-filter-noun") || "result";
    var live = form.hasAttribute("data-filter-live");
    var count = document.querySelector('[data-filter-count="' + listId + '"]');
    var chips = document.querySelector('[data-filter-chips="' + listId + '"]');
    var clearAll = document.querySelector('[data-filter-clear="' + listId + '"]');
    var clearSearch = form.querySelector("[data-search-clear]");
    var iconHref = chips ? chips.getAttribute("data-icon-href") : "";
    var typing = null;
    var URGENCY_RANK = { high: 0, medium: 1, low: 2 };

    if (list.getAttribute("data-sort") === "urgency") {
      items.sort(function (a, b) {
        var doneA = a.getAttribute("data-status") === "resolved" ? 1 : 0;
        var doneB = b.getAttribute("data-status") === "resolved" ? 1 : 0;
        var rankA = URGENCY_RANK[a.getAttribute("data-urgency")];
        var rankB = URGENCY_RANK[b.getAttribute("data-urgency")];
        var dateA = a.getAttribute("data-date") || "";
        var dateB = b.getAttribute("data-date") || "";
        if (rankA === undefined) rankA = 3;
        if (rankB === undefined) rankB = 3;
        return (doneA - doneB) || (rankA - rankB) || (dateA < dateB ? -1 : dateA > dateB ? 1 : 0);
      });
      items.forEach(function (item) { list.appendChild(item); });
    }

    var filters = Array.prototype.map.call(form.querySelectorAll("select[name]"), function (select) {
      return {
        name: select.name,
        control: select,
        get: function () { return select.value; },
        set: function (value) { select.value = value; },
        has: function (value) {
          return Array.prototype.some.call(select.options, function (option) { return option.value === value; });
        },
        label: function () { return select.options[select.selectedIndex].text; }
      };
    });

    Array.prototype.forEach.call(form.querySelectorAll('input[type="radio"][name]'), function (radio) {
      var known = filters.some(function (filter) { return filter.name === radio.name; });
      if (known) return;
      var radios = Array.prototype.slice.call(form.querySelectorAll('input[type="radio"][name="' + radio.name + '"]'));
      var checked = function () {
        return radios.filter(function (r) { return r.checked; })[0];
      };
      filters.push({
        name: radio.name,
        control: radios[0],
        radios: radios,
        get: function () { return checked() ? checked().value : ""; },
        set: function (value) { radios.forEach(function (r) { r.checked = r.value === value; }); },
        has: function (value) { return radios.some(function (r) { return r.value === value; }); },
        label: function () { return checked() ? checked().getAttribute("data-chip-label") || checked().value : ""; }
      });
    });

    function plural(number) {
      return number + " " + noun + (number === 1 ? "" : "s");
    }

    function writeUrl(push) {
      var params = new URLSearchParams();
      if (search && search.value.trim()) params.set("q", search.value.trim());
      filters.forEach(function (filter) {
        if (filter.get()) params.set(filter.name, filter.get());
      });
      var queryString = params.toString();
      var url = window.location.pathname + (queryString ? "?" + queryString : "");
      if (push) window.history.pushState(null, "", url);
      else window.history.replaceState(null, "", url);
    }

    function firstControl() {
      return search || (filters[0] && filters[0].control);
    }

    function chip(label, onRemove) {
      var li = document.createElement("li");
      var button = document.createElement("button");
      button.type = "button";
      button.className = "chip";
      button.setAttribute("aria-label", "Remove filter: " + label);
      button.appendChild(document.createTextNode(label));
      if (iconHref) {
        var svgNs = "http://www.w3.org/2000/svg";
        var svg = document.createElementNS(svgNs, "svg");
        var use = document.createElementNS(svgNs, "use");
        svg.setAttribute("class", "icon");
        svg.setAttribute("aria-hidden", "true");
        svg.setAttribute("focusable", "false");
        use.setAttribute("href", iconHref);
        svg.appendChild(use);
        button.appendChild(svg);
      }
      button.addEventListener("click", function () {
        var next = li.nextElementSibling || li.previousElementSibling;
        var nextLabel = next ? next.querySelector("button").getAttribute("aria-label") : "";
        onRemove();
        writeUrl(false);
        apply(true);
        var again = nextLabel && chips.querySelector('[aria-label="' + CSS.escape(nextLabel) + '"]');
        (again || firstControl()).focus();
      });
      li.appendChild(button);
      return li;
    }

    function renderChips() {
      var any = false;
      if (chips) chips.innerHTML = "";
      if (search && search.value.trim()) {
        any = true;
        if (chips) {
          chips.appendChild(chip("“" + search.value.trim() + "”", function () {
            search.value = "";
          }));
        }
      }
      filters.forEach(function (filter) {
        if (!filter.get()) return;
        any = true;
        if (chips) {
          chips.appendChild(chip(filter.label(), function () {
            filter.set("");
          }));
        }
      });
      if (clearAll) clearAll.hidden = !any;
      if (clearSearch && search) clearSearch.hidden = search.value === "";
    }

    // Put the values from the URL back in the form, so users keep what they chose.
    function readUrl() {
      var params = new URLSearchParams(window.location.search);
      if (search) search.value = params.get("q") || "";
      filters.forEach(function (filter) {
        var value = params.get(filter.name) || "";
        filter.set(filter.has(value) ? value : "");
      });
    }

    function textOf(item) {
      var marked = item.querySelectorAll("[data-filter-text]");
      return marked.length
        ? Array.prototype.map.call(marked, function (el) { return el.textContent; }).join(" ")
        : item.textContent;
    }

    function matches(item, query, skip) {
      if (query !== "" && normalize(textOf(item)).indexOf(query) === -1) return false;
      return filters.every(function (filter) {
        if (filter === skip || !filter.get()) return true;
        return item.getAttribute("data-" + filter.name) === filter.get();
      });
    }

    function renderCounts(query) {
      filters.forEach(function (filter) {
        if (!filter.radios) return;
        filter.radios.forEach(function (radio) {
          var target = radio.parentNode.querySelector("[data-filter-tally]");
          if (!target) return;
          target.textContent = items.filter(function (item) {
            return matches(item, query, filter) &&
              (radio.value === "" || item.getAttribute("data-" + filter.name) === radio.value);
          }).length;
        });
      });
    }

    function apply(announce) {
      var query = search ? normalize(search.value) : "";
      var active = query !== "" || filters.some(function (filter) { return filter.get() !== ""; });
      var shown = 0;

      items.forEach(function (item) {
        var match = matches(item, query, null);
        item.hidden = !match;
        if (match) shown += 1;
      });

      list.hidden = shown === 0;
      if (empty) empty.hidden = shown !== 0;
      if (pagination) pagination.hidden = active;

      if (status && announce) {
        status.textContent = shown === 0
          ? "No " + noun + "s match your search."
          : "Showing " + plural(shown) + ".";
      }
      if (count) {
        count.textContent = shown === 0
          ? "No " + noun + "s found"
          : (active ? "Showing " : "") + plural(shown);
      }
      renderCounts(query);
      renderChips();
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      window.clearTimeout(typing);
      writeUrl(true);
      apply(true);
    });

    if (live) {
      filters.forEach(function (filter) {
        (filter.radios || [filter.control]).forEach(function (control) {
          control.addEventListener("change", function () {
            writeUrl(false);
            apply(true);
          });
        });
      });
      if (search) {
        search.addEventListener("input", function () {
          if (clearSearch) clearSearch.hidden = search.value === "";
          window.clearTimeout(typing);
          typing = window.setTimeout(function () {
            writeUrl(false);
            apply(true);
          }, 250);
        });
      }
    }

    if (clearSearch && search) {
      clearSearch.addEventListener("click", function () {
        search.value = "";
        window.clearTimeout(typing);
        writeUrl(false);
        apply(true);
        search.focus();
      });
    }

    if (clearAll) {
      clearAll.addEventListener("click", function () {
        if (search) search.value = "";
        filters.forEach(function (filter) { filter.set(""); });
        window.clearTimeout(typing);
        writeUrl(false);
        apply(true);
        firstControl().focus();
      });
    }

    window.addEventListener("popstate", function () {
      readUrl();
      apply(true);
    });

    readUrl();
    apply(false);
  }

  Array.prototype.forEach.call(document.querySelectorAll("[data-filter-form]"), setUp);
})();
