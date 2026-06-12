/*  UniBooks Midrand  -  front-end behaviour
 *  Small jQuery enhancements layered on top of normal HTML forms.
 *
 *  1) Password confirmation match check on the register / profile forms.
 *  2) Auto-uppercase the course code field so listings stay tidy.
 *  3) Show / hide password toggle for the login page.
 */
$(function () {
  'use strict';

  // ---- 1. Password confirmation match ----
  // If a form has both a "password" and a "confirm" input, show a friendly
  // message and block submission when they don't match.
  $('form').each(function () {
    var $form    = $(this);
    var $pwd     = $form.find('input[name="password"]');
    var $confirm = $form.find('input[name="confirm"]');
    if (!$pwd.length || !$confirm.length) { return; }

    var $msg = $('<div class="form-text text-danger small d-none">'
               + 'Passwords do not match.</div>').insertAfter($confirm);

    function check() {
      if ($confirm.val().length === 0) { $msg.addClass('d-none'); return true; }
      var ok = $pwd.val() === $confirm.val();
      $msg.toggleClass('d-none', ok);
      return ok;
    }
    $pwd.on('input', check);
    $confirm.on('input', check);
    $form.on('submit', function (e) {
      if (!check()) { e.preventDefault(); $confirm.focus(); }
    });
  });

  // ---- 2. Course code uppercase ---
  $('input[name="course_code"]').on('input', function () {
    var pos = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(pos, pos);
  });

  // ---- 3. Show / hide password toggle ----
  $('input[type="password"]').each(function () {
    var $input = $(this);
    var $btn = $('<button type="button" class="btn btn-sm btn-outline-secondary mt-1">'
               + 'Show</button>');
    $input.after($btn);
    $btn.on('click', function () {
      var isPwd = $input.attr('type') === 'password';
      $input.attr('type', isPwd ? 'text' : 'password');
      $btn.text(isPwd ? 'Hide' : 'Show');
    });
  });
});
