/**
 * Atlas Learning Academy — Consent-Aware Analytics & Interactive Enhancements
 */
(function () {
  'use strict';

  var CONSENT_KEY = 'atlas_cookie_consent_v1';
  var analyticsLoaded = false;

  function getConfig() {
    return window.ATLAS_ANALYTICS || { enabled: false, ga4Id: '', gtmId: '' };
  }

  function getConsent() {
    try {
      return localStorage.getItem(CONSENT_KEY);
    } catch (e) {
      return null;
    }
  }

  function setConsent(value) {
    try {
      localStorage.setItem(CONSENT_KEY, value);
    } catch (e) {
      // Ignore storage errors in restricted browsing modes
    }
  }

  function loadAnalyticsScripts() {
    if (analyticsLoaded) return;
    var cfg = getConfig();
    if (!cfg.enabled) return;
    if (!cfg.ga4Id && !cfg.gtmId) return;

    analyticsLoaded = true;
    window.dataLayer = window.dataLayer || [];

    if (cfg.gtmId) {
      window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      var gtmScript = document.createElement('script');
      gtmScript.async = true;
      gtmScript.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(cfg.gtmId);
      document.head.appendChild(gtmScript);
    }

    if (cfg.ga4Id) {
      window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
      window.gtag('js', new Date());
      window.gtag('config', cfg.ga4Id, { anonymize_ip: true });
      var gaScript = document.createElement('script');
      gaScript.async = true;
      gaScript.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4Id);
      document.head.appendChild(gaScript);
    }

    // Track initial page view once consented
    atlasTrack('page_view', {
      page_title: document.title,
      page_location: window.location.href,
      page_path: window.location.pathname
    });

    // Fire any queued page-specific view event (e.g. course_detail_view)
    if (window.ATLAS_PAGE_EVENT && window.ATLAS_PAGE_EVENT.name) {
      atlasTrack(window.ATLAS_PAGE_EVENT.name, window.ATLAS_PAGE_EVENT.params || {});
    }
  }

  function atlasTrack(eventName, params) {
    if (getConsent() !== 'granted') return;
    var cfg = getConfig();
    if (!cfg.enabled) return;

    var payload = Object.assign({}, params || {}, { event: eventName });
    if (window.dataLayer && Array.isArray(window.dataLayer)) {
      window.dataLayer.push(payload);
    }
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, params || {});
    }
  }

  window.atlasTrack = atlasTrack;

  function initCookieBanner() {
    var banner = document.getElementById('atlas-cookie-banner');
    var acceptBtn = document.getElementById('atlas-cookie-accept');
    var declineBtn = document.getElementById('atlas-cookie-decline');
    var reopenBtn = document.getElementById('atlas-cookie-preferences');

    var stored = getConsent();
    if (stored === 'granted') {
      loadAnalyticsScripts();
    } else if (!stored && banner) {
      banner.hidden = false;
    }

    if (acceptBtn) {
      acceptBtn.addEventListener('click', function () {
        setConsent('granted');
        if (banner) banner.hidden = true;
        loadAnalyticsScripts();
      });
    }

    if (declineBtn) {
      declineBtn.addEventListener('click', function () {
        setConsent('denied');
        if (banner) banner.hidden = true;
      });
    }

    if (reopenBtn && banner) {
      reopenBtn.addEventListener('click', function () {
        banner.hidden = false;
        banner.focus();
      });
    }
  }

  function initTrackedInteractions() {
    document.querySelectorAll('[data-track-cta]').forEach(function (el) {
      el.addEventListener('click', function () {
        atlasTrack('cta_click', {
          cta_label: el.getAttribute('data-track-cta') || el.textContent.trim(),
          cta_destination: el.getAttribute('href') || ''
        });
      });
    });

    document.querySelectorAll('[data-track-search]').forEach(function (form) {
      form.addEventListener('submit', function () {
        var input = form.querySelector('input[type="search"], input[name="q"]');
        atlasTrack('search_interaction', {
          search_term: input ? input.value.trim() : '',
          search_scope: form.getAttribute('data-track-search') || 'site'
        });
      });
    });

    document.querySelectorAll('[data-track-resource]').forEach(function (el) {
      el.addEventListener('click', function () {
        atlasTrack('resource_engagement', {
          resource_title: el.getAttribute('data-track-resource') || '',
          engagement_type: el.getAttribute('data-track-type') || 'view'
        });
      });
    });
  }

  function initEnquiryForms() {
    document.querySelectorAll('[data-atlas-enquiry-form]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();

        var statusEl = form.querySelector('[data-form-status]');
        var submitBtn = form.querySelector('button[type="submit"]');
        var originalLabel = submitBtn ? submitBtn.textContent : '';

        // Clear previous errors
        form.querySelectorAll('[data-error-for]').forEach(function (err) {
          err.textContent = '';
          err.hidden = true;
        });

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = 'Submitting…';
        }

        var formData = new FormData(form);
        fetch(form.action, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        })
          .then(function (res) {
            return res.json().then(function (data) {
              return { status: res.status, data: data };
            });
          })
          .then(function (result) {
            if (result.status >= 200 && result.status < 300 && result.data.success) {
              if (statusEl) {
                statusEl.className = 'alert alert-success';
                statusEl.textContent = result.data.message;
                statusEl.hidden = false;
              }
              var enquiryType = formData.get('enquiryType') || 'general';
              var eventName = enquiryType === 'programme' ? 'course_enquiry_submit' : 'contact_submit';
              atlasTrack(eventName, {
                enquiry_type: enquiryType,
                course_slug: formData.get('courseSlug') || ''
              });
              form.reset();
            } else {
              if (statusEl) {
                statusEl.className = 'alert alert-error';
                statusEl.textContent = result.data.message || 'Please check the form and try again.';
                statusEl.hidden = false;
              }
              if (result.data.errors) {
                Object.keys(result.data.errors).forEach(function (key) {
                  var errEl = form.querySelector('[data-error-for="' + key + '"]');
                  if (errEl) {
                    errEl.textContent = result.data.errors[key];
                    errEl.hidden = false;
                  }
                });
              }
            }
          })
          .catch(function () {
            if (statusEl) {
              statusEl.className = 'alert alert-error';
              statusEl.textContent = 'A network error occurred. Please try again.';
              statusEl.hidden = false;
            }
          })
          .finally(function () {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = originalLabel;
            }
          });
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initCookieBanner();
    initTrackedInteractions();
    initEnquiryForms();
  });
})();
