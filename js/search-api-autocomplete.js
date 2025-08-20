/**
 * @file
 * Expands the behaviour of the search api autocompletion.
 */

(function ($, Drupal, drupalSettings) {

  'use strict';

  // As a safety precaution, bail if the Drupal Core autocomplete framework is
  // not present.
  if (!Drupal.autocomplete) {
    return;
  }

  /**
   * Append autocomplete suggestions to their search block.
   * @type {{attach: Drupal.behaviors.InvSearchApiAutocomplete.attach}}
   */
  Drupal.behaviors.InvSearchApiAutocomplete = {
    attach: function (context, settings) {
      var viewSearchAutocompleteInput = $('#edit-search-fulltext', context);

      if (0 === viewSearchAutocompleteInput.length) {
        viewSearchAutocompleteInput = $('#edit-search-fulltext--2', context);
      }

      // Append autocomplete suggestions to their search block
      viewSearchAutocompleteInput.autocomplete("option", "appendTo", "#block-exposedformsearchpage");

      // set suggestions div position
      viewSearchAutocompleteInput.autocomplete("option", "position", {
        "my": "center top",
        "at": "center bottom",
        "collision": "flip"
      });

      var uiAutocomplete = viewSearchAutocompleteInput.data('ui-autocomplete');
      if (!uiAutocomplete) {
        return;
      }


      // Override the "select" callback of the Search api autocomplete.
      var oldSelect = uiAutocomplete.options.select;
      uiAutocomplete.options.select = function (event, ui) {
        // if this is the list title do not redirect
        if (ui.item.id && 'title' === ui.item.id) {
          event.preventDefault();
          return false;
        }

        // If this is a URL suggestion, instead of autocompleting we
        // redirect the user to that URL.
        if (ui.item.url) {
          location.href = ui.item.url;
          return false;
        }
        var ret = oldSelect.apply(this, arguments);

        // If auto-submit is enabled, submit the form.
        if (Drupal.SearchApiAutocomplete['auto_submit'] && Drupal.SearchApiAutocomplete['selector']) {
          $(Drupal.SearchApiAutocomplete['selector'], this.form).trigger('click');
        }

        return ret;
      };


      $('.form-item-search-fulltext .ui-autocomplete-input', context).on("autocompleteresponse", function (event, ui) {
        // if there are some results add list title and view all results link
        if (ui.content.length > 0) {
          var addTitle = true;

          // check if title is already set
          $.each(ui.content, function (index, value) {
            if (value.id && ('title' === value.id || 'view-all-url' === value.id)) {
              addTitle = false;
            }
          });
          if (addTitle) {
            var searchQuery = '';
            $('.form-item-search-fulltext .ui-autocomplete-input', context).each(function (ind, obj) {
              if ($(obj).is(":visible")) {
                searchQuery = $(obj).val();
              }
            });

            var searchPageUrl = '/search';
            if (searchQuery) {
              searchPageUrl += '?search_fulltext=' + searchQuery;
            }
            ui.content.unshift({
              label: '<label class="list-title">' + Drupal.t('Suggested searches') + ':</label>',
              id: 'title',
            });
            ui.content.push({
              label: '<label class="all-results-link">' + Drupal.t('View all results') + '</label>',
              id: 'view-all-url',
              url: searchPageUrl,
            });
          }
        }
      });
    }
  };

})(jQuery, Drupal, drupalSettings);
