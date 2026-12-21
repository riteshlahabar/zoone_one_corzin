/*
 * The Back button of both panels (cuba.layouts.breadcrumb).
 *
 * The link's href is a safe page chosen by the server. This goes to the real
 * previous page instead, with its filters and page number, when the browser's
 * own history shows it was a screen of the same panel. Browsers without the
 * Navigation API keep the href. Livewire update requests are never in the history.
 */
(function () {
  "use strict";

  // This file runs again on each wire:navigate visit; listen only once.
  if (window.zoPanelBack) {
    return;
  }

  var RETURNED = "zo-back-returned";
  var GUEST = /^\/(login|register|forgot-password)\/?$/;
  // Screens that add a record: once left, Back never opens them again.
  var ADDS = /\/(create|adjust|request|run)$/;
  var lastClick = 0;

  /** The path inside the panel, or null for any other page, sign-in included. */
  function screenOf(url, origin, panel) {
    var parsed = url ? new URL(url) : null;

    if (!parsed || parsed.origin !== origin) {
      return null;
    }

    var path = parsed.pathname.replace(/\/+$/, "");

    if (path !== panel && path.indexOf(panel + "/") !== 0) {
      return null;
    }

    return GUEST.test(path.slice(panel.length)) ? null : path;
  }

  /**
   * The history index to go back to, or -1. Coming to a screen again closes
   * everything opened since it was first shown, so Back always moves up and two
   * screens never send the user to each other. A page outside the panel, or a
   * sign-in, forgets all that came before it.
   */
  function previousIndex(urls, current, origin, panel) {
    var trail = [];

    for (var i = 0; i <= current; i++) {
      var path = screenOf(urls[i], origin, panel);

      if (path === null) {
        trail = [];
        continue;
      }

      var seen = trail.findIndex(function (step) {
        return step.path === path;
      });

      trail = seen === -1 ? trail : trail.slice(0, seen);
      trail.push({ path: path, index: i });
    }

    for (var j = trail.length - 2; j >= 0; j--) {
      if (!ADDS.test(trail[j].path)) {
        return trail[j].index;
      }
    }

    return -1;
  }

  function goBack(link) {
    var history = window.navigation;
    var current = history && history.currentEntry ? history.currentEntry.index : -1;
    var target = -1;

    if (current > 0) {
      var urls = history.entries().map(function (entry) {
        return entry.url;
      });

      target = previousIndex(urls, current, window.location.origin, link.getAttribute("data-zo-back").replace(/\/+$/, ""));
    }

    if (target === -1) {
      // Replaced, not added: Back on the list must not return to this page.
      window.location.replace(link.href);

      return;
    }

    window.sessionStorage.setItem(RETURNED, "1");
    window.history.go(target - current);
  }

  document.addEventListener("click", function (event) {
    var link = event.target.closest && event.target.closest("[data-zo-back]");

    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
      return;
    }

    event.preventDefault();

    // The second half of a double click must not go back twice.
    if (event.timeStamp - lastClick < 600) {
      return;
    }

    lastClick = event.timeStamp;
    goBack(link);
  });

  /** The browser shows the page as it was left; ask for today's rows. */
  function refreshReturnedPage() {
    if (!window.Livewire || window.sessionStorage.getItem(RETURNED) === null) {
      return;
    }

    window.sessionStorage.removeItem(RETURNED);
    window.Livewire.all().forEach(function (component) {
      component.$wire.$refresh();
    });
  }

  document.addEventListener("livewire:navigated", refreshReturnedPage);
  window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
      refreshReturnedPage();
    }
  });

  window.zoPanelBack = { previousIndex: previousIndex };
})();
