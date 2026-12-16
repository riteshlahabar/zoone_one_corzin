/*
 * Keeps exactly one sidebar link highlighted.
 *
 * Cuba's sidebar-menu.js compares the path only, so two links to one screen
 * that differ by a filter (All Vendors / Pending Approvals) both light up, and
 * an edit or detail page lights up none. This replaces its choice with the rule
 * of App\Support\ActiveMenuLink: the link to this path whose query is all in
 * the URL, the most specific first; on a page with no link of its own, the one
 * the server marked with data-zo-active.
 *
 * Loaded straight after sidebar-menu.js, so it re-runs on every wire:navigate
 * visit and Back. Filtering changes the URL without a page load, so it also
 * looks again after each Livewire update.
 */
(function ($) {
  "use strict";

  function linkForUrl($nav) {
    var query = Array.from(new URLSearchParams(window.location.search)).map(String);
    var best = null;
    var bestScore = -1;

    $nav.find("a[href]").each(function () {
      if (this.origin !== window.location.origin || this.pathname !== window.location.pathname) {
        return;
      }

      var wanted = Array.from(new URLSearchParams(this.search)).map(String);
      var matches = wanted.every(function (pair) {
        return query.indexOf(pair) !== -1;
      });

      if (matches && wanted.length > bestScore) {
        best = this;
        bestScore = wanted.length;
      }
    });

    return best;
  }

  function setArrow($title, direction) {
    $title.find(".according-menu").html('<i class="fa-solid fa-angle-' + direction + '"></i>');
  }

  function highlight(force) {
    var $nav = $(".sidebar-wrapper nav");
    // The server marks a group and its child; the child comes last.
    var link = linkForUrl($nav) || $nav.find("a[data-zo-active]").last()[0];

    // Unchanged (a poll, a page turn): leave any group the user opened alone.
    if (!link || (!force && link === window.zoSidebarLink)) {
      return;
    }

    window.zoSidebarLink = link;

    var $link = $(link);
    var $submenu = $link.hasClass("sidebar-title") ? $link.next(".sidebar-submenu") : $link.closest(".sidebar-submenu");
    var $title = $link.hasClass("sidebar-title") ? $link : $submenu.prev(".sidebar-title");

    $nav.find("a, li").removeClass("active");
    $nav.find(".sidebar-submenu").not($submenu).css("display", "none");
    setArrow($nav.find(".sidebar-title"), "right");

    $link.add($title).addClass("active");

    if ($submenu.length) {
      $submenu.css("display", "block");
      setArrow($title, "down");
    }
  }

  highlight(true);

  // This file runs again on each wire:navigate visit; listen only once.
  if (window.zoSidebarHighlight) {
    window.zoSidebarHighlight = highlight;

    return;
  }

  window.zoSidebarHighlight = highlight;

  function lookAgain() {
    window.setTimeout(function () {
      window.zoSidebarHighlight(false);
    }, 0);
  }

  function watchUpdates() {
    window.Livewire.hook("commit", function (context) {
      context.succeed(lookAgain);
    });
  }

  if (window.Livewire) {
    watchUpdates();
  } else {
    document.addEventListener("livewire:init", watchUpdates, { once: true });
  }

  document.addEventListener("livewire:navigated", lookAgain);
  window.addEventListener("popstate", lookAgain);
})(jQuery);
