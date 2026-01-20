/**
 * @file
 * Like and dislike icons behavior.
 */
(function ($, Drupal) {

  'use strict';

  window.likeAndDislikeService = window.likeAndDislikeService || (function () {
    function likeAndDislikeService() { }
    likeAndDislikeService.vote = function (entity_id, entity_type, tag) {
      $.ajax({
        type: "POST",
        url: drupalSettings.path.baseUrl + 'like_and_dislike/' + entity_type + '/' + tag + '/' + entity_id,
        success: function (response) {

          ['like'].forEach(function (iconType) {
            var selector = '#' + iconType + '-container-' + entity_type + '-' + entity_id;
            var $aTag = $(selector + ' a');

            if ($aTag.length === 0) return;

            // Update voted class
            response.operation[iconType]
              ? $aTag.addClass('voted')
              : $aTag.removeClass('voted');

            // Update count
            $(selector + ' .count').text(response[iconType + 's']);

            // Update Bootstrap Icon
            if ($aTag.hasClass('voted')) {
              $aTag.html('<i class="bi bi-hand-thumbs-up-fill"></i>');
            } else {
              $aTag.html('<i class="bi bi-hand-thumbs-up"></i>');
            }
          });

          // message Drupal…
        }

      });
    };
    return likeAndDislikeService;
  })();

})(jQuery, Drupal);
