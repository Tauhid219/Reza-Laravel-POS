/*
 * Lets page scripts use Bootstrap 5's `bootstrap.Modal` API and data-bs-*
 * attributes on top of the theme's Bootstrap 4.0 (jQuery) plugins.
 */
(function ($) {
  class Modal {
    constructor(element) {
      this.$el = $(element);
      this.$el.modal({ show: false, backdrop: this.$el.attr('data-bs-backdrop') === 'static' ? 'static' : true });
    }
    show() { this.$el.modal('show'); }
    hide() { this.$el.modal('hide'); }
    static getInstance(element) { return new Modal(element); }
    static getOrCreateInstance(element) { return new Modal(element); }
  }
  window.bootstrap = { Modal: Modal };

  $(document)
    .on('click', '[data-bs-toggle="modal"]', function () {
      const target = $(this).attr('data-bs-target') || $(this).attr('href');
      if (target) { new Modal(target).show(); }
    })
    .on('click', '[data-bs-dismiss="modal"]', function () { $(this).closest('.modal').modal('hide'); })
    .on('click', '[data-bs-toggle="dropdown"]', function () { $(this).dropdown('toggle'); })
    .on('click', '[data-bs-toggle="collapse"]', function () {
      const target = $(this).attr('data-bs-target') || $(this).attr('href');
      if (target) { $(target).collapse('toggle'); }
    })
    .on('click', '[data-bs-dismiss="alert"], .alert .btn-close', function () { $(this).closest('.alert').remove(); });
})(jQuery);
