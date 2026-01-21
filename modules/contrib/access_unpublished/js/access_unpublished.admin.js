/**
 * @file
 * Provides admin utilities.
 */

(function ($, Drupal, once) {
  Drupal.behaviors.accessUnpublishedClipboardCopy = {
    attach(context) {
      $(
        once(
          'accessUnpublishedClipboardCopy',
          '*[data-unpublished-access-url]',
          context,
        ),
      ).on('click', function (event) {
        /* Copy url to clipboard */
        const url = this.getAttribute('data-unpublished-access-url');
        // Create a fake element and position outside viewport.
        const fakeElem = document.createElement('textarea');
        fakeElem.value = url;
        fakeElem.style.position = 'absolute';
        fakeElem.style.top = '-9999px';
        document.body.appendChild(fakeElem);

        fakeElem.select();
        document.execCommand('copy');
        document.body.removeChild(fakeElem);

        event.preventDefault();
        event.stopPropagation();
      });
    },
  };
})(jQuery, Drupal, once);
