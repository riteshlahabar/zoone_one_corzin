/*
 * Restores the server-decided sidebar state on screens with no menu link of
 * their own — an edit or detail page such as /seller/items/{id}/edit.
 *
 * Cuba's sidebar-menu.js strips every .active class, hides every submenu and
 * re-opens only a link whose href equals the current path exactly. That works
 * for list screens but leaves an edit or detail page with its menu collapsed.
 * The Blade partial marks the server's choice with data-zo-active (route
 * patterns from SellerMenu / AdminMenu); this re-applies it when Cuba found no
 * exact match. Loaded straight after sidebar-menu.js, so it also re-runs on
 * every wire:navigate visit together with it.
 */
(function ($) {
  var $nav = $(".sidebar-wrapper nav");

  if (!$nav.length || $nav.find("a.active").length) {
    return;
  }

  $nav.find("a[data-zo-active]").each(function () {
    var $link = $(this).addClass("active");

    if ($link.hasClass("sidebar-title")) {
      $link.next(".sidebar-submenu").css("display", "block");
      $link.find(".according-menu").replaceWith(
        '<div class="according-menu"><i class="fa-solid fa-angle-down"></i></div>'
      );
    }
  });
})(jQuery);
