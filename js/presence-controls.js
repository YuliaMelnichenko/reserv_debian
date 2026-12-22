(function() {
  'use strict';

  var feedbackTimer;

  function showFeedback(button, message) {
    document.querySelectorAll('.phone_tooltip').forEach(function(tooltip) {
      tooltip.style.display = 'none';
    });
    var feedback = document.getElementById('presence_copy_feedback');

    if (!feedback) {
      feedback = document.createElement('div');
      feedback.id = 'presence_copy_feedback';
      feedback.className = 'presence-copy-feedback';
      feedback.setAttribute('role', 'status');
      feedback.setAttribute('aria-live', 'polite');
      document.body.appendChild(feedback);
    }

    window.clearTimeout(feedbackTimer);
    feedback.textContent = message;
    feedback.hidden = false;
    var rect = button.getBoundingClientRect();
    feedback.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - feedback.offsetWidth - 8)) + 'px';
    feedback.style.top = (rect.top >= feedback.offsetHeight + 8
      ? rect.top - feedback.offsetHeight - 6
      : rect.bottom + 6) + 'px';
    feedbackTimer = window.setTimeout(function() {
      feedback.hidden = true;
    }, 2200);
  }

  function copyWithoutClipboardApi(email) {
    var input = document.createElement('textarea');
    var previousFocus = document.activeElement;
    input.value = email;
    input.readOnly = true;
    input.style.position = 'fixed';
    input.style.left = '-9999px';
    document.body.appendChild(input);

    try {
      input.select();
      return document.execCommand('copy');
    } catch (error) {
      return false;
    } finally {
      input.remove();
      if (previousFocus && typeof previousFocus.focus === 'function') {
        previousFocus.focus({ preventScroll: true });
      }
    }
  }

  function copyEmail(button) {
    var email = (button.getAttribute('data-copy-email') || '').trim();

    if (!email) {
      return;
    }

    function copied() {
      showFeedback(button, 'Эл. почта скопирована в буфер');
    }

    function fallback() {
      if (copyWithoutClipboardApi(email)) {
        copied();
      } else {
        showFeedback(button, 'Не удалось скопировать эл. почту');
      }
    }

    if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      navigator.clipboard.writeText(email).then(copied, fallback);
    } else {
      fallback();
    }
  }

  function initializePresenceControls() {
    var panel = document.getElementById('presence_panel');
    var toggle = document.getElementById('presence_toggle');

    if (!panel || !toggle) {
      return;
    }

    function setCollapsed(collapsed) {
      panel.classList.toggle('is-collapsed', collapsed);
      toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      var label = collapsed ? 'Показать присутствие сотрудников' : 'Скрыть присутствие сотрудников';
      toggle.title = label;
      toggle.setAttribute('aria-label', label);
      toggle.querySelector('img').src = collapsed ? 'img/presence-show.svg' : 'img/presence-hide.svg';
    }

    try {
      setCollapsed(window.localStorage.getItem('tori.presence.collapsed') === '1');
    } catch (error) {
      setCollapsed(false);
    }

    toggle.addEventListener('click', function() {
      var collapsed = !panel.classList.contains('is-collapsed');
      setCollapsed(collapsed);
      try {
        window.localStorage.setItem('tori.presence.collapsed', collapsed ? '1' : '0');
      } catch (error) {
        // The current page still supports collapsing when browser storage is unavailable.
      }
    });

    panel.addEventListener('click', function(event) {
      var button = event.target.closest('.presence-employee-name[data-copy-email]');
      if (button && panel.contains(button)) {
        copyEmail(button);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', initializePresenceControls);
})();
