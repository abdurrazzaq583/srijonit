/* TuitionSheba - public app logic (Laravel-backed) */
(function () {
  'use strict';

  const DATA = window.APP_DATA || {};
  const CSRF = DATA.csrf || '';
  const AUTHENTICATED = !!DATA.authenticated;
  const LOGIN_URL = DATA.loginUrl || '/login';
  const T = DATA.translations || {};

  function t(key, params) {
    let str = (T[key] != null) ? T[key] : key;
    if (params) {
      Object.keys(params).forEach((k) => {
        str = String(str).replace(new RegExp(':' + k, 'g'), params[k]);
      });
    }
    return str;
  }

  function requireAuth() {
    if (AUTHENTICATED) return true;
    window.location.href = LOGIN_URL;
    return false;
  }

  function promptLoginForMedia() {
    if (!AUTHENTICATED) window.location.href = LOGIN_URL;
  }

  let jobs = (DATA.jobs || []).slice();
  let tutors = (DATA.tutors || []).slice();
  const locations = DATA.locations || {};
  const URLs = DATA.urls || {};

  let credits = parseInt(DATA.credits || 0, 10);
  let freeApplies = parseInt(DATA.freeApplies || 0, 10);
  let applyCredits = parseInt(DATA.applyCredits || 0, 10);
  let applyRemaining = parseInt(DATA.applyRemaining || 0, 10);
  const applyFee = parseInt(DATA.applyFee || 10, 10);
  const unlockFee = parseInt(DATA.unlockFee || 15, 10);

  let appliedJobIds = (DATA.appliedIds || []).map(Number);

  let currentRole = 'tutor';
  let filterLocationState = { city: null, thana: null };
  let tempSelectedCityForModal = null;
  let activeJobForUnlock = null;
  const videoRegistry = {};

  const el = (id) => document.getElementById(id);

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(body || {})
    }).then(async (res) => {
      if (res.status === 401) {
        window.location.href = LOGIN_URL;
        return { status: 401, data: {} };
      }
      const data = await res.json().catch(() => ({}));
      return { status: res.status, data };
    });
  }

  function refreshIcons() {
    if (window.lucide) window.lucide.createIcons();
  }

  function isUnlocked(job) {
    return !!job.unlocked;
  }

  function updateCreditDisplay() {
    if (el('creditBalanceDisplay')) el('creditBalanceDisplay').innerText = credits;
    if (el('unlockCurrentCoins')) el('unlockCurrentCoins').innerText = credits;
    if (el('payCoinBalance')) el('payCoinBalance').innerText = credits;
    if (el('applyBalanceDisplay')) el('applyBalanceDisplay').innerText = applyRemaining;
    if (el('payApplyBalance')) el('payApplyBalance').innerText = applyRemaining;
  }

  function switchRole(role) {
    currentRole = role;
    const tutorBtn = el('roleTutorBtn');
    const parentBtn = el('roleParentBtn');
    const heroHeadline = el('heroHeadline');
    const heroActionText = el('heroActionText');
    const feedTitle = el('feedTitle');

    if (role === 'tutor') {
      tutorBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal transition-all shadow-sm bg-white text-brand-700';
      parentBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal text-slate-600 hover:text-slate-900 transition-all';
      heroHeadline.innerText = t('hero_headline_tutor');
      heroActionText.innerText = t('hero_action_tutor');
      feedTitle.innerText = t('feed_title_jobs');
    } else {
      parentBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal transition-all shadow-sm bg-white text-brand-700';
      tutorBtn.className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal text-slate-600 hover:text-slate-900 transition-all';
      heroHeadline.innerText = t('hero_headline_parent');
      heroActionText.innerText = t('hero_action_parent');
      feedTitle.innerText = t('feed_title_tutors');
    }
    applyFilters();
    refreshIcons();
  }

  function chooseRole(role) {
    try { localStorage.setItem('ts_role', role); } catch (e) {}
    switchRole(role);
    closeModal('roleWelcomeModal');
  }

  function initRoleWelcome() {
    let saved = null;
    try { saved = localStorage.getItem('ts_role'); } catch (e) {}
    if (saved === 'tutor' || saved === 'parent') {
      currentRole = saved;
      switchRole(saved);
      return;
    }
    const modal = el('roleWelcomeModal');
    if (modal) {
      modal.classList.remove('hidden');
      refreshIcons();
    }
  }

  function handleHeroAction() {
    if (currentRole === 'parent') {
      openPostModal();
    } else {
      alert(t('applications_count', { count: appliedJobIds.length }));
    }
  }

  /* ---------------- Location modal ---------------- */
  function openLocationModal() {
    tempSelectedCityForModal = null;
    renderLocationStep1Cities();
    el('locationModal').classList.remove('hidden');
    refreshIcons();
  }

  function renderLocationStep1Cities() {
    el('locModalTitle').innerText = t('loc_pick_city');
    el('locModalSubtitle').innerText = t('loc_pick_city_sub');
    el('locBreadcrumb').classList.add('hidden');

    const container = el('locationListContainer');
    container.innerHTML = '';

    Object.keys(locations).forEach((city) => {
      const row = document.createElement('button');
      row.className = 'w-full flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 transition border border-transparent hover:border-slate-200 text-left';
      row.onclick = () => renderLocationStep2Thanas(city);
      row.innerHTML = `
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center font-normal text-xs"><i data-lucide="map-pin" class="w-4 h-4"></i></div>
          <div>
            <span class="font-normal text-slate-800 text-xs sm:text-sm block">${esc(city)}</span>
            <span class="text-xs text-slate-400">${t('loc_areas', { count: locations[city].length })}</span>
          </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>`;
      container.appendChild(row);
    });
    refreshIcons();
  }

  function renderLocationStep2Thanas(city) {
    tempSelectedCityForModal = city;
    el('locModalTitle').innerText = t('loc_pick_thana', { city });
    el('locModalSubtitle').innerText = t('loc_pick_thana_sub');
    el('locBreadcrumb').classList.remove('hidden');
    el('activeCityBreadcrumb').innerText = city;

    const container = el('locationListContainer');
    container.innerHTML = '';

    const entireCityBtn = document.createElement('button');
    entireCityBtn.className = 'w-full p-2.5 mb-1 bg-brand-50 border border-brand-200 text-brand-800 font-normal rounded-xl text-xs text-left hover:bg-brand-100 transition';
    entireCityBtn.innerText = t('loc_entire_city', { city });
    entireCityBtn.onclick = () => confirmLocationSelection(city, null);
    container.appendChild(entireCityBtn);

    locations[city].forEach((thana) => {
      const row = document.createElement('button');
      row.className = 'w-full flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 transition border border-slate-100 text-left text-xs font-normal text-slate-700';
      row.onclick = () => confirmLocationSelection(city, thana);
      row.innerHTML = `<span>${esc(thana)}</span><i data-lucide="check" class="w-3.5 h-3.5 text-slate-300"></i>`;
      container.appendChild(row);
    });
    refreshIcons();
  }

  function goBackToCities() {
    renderLocationStep1Cities();
  }

  function confirmLocationSelection(city, thana) {
    filterLocationState.city = city;
    filterLocationState.thana = thana;
    const label = el('currentSelectedLocationLabel');
    label.innerText = thana ? `${city} > ${thana}` : t('loc_entire', { city });
    el('clearLocBtn').classList.remove('hidden');
    closeModal('locationModal');
    applyFilters();
  }

  function selectEverywhere() {
    clearLocationFilter();
    closeModal('locationModal');
  }

  function clearLocationFilter() {
    filterLocationState.city = null;
    filterLocationState.thana = null;
    el('currentSelectedLocationLabel').innerText = t('location_all');
    el('clearLocBtn').classList.add('hidden');
    applyFilters();
  }

  /* ---------------- Filters + render ---------------- */
  function applyFilters() {
    const search = (el('globalSearchInput').value || '').toLowerCase().trim();
    const medium = el('filterMedium').value;
    const gender = el('filterGender').value;

    if (currentRole === 'tutor') {
      const list = jobs.filter((job) => {
        const matchSearch = !search
          || (job.title || '').toLowerCase().includes(search)
          || (job.subjects || '').toLowerCase().includes(search);
        const matchMedium = medium === 'all' || job.medium === medium;

        let matchGender = true;
        const pg = job.preferredGender || '';
        if (gender === 'female') matchGender = pg.includes('মহিলা') || pg.includes('যেকোনো');
        if (gender === 'male') matchGender = pg.includes('পুরুষ') || pg.includes('যেকোনো');

        let matchLoc = true;
        if (filterLocationState.city) {
          matchLoc = filterLocationState.thana
            ? (job.city === filterLocationState.city && job.thana === filterLocationState.thana)
            : (job.city === filterLocationState.city);
        }
        return matchSearch && matchMedium && matchGender && matchLoc;
      });
      renderJobsFeed(list);
    } else {
      const list = tutors.filter((tut) => {
        const matchSearch = !search
          || (tut.name || '').toLowerCase().includes(search)
          || (tut.subjects || '').toLowerCase().includes(search);
        const matchMedium = medium === 'all' || (tut.mediumExperience || '').includes(medium);
        const matchGender = gender === 'all' || tut.gender === gender;

        let matchLoc = true;
        if (filterLocationState.city) {
          matchLoc = filterLocationState.thana
            ? (tut.city === filterLocationState.city && tut.thana === filterLocationState.thana)
            : (tut.city === filterLocationState.city);
        }
        return matchSearch && matchMedium && matchGender && matchLoc;
      });
      renderTutorsFeed(list);
    }
  }

  function renderJobsFeed(list) {
    const container = el('feedCardsContainer');
    const empty = el('emptyState');
    el('itemCountBadge').innerText = t('item_count', { count: list.length });
    container.innerHTML = '';

    if (list.length === 0) {
      empty.classList.remove('hidden');
      return;
    }
    empty.classList.add('hidden');

    list.forEach((job) => {
      const isApplied = appliedJobIds.includes(Number(job.id));
      const unlocked = isUnlocked(job);

      const card = document.createElement('div');
      card.className = 'bg-white rounded-2xl border border-slate-200/90 hover:border-brand-500/50 p-4 shadow-sm hover:shadow-md transition flex flex-col justify-between';
      card.innerHTML = `
        <div>
          <div class="flex items-start justify-between gap-2 mb-2">
            <span class="inline-flex items-center gap-1 text-brand-700 text-xs font-normal">
              <i data-lucide="map-pin" class="w-3 h-3 text-brand-500"></i> ${esc(job.city)} > ${esc(job.thana)}
            </span>
            <span class="text-xs text-slate-400 font-medium">${esc(job.datePosted)}</span>
          </div>
          <h3 class="font-normal text-slate-900 text-sm sm:text-base leading-snug mb-1">${esc(job.title)}</h3>
          <p class="text-sm text-slate-600 mb-2 font-medium"><strong>${t('subject')}:</strong> ${esc(job.subjects)}</p>
          <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mb-3 text-xs">
            <span class="font-normal text-slate-700">${esc(job.studentClass)}</span>
            <span class="text-slate-300">|</span>
            <span class="font-normal text-blue-700">${esc(job.medium)}</span>
            <span class="text-slate-300">|</span>
            <span class="font-normal text-amber-700">${esc(job.preferredGender)}</span>
          </div>
          <div class="mb-3 text-sm space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">${t('salary')}:</span><span class="font-normal text-brand-700">${esc(job.salary)}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">${t('location_label')}:</span><span class="font-normal text-slate-800">${esc(job.specificLocation)}</span></div>
          </div>
        </div>
        <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
          <button onclick="applyToJob('${job.id}')" ${isApplied ? 'disabled' : ''} class="flex-1 py-2 rounded-xl text-xs font-normal transition flex items-center justify-center gap-1 ${isApplied ? 'bg-slate-100 text-slate-400' : 'bg-brand-600 hover:bg-brand-700 text-white shadow-sm'}">
            <i data-lucide="send" class="w-3.5 h-3.5"></i> ${isApplied ? t('applied') : (applyRemaining > 0 ? t('apply') + ' (' + applyRemaining + ')' : t('buy_pack'))}
          </button>
          <button onclick="openUnlockModal('${job.id}')" title="${t('unlock_call')}" class="p-2 border border-slate-200 hover:bg-brand-50 text-brand-700 rounded-xl transition flex items-center gap-1 text-xs font-normal">
            <i data-lucide="phone-call" class="w-4 h-4"></i>
            <span class="hidden sm:inline">${unlocked ? t('view_number') : t('unlock_call')}</span>
          </button>
        </div>`;
      container.appendChild(card);
    });
    refreshIcons();
  }

  function renderTutorsFeed(list) {
    const container = el('feedCardsContainer');
    const empty = el('emptyState');
    el('itemCountBadge').innerText = t('item_count', { count: list.length });
    container.innerHTML = '';

    if (list.length === 0) {
      empty.classList.remove('hidden');
      return;
    }
    empty.classList.add('hidden');

    list.forEach((tut) => {
      const locked = tut.photoLocked && !tut.photo;
      const avatar = locked
        ? `<div onclick="promptLoginForMedia()" title="${t('login')}" class="relative w-14 h-14 rounded-2xl overflow-hidden border border-slate-200 cursor-pointer tap-effect shrink-0">
             <div class="absolute inset-0 bg-gradient-to-br from-slate-300 via-slate-400 to-slate-500 blur-[3px]"></div>
             <div class="absolute inset-0 flex items-center justify-center text-white/85">
               <i data-lucide="user" class="w-7 h-7"></i>
             </div>
           </div>`
        : (tut.photo
            ? `<img src="${esc(tut.photo)}" class="w-14 h-14 rounded-2xl object-cover border border-slate-200 shrink-0" alt="${esc(tut.name)}">`
            : `<div class="w-14 h-14 rounded-2xl bg-brand-50 border border-brand-100 flex items-center justify-center text-brand-500 shrink-0"><i data-lucide="user" class="w-6 h-6"></i></div>`);
      videoRegistry[tut.id] = { name: tut.name, url: tut.videoIntroUrl || '' };
      const videoBtn = tut.videoLocked
        ? `<div class="flex items-center gap-1.5 min-w-0">
             <button onclick="promptLoginForMedia()" title="${t('video_intro')}" class="w-7 h-7 bg-rose-600 hover:bg-rose-700 text-white rounded-full flex items-center justify-center transition shadow-sm shrink-0"><i data-lucide="play" class="w-3.5 h-3.5"></i></button>
             <span class="text-xs font-normal text-slate-700 truncate">${t('video_intro')}</span>
           </div>`
        : (tut.videoIntroUrl
            ? `<div class="flex items-center gap-1.5 min-w-0">
                 <button onclick="openVideoIntroById(${Number(tut.id)})" class="w-7 h-7 bg-rose-600 hover:bg-rose-700 text-white rounded-full flex items-center justify-center transition shadow-sm shrink-0"><i data-lucide="play" class="w-3.5 h-3.5"></i></button>
                 <span class="text-xs font-normal text-slate-700 truncate">${t('video_intro')}</span>
               </div>`
            : '');
      const card = document.createElement('div');
      card.className = 'bg-white rounded-2xl border border-slate-200/90 hover:border-brand-500/50 p-4 shadow-sm hover:shadow-md transition flex flex-col justify-between';
      card.innerHTML = `
        <div>
          <div class="flex items-start gap-3 mb-2">
            ${avatar}
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between">
                <h3 class="font-normal text-slate-900 text-sm sm:text-base truncate">${esc(tut.name)}</h3>
                <span class="text-amber-700 text-xs font-normal">★ ${esc(tut.rating)}</span>
              </div>
              <p class="text-sm text-brand-700 font-normal truncate">${esc(tut.university)}</p>
              <p class="text-xs text-slate-400 truncate">${esc(tut.city)} > ${esc(tut.thana)}</p>
            </div>
          </div>
          <div class="my-2 flex flex-wrap items-center gap-x-4 gap-y-2">
            <div class="flex items-center gap-1.5 min-w-0">
              <button onclick="handleVoiceIntroClick('${esc(tut.name)}', '${esc(tut.voiceIntroText)}')" class="w-7 h-7 bg-brand-600 hover:bg-brand-700 text-white rounded-full flex items-center justify-center transition shadow-sm shrink-0"><i data-lucide="play" class="w-3.5 h-3.5"></i></button>
              <span class="text-xs font-normal text-slate-700 truncate">${t('audio_intro')}</span>
            </div>
            ${videoBtn}
          </div>
          <div class="space-y-1 text-sm text-slate-600 mb-3">
            <p><strong>${t('subject')}:</strong> ${esc(tut.subjects)}</p>
            <p><strong>${t('class_label')}:</strong> ${esc(tut.classes)}</p>
            <p class="text-brand-700 font-normal">${t('expected_salary')}: ${esc(tut.expectedSalary)}</p>
          </div>
        </div>
        <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
          <button onclick="alert('${t('demo_invite', { name: esc(tut.name) })}')" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white font-normal py-2 rounded-xl text-xs transition">${t('demo_offer')}</button>
        </div>`;
      container.appendChild(card);
    });
    refreshIcons();
  }

  /* ---------------- Voice intro ---------------- */
  function handleVoiceIntroClick(name, speechText) {
    if (!AUTHENTICATED) {
      window.location.href = LOGIN_URL;
      return;
    }
    playVoiceIntro(name, speechText);
  }

  function playVoiceIntro(name, speechText) {
    if (!('speechSynthesis' in window)) {
      alert(t('no_speech'));
      return;
    }
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(speechText || '');
    utterance.lang = 'bn-BD';
    utterance.rate = 0.95;

    const toast = el('audioStatusToast');
    el('audioPlayingName').innerText = t('voice_playing', { name });
    toast.classList.remove('hidden');
    toast.classList.add('flex');
    utterance.onend = stopVoiceIntro;
    window.speechSynthesis.speak(utterance);
  }

  function stopVoiceIntro() {
    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    const toast = el('audioStatusToast');
    toast.classList.add('hidden');
    toast.classList.remove('flex');
  }

  /* ---------------- Video intro ---------------- */
  function openVideoIntroById(id) {
    if (!AUTHENTICATED) {
      window.location.href = LOGIN_URL;
      return;
    }
    const video = videoRegistry[id];
    if (!video || !video.url) {
      alert(t('video_missing'));
      return;
    }
    stopVoiceIntro();
    if (el('videoIntroTitle')) el('videoIntroTitle').innerText = t('video_title', { name: video.name });
    const player = el('videoIntroPlayer');
    if (!player) return;
    player.src = video.url;
    el('videoIntroModal').classList.remove('hidden');
    const p = player.play();
    if (p && p.catch) p.catch(() => {});
    refreshIcons();
  }

  function closeVideoIntro() {
    const player = el('videoIntroPlayer');
    if (player) {
      player.pause();
      player.removeAttribute('src');
      player.load();
    }
    closeModal('videoIntroModal');
  }

  /* ---------------- Apply / unlock ---------------- */
  function applyToJob(jobId) {
    if (!requireAuth()) return;
    if (applyRemaining <= 0) {
      openPaymentModal();
      alert(t('no_apply_left'));
      return;
    }
    post(`${URLs.apply}/${jobId}/apply`, {}).then(({ status, data }) => {
      if (status === 200 && data.ok) {
        freeApplies = data.freeApplies;
        applyCredits = data.applyCredits;
        applyRemaining = data.applyRemaining;
        appliedJobIds.push(Number(jobId));
        updateCreditDisplay();
        applyFilters();
        alert(t('apply_success'));
      } else {
        alert(data.error || t('apply_failed'));
        if (status === 422) openPaymentModal();
      }
    });
  }

  function openUnlockModal(jobId) {
    if (!requireAuth()) return;
    activeJobForUnlock = jobs.find((j) => Number(j.id) === Number(jobId));
    if (!activeJobForUnlock) return;

    const unlockedBox = el('unlockedPhoneBox');
    const lockBox = el('lockActionBox');
    el('unlockCurrentCoins').innerText = credits;

    if (isUnlocked(activeJobForUnlock)) {
      unlockedBox.classList.remove('hidden');
      lockBox.classList.add('hidden');
      el('revealedPhoneNumber').innerText = activeJobForUnlock.parentPhone;
      el('callDirectBtn').href = `tel:${activeJobForUnlock.parentPhone}`;
    } else {
      unlockedBox.classList.add('hidden');
      lockBox.classList.remove('hidden');
    }
    el('unlockContactModal').classList.remove('hidden');
    refreshIcons();
  }

  function confirmUnlockContact() {
    if (!activeJobForUnlock) return;
    const jobId = activeJobForUnlock.id;

    if (credits < unlockFee) {
      closeModal('unlockContactModal');
      openPaymentModal();
      alert(t('insufficient_unlock', { fee: unlockFee }));
      return;
    }

    post(`${URLs.unlock}/${jobId}/unlock`, {}).then(({ status, data }) => {
      if (status === 200 && data.ok) {
        credits = data.credits;
        activeJobForUnlock.unlocked = true;
        activeJobForUnlock.parentPhone = data.phone;
        updateCreditDisplay();

        el('unlockedPhoneBox').classList.remove('hidden');
        el('lockActionBox').classList.add('hidden');
        el('revealedPhoneNumber').innerText = data.phone;
        el('callDirectBtn').href = `tel:${data.phone}`;
        refreshIcons();
        applyFilters();
      } else {
        alert(data.error || t('unlock_failed'));
        if (status === 422) {
          closeModal('unlockContactModal');
          openPaymentModal();
        }
      }
    });
  }

  /* ---------------- Post tuition ---------------- */
  function openPostModal() {
    if (!requireAuth()) return;
    el('postModal').classList.remove('hidden');
    refreshIcons();
  }

  function updateFormThanaOptions() {
    const citySelect = el('postCity');
    if (citySelect.options.length === 0) {
      Object.keys(locations).forEach((city) => {
        const opt = document.createElement('option');
        opt.value = city;
        opt.innerText = city;
        citySelect.appendChild(opt);
      });
    }
    const city = citySelect.value;
    const thanaSelect = el('postThana');
    thanaSelect.innerHTML = '';
    (locations[city] || []).forEach((t) => {
      const opt = document.createElement('option');
      opt.value = t;
      opt.innerText = t;
      thanaSelect.appendChild(opt);
    });
  }

  function handlePostTuitionSubmit(e) {
    e.preventDefault();
    const payload = {
      student_class: el('postClass').value,
      medium: el('postMedium').value,
      subjects: el('postSubjects').value,
      city: el('postCity').value,
      thana: el('postThana').value,
      salary: el('postSalary').value,
      days: el('postDays').value,
      parent_phone: el('postPhone').value
    };

    post(URLs.postJob, payload).then(({ status, data }) => {
      if (status === 200 && data.ok) {
        data.job.datePosted = t('just_now');
        data.job.unlocked = false;
        jobs.unshift(data.job);
        closeModal('postModal');
        el('postTuitionForm').reset();
        updateFormThanaOptions();
        applyFilters();
        alert(t('posted_success'));
      } else {
        const msg = data && data.errors
          ? Object.values(data.errors).flat().join('\n')
          : (data.error || t('posted_failed'));
        alert(msg);
      }
    });
  }

  /* ---------------- Wallet / misc ---------------- */
  function openPaymentModal() {
    if (!requireAuth()) return;
    el('paymentModal').classList.remove('hidden');
  }

  function addCredits(coinsToAdd, price) {
    if (!requireAuth()) return;
    post(URLs.wallet, { coins: coinsToAdd, price: String(price) }).then(({ status, data }) => {
      if (status === 200 && data.ok) {
        credits = data.credits;
        updateCreditDisplay();
        closeModal('paymentModal');
        alert(t('recharge_thanks', { price, coins: coinsToAdd }));
      } else {
        alert(t('recharge_failed'));
      }
    });
  }

  function buyApplyPack(count, price) {
    if (!requireAuth()) return;
    post(URLs.buyApply, { count: count, price: String(price) }).then(({ status, data }) => {
      if (status === 200 && data.ok) {
        freeApplies = data.freeApplies;
        applyCredits = data.applyCredits;
        applyRemaining = data.applyRemaining;
        updateCreditDisplay();
        applyFilters();
        closeModal('paymentModal');
        alert(t('apply_pack_thanks', { count: count, price: price }));
      } else {
        alert(t('apply_pack_failed'));
      }
    });
  }

  function toggleNotificationsModal() {
    el('notificationsModal').classList.remove('hidden');
  }

  function toggleUserMenu() {
    const menu = el('userMenu');
    if (menu) menu.classList.toggle('hidden');
  }

  function resetFeedFilters() {
    el('globalSearchInput').value = '';
    el('filterMedium').value = 'all';
    el('filterGender').value = 'all';
    clearLocationFilter();
  }

  function closeModal(id) {
    el(id).classList.add('hidden');
  }

  /* ---------------- Init ---------------- */
  window.switchRole = switchRole;
  window.handleHeroAction = handleHeroAction;
  window.openLocationModal = openLocationModal;
  window.renderLocationStep1Cities = renderLocationStep1Cities;
  window.renderLocationStep2Thanas = renderLocationStep2Thanas;
  window.goBackToCities = goBackToCities;
  window.confirmLocationSelection = confirmLocationSelection;
  window.selectEverywhere = selectEverywhere;
  window.clearLocationFilter = clearLocationFilter;
  window.applyFilters = applyFilters;
  window.playVoiceIntro = playVoiceIntro;
  window.handleVoiceIntroClick = handleVoiceIntroClick;
  window.stopVoiceIntro = stopVoiceIntro;
  window.applyToJob = applyToJob;
  window.openUnlockModal = openUnlockModal;
  window.confirmUnlockContact = confirmUnlockContact;
  window.openPostModal = openPostModal;
  window.updateFormThanaOptions = updateFormThanaOptions;
  window.handlePostTuitionSubmit = handlePostTuitionSubmit;
  window.openPaymentModal = openPaymentModal;
  window.addCredits = addCredits;
  window.buyApplyPack = buyApplyPack;
  window.toggleNotificationsModal = toggleNotificationsModal;
  window.toggleUserMenu = toggleUserMenu;
  window.promptLoginForMedia = promptLoginForMedia;
  window.openVideoIntroById = openVideoIntroById;
  window.closeVideoIntro = closeVideoIntro;
  window.resetFeedFilters = resetFeedFilters;
  window.closeModal = closeModal;
  window.chooseRole = chooseRole;

  document.addEventListener('DOMContentLoaded', function () {
    updateCreditDisplay();
    updateFormThanaOptions();
    applyFilters();
    refreshIcons();
    initRoleWelcome();

    document.addEventListener('click', function (e) {
      const menu = el('userMenu');
      if (!menu || menu.classList.contains('hidden')) return;
      if (!e.target.closest('#userMenu') && !e.target.closest('[onclick="toggleUserMenu()"]')) {
        menu.classList.add('hidden');
      }
    });

    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js').catch(() => {});
    }
  });
})();
