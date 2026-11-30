(() => {
  'use strict';

  const stateLabel = {
    future: 'jeszcze zamknięte',
    today: 'dzisiejsze okienko',
    past: 'dzień minął',
  };

  async function loadCalendar(endpoint, day, signal) {
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      cache: 'no-store',
      body: JSON.stringify(day ? { day } : {}),
      signal,
    });
    if (!response.ok) {
      throw new Error('Nie udało się pobrać kalendarza.');
    }
    return response.json();
  }

  function mount(root) {
    const select = (selector) => root.querySelector(selector);
    const doors = Array.from(root.querySelectorAll('[data-day]'));
    const dialog = select('dialog');
    const status = select('[data-cal-status]');
    const retry = select('[data-cal-retry]');
    const title = select('[data-dialog-title]');
    const body = select('[data-dialog-body]');
    const coupon = select('[data-dialog-coupon]');
    const code = select('[data-coupon-code]');
    const feedback = select('[data-feedback]');
    const shop = select('[data-dialog-link]');
    let chosenDay = 0;
    let currentRequest;
    let refreshTimer;

    const read = root.dataset.endpoint
      ? (day, signal) => loadCalendar(root.dataset.endpoint, day, signal)
      : window.ccAdventPreview;

    function paintBoard({ states, year, phase }) {
      doors.forEach((door) => {
        const day = door.dataset.day;
        const state = states[day];
        door.dataset.state = state;
        door.setAttribute('aria-label', day + ' grudnia, ' + stateLabel[state]);
        if (state === 'today') {
          door.setAttribute('aria-current', 'date');
        } else {
          door.removeAttribute('aria-current');
        }
      });
      select('[data-cal-year]').textContent = year;
      status.textContent = {
        before: 'Start 1 grudnia',
        during: 'Okienko na dziś jest podświetlone',
        after: 'Kalendarz zakończony',
      }[phase];
    }

    function showMessage(heading, message) {
      title.textContent = heading;
      body.textContent = message;
      coupon.hidden = true;
      code.textContent = '';
      shop.hidden = true;
      shop.removeAttribute('href');
      feedback.textContent = '';
    }

    function paintOffer(day, data) {
      if (data.states[day] === 'future') {
        showMessage('Jeszcze zamknięte', 'To okienko otworzy się ' + day + ' grudnia o północy.');
        return;
      }
      if (data.states[day] === 'past') {
        showMessage('To okienko już wygasło', 'Każda niespodzianka jest dostępna przez jeden dzień.');
        return;
      }
      if (!data.offer) {
        showMessage('Dziś bez niespodzianki', 'Wybierz kolejne okienko w dniu jego otwarcia.');
        return;
      }

      const offer = data.offer;
      showMessage(offer.title, offer.body);
      if (offer.code) {
        code.textContent = offer.code;
        coupon.hidden = false;
      }
      if (offer.url) {
        const target = new URL(offer.url, document.baseURI);
        if (target.protocol === 'https:' || target.protocol === 'http:') {
          shop.href = target.href;
          shop.hidden = false;
        }
      }
    }

    async function refresh() {
      const day = chosenDay;
      clearTimeout(refreshTimer);
      if (currentRequest) {
        currentRequest.abort();
      }
      const request = new AbortController();
      currentRequest = request;
      const deadline = setTimeout(() => request.abort(), 12000);
      retry.hidden = true;
      if (day && dialog.open) {
        showMessage('Sprawdzamy okienko…', '');
      }
      try {
        const data = await read(day, request.signal);
        if (request !== currentRequest) {
          return;
        }
        paintBoard(data);
        if (day && day === chosenDay && dialog.open) {
          paintOffer(day, data);
        }
        if (data.secondsLeft > 0) {
          refreshTimer = setTimeout(refresh, data.secondsLeft * 1000 + 125);
        }
      } catch (error) {
        if (request !== currentRequest) {
          return;
        }
        status.textContent = 'Nie udało się odświeżyć kalendarza.';
        retry.hidden = false;
        if (day && day === chosenDay && dialog.open) {
          showMessage('Okienko jest chwilowo niedostępne', 'Zamknij okienko i spróbuj jeszcze raz.');
        }
      } finally {
        clearTimeout(deadline);
      }
    }

    doors.forEach((door) => {
      door.addEventListener('click', () => {
        chosenDay = Number(door.dataset.day);
        select('[data-dialog-date]').textContent = chosenDay + ' grudnia';
        showMessage('Sprawdzamy okienko…', '');
        dialog.showModal();
        refresh();
      });
    });

    dialog.addEventListener('close', () => {
      chosenDay = 0;
      showMessage('', '');
    });

    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) {
          dialog.close();
        }
      }
    });

    select('[data-copy]').addEventListener('click', async () => {
      const value = code.textContent;
      try {
        await navigator.clipboard.writeText(value);
        if (dialog.open && code.textContent === value) {
          feedback.textContent = 'Kod skopiowany. Wklej go w koszyku.';
        }
      } catch (error) {
        if (dialog.open && code.textContent === value) {
          const range = document.createRange();
          range.selectNodeContents(code);
          const selection = window.getSelection();
          selection.removeAllRanges();
          selection.addRange(range);
          feedback.textContent = 'Kod zaznaczony. Skopiuj go ręcznie.';
        }
      }
    });

    retry.addEventListener('click', refresh);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) {
        refresh();
      }
    });
    window.addEventListener('pageshow', (event) => {
      if (event.persisted) {
        refresh();
      }
    });
    root.addEventListener('cc-advent-preview-change', refresh);
    refresh();
  }

  document.querySelectorAll('[data-cc-advent]').forEach(mount);
})();
