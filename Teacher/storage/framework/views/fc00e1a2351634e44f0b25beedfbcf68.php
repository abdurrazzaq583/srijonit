<?php $__env->startSection('content'); ?>
  <!-- Header -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-sm">
    <div class="max-w-5xl mx-auto px-4 py-2.5 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 cursor-pointer" onclick="resetFeedFilters()">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-700 to-brand-500 flex items-center justify-center text-white shadow-md shadow-brand-500/20">
          <i data-lucide="graduation-cap" class="w-6 h-6"></i>
        </div>
        <div>
          <div class="flex items-center gap-1.5">
            <span class="font-normal text-lg md:text-xl text-slate-900 tracking-tight leading-none"><?php echo e(__('app.brand.first')); ?><span class="text-brand-600"><?php echo e(__('app.brand.second')); ?></span></span>
            <span class="text-xs text-brand-700 font-normal">BD</span>
          </div>
          <p class="text-xs text-slate-500 leading-none mt-0.5 font-medium"><?php echo e(__('app.ui.tagline_short')); ?></p>
        </div>
      </div>

      <div class="hidden sm:flex items-center bg-slate-100 p-1 rounded-full border border-slate-200/80 shadow-inner">
        <button id="roleTutorBtn" onclick="switchRole('tutor')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal transition-all shadow-sm bg-white text-brand-700">
          <i data-lucide="briefcase" class="w-3.5 h-3.5"></i>
          <span><?php echo e(__('app.ui.tutor_mode')); ?></span>
        </button>
        <button id="roleParentBtn" onclick="switchRole('parent')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-normal text-slate-600 hover:text-slate-900 transition-all">
          <i data-lucide="users" class="w-3.5 h-3.5"></i>
          <span><?php echo e(__('app.ui.parent_mode')); ?></span>
        </button>
      </div>

      <div class="flex items-center gap-2">
        <?php echo $__env->make('partials.lang-switch', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php if(auth()->guard()->check()): ?>
          <?php if(auth()->user()->isSuperAdmin()): ?>
            <a href="/admin" title="<?php echo e(__('app.ui.admin_panel')); ?>" class="tap-effect hidden sm:flex items-center gap-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
              <i data-lucide="settings" class="w-4 h-4"></i>
              <span><?php echo e(__('app.ui.admin')); ?></span>
            </a>
          <?php endif; ?>

          <button onclick="openPaymentModal()" title="<?php echo e(__('app.ui.apply_balance_label')); ?>" class="tap-effect flex items-center gap-1.5 bg-brand-50 hover:bg-brand-100 border border-brand-200 text-brand-800 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
            <i data-lucide="send" class="w-4 h-4 text-brand-600"></i>
            <span id="applyBalanceDisplay"><?php echo e($applyRemaining); ?></span>
            <i data-lucide="plus-circle" class="w-3 h-3 text-brand-500"></i>
          </button>

          <button onclick="openPaymentModal()" title="<?php echo e(__('app.ui.recharge_title')); ?>" class="tap-effect flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
            <i data-lucide="coins" class="w-4 h-4 text-amber-600"></i>
            <span id="creditBalanceDisplay"><?php echo e($credits); ?></span>
            <i data-lucide="plus-circle" class="w-3 h-3 text-amber-500"></i>
          </button>

          <button onclick="toggleNotificationsModal()" class="tap-effect relative p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition">
            <i data-lucide="bell" class="w-5 h-5"></i>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full animate-ping"></span>
          </button>

          <div class="relative">
            <button onclick="toggleUserMenu()" class="tap-effect flex items-center gap-1.5 pl-1 pr-2 py-1 rounded-xl hover:bg-slate-100 transition">
              <span class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-700 to-brand-500 text-white text-xs font-normal flex items-center justify-center"><?php echo e(mb_substr(auth()->user()->name, 0, 1)); ?></span>
              <span class="hidden md:block text-xs font-normal text-slate-700 max-w-[90px] truncate"><?php echo e(auth()->user()->name); ?></span>
              <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-500"></i>
            </button>
            <div id="userMenu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl border border-slate-200 shadow-xl p-2 z-50">
              <div class="px-3 py-2 border-b border-slate-100">
                <p class="text-sm font-normal text-slate-800 truncate"><?php echo e(auth()->user()->name); ?></p>
                <p class="text-xs text-slate-500 truncate"><?php echo e(auth()->user()->email); ?></p>
                <span class="mt-1 inline-block text-xs font-normal <?php echo e(auth()->user()->isSuperAdmin() ? 'text-rose-700' : 'text-brand-700'); ?>"><?php echo e(auth()->user()->roleLabel()); ?></span>
              </div>
              <a href="<?php echo e(route('dashboard')); ?>" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-50"><i data-lucide="layout-dashboard" class="w-4 h-4 text-slate-500"></i> <?php echo e(__('app.ui.dashboard')); ?></a>
              <?php if(auth()->user()->isSuperAdmin()): ?>
                <a href="/admin" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-50"><i data-lucide="settings" class="w-4 h-4 text-slate-500"></i> <?php echo e(__('app.ui.admin_panel')); ?></a>
              <?php endif; ?>
              <form method="POST" action="<?php echo e(route('logout')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-rose-600 hover:bg-rose-50"><i data-lucide="log-out" class="w-4 h-4"></i> <?php echo e(__('app.ui.logout')); ?></button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <a href="<?php echo e(route('login')); ?>" class="tap-effect px-3 py-1.5 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-100 transition"><?php echo e(__('app.ui.login')); ?></a>
          <a href="<?php echo e(route('register')); ?>" class="tap-effect px-3 py-1.5 rounded-xl text-xs font-normal bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition"><?php echo e(__('app.ui.signup')); ?></a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Main -->
  <main class="max-w-5xl mx-auto w-full px-3 sm:px-4 py-4 flex-1">
    <section class="mb-4 bg-[#0096FF] rounded-2xl p-4 text-white shadow-md relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
      <div class="relative z-10 space-y-1">
        <div class="inline-flex items-center gap-1.5 text-white font-normal text-sm">
          <i data-lucide="shield-check" class="w-3.5 h-3.5 text-white"></i> <?php echo e(__('app.ui.hero_verified')); ?>

        </div>
        <h1 class="text-lg md:text-xl font-normal text-white" id="heroHeadline"><?php echo e(__('app.ui.hero_headline_tutor')); ?></h1>
        <p class="text-sm text-white/90 font-normal"><?php echo e(__('app.ui.hero_subtitle')); ?></p>
      </div>
      <div class="relative z-10 flex items-center gap-2 w-full md:w-auto">
        <button id="heroActionBtn" onclick="handleHeroAction()" class="w-full md:w-auto px-4 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-xs sm:text-sm font-normal shadow-lg shadow-brand-500/30 flex items-center justify-center gap-2 tap-effect transition">
          <i data-lucide="plus" class="w-4 h-4"></i>
          <span id="heroActionText"><?php echo e(__('app.ui.hero_action_tutor')); ?></span>
        </button>
      </div>
    </section>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3 mb-4 space-y-3">
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
        <div class="flex items-center gap-2">
          <span class="text-xs font-normal text-slate-500 flex items-center gap-1">
            <i data-lucide="map-pin" class="w-4 h-4 text-brand-600"></i> <?php echo e(__('app.ui.location_filter')); ?>

          </span>
          <button onclick="openLocationModal()" class="flex items-center gap-2 text-xs font-normal text-brand-800 transition">
            <span id="currentSelectedLocationLabel"><?php echo e(__('app.ui.location_all')); ?></span>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-brand-600"></i>
          </button>
        </div>
        <button onclick="clearLocationFilter()" id="clearLocBtn" class="hidden text-xs text-rose-600 hover:underline font-normal self-start sm:self-center"><?php echo e(__('app.ui.location_reset')); ?></button>
      </div>

      <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="relative flex-1">
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input type="text" id="globalSearchInput" oninput="applyFilters()" placeholder="<?php echo e(__('app.ui.search_placeholder')); ?>" class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
        </div>
        <div class="flex items-center gap-2 overflow-x-auto pb-1 md:pb-0">
          <select id="filterMedium" onchange="applyFilters()" class="text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-700 focus:outline-none focus:ring-1 focus:ring-brand-500">
            <option value="all"><?php echo e(__('app.ui.all_medium')); ?></option>
            <option value="Bangla Medium"><?php echo e(__('app.ui.medium_bangla')); ?></option>
            <option value="English Medium"><?php echo e(__('app.ui.medium_english')); ?></option>
            <option value="English Version"><?php echo e(__('app.ui.medium_english_version')); ?></option>
            <option value="Madrasah"><?php echo e(__('app.ui.medium_madrasah')); ?></option>
          </select>
          <select id="filterGender" onchange="applyFilters()" class="text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-700 focus:outline-none focus:ring-1 focus:ring-brand-500">
            <option value="all"><?php echo e(__('app.ui.gender_all')); ?></option>
            <option value="male"><?php echo e(__('app.ui.gender_male')); ?></option>
            <option value="female"><?php echo e(__('app.ui.gender_female')); ?></option>
          </select>
        </div>
      </div>
    </div>

    <div class="flex items-center justify-between mb-3 px-1">
      <div class="flex items-center gap-2">
        <h2 id="feedTitle" class="font-normal text-base md:text-lg text-slate-800"><?php echo e(__('app.ui.feed_title_jobs')); ?></h2>
        <span id="itemCountBadge" class="text-brand-700 text-xs font-normal"><?php echo e(__('app.js.empty_count')); ?></span>
      </div>
      <div class="flex items-center gap-1 text-xs text-slate-500">
        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
        <span><?php echo e(__('app.ui.realtime')); ?></span>
      </div>
    </div>

    <div id="feedCardsContainer" class="grid grid-cols-1 md:grid-cols-2 gap-3.5"></div>

    <div id="emptyState" class="hidden py-12 text-center bg-white rounded-2xl border border-slate-200/80 p-6 mt-2">
      <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
        <i data-lucide="search-x" class="w-8 h-8"></i>
      </div>
      <h3 class="text-base font-normal text-slate-800"><?php echo e(__('app.ui.empty_title')); ?></h3>
      <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1"><?php echo e(__('app.ui.empty_text')); ?></p>
      <button onclick="resetFeedFilters()" class="mt-4 px-4 py-2 bg-slate-800 text-white rounded-xl text-xs font-normal"><?php echo e(__('app.ui.reset_filters')); ?></button>
    </div>
  </main>

  <!-- Mobile bottom bar -->
  <div class="md:hidden sticky bottom-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 py-2 px-4 flex items-center justify-around shadow-lg">
    <button onclick="switchRole('tutor')" class="flex flex-col items-center gap-1 text-xs text-brand-600 font-normal">
      <i data-lucide="briefcase" class="w-5 h-5"></i><span><?php echo e(__('app.ui.nav_tuition_job')); ?></span>
    </button>
    <button onclick="switchRole('parent')" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
      <i data-lucide="user-check" class="w-5 h-5"></i><span><?php echo e(__('app.ui.nav_find_tutor')); ?></span>
    </button>
    <button onclick="openPostModal()" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
      <div class="w-9 h-9 -mt-5 bg-brand-600 rounded-full flex items-center justify-center text-white shadow-lg shadow-brand-600/40"><i data-lucide="plus" class="w-5 h-5"></i></div>
      <span class="text-xs font-normal text-brand-700"><?php echo e(__('app.ui.nav_post')); ?></span>
    </button>
    <button onclick="openLocationModal()" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
      <i data-lucide="map-pin" class="w-5 h-5"></i><span><?php echo e(__('app.ui.nav_location')); ?></span>
    </button>
    <?php if(auth()->check() && auth()->user()->isSuperAdmin()): ?>
      <a href="/admin" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
        <i data-lucide="layout-dashboard" class="w-5 h-5"></i><span><?php echo e(__('app.ui.admin')); ?></span>
      </a>
    <?php elseif(auth()->check()): ?>
      <a href="<?php echo e(route('dashboard')); ?>" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
        <i data-lucide="user" class="w-5 h-5"></i><span><?php echo e(__('app.ui.account')); ?></span>
      </a>
    <?php else: ?>
      <a href="<?php echo e(route('login')); ?>" class="flex flex-col items-center gap-1 text-xs text-slate-500 font-medium">
        <i data-lucide="log-in" class="w-5 h-5"></i><span><?php echo e(__('app.ui.login')); ?></span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Location modal -->
  <div id="locationModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 shadow-2xl border border-slate-100 flex flex-col max-h-[85vh]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="font-normal text-base text-slate-900 flex items-center gap-1.5">
            <i data-lucide="map-pin" class="w-4 h-4 text-brand-600"></i>
            <span id="locModalTitle"><?php echo e(__('app.ui.loc_title')); ?></span>
          </h3>
          <p class="text-sm text-slate-500" id="locModalSubtitle"><?php echo e(__('app.ui.loc_subtitle')); ?></p>
        </div>
        <button onclick="closeModal('locationModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded-full"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <div id="locBreadcrumb" class="hidden my-2.5 flex items-center gap-1.5 text-sm text-brand-700 font-normal bg-brand-50 p-2 rounded-xl">
        <button onclick="goBackToCities()" class="hover:underline flex items-center gap-1 text-brand-600"><i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> <?php echo e(__('app.ui.loc_all_cities')); ?></button>
        <span class="text-slate-400">/</span>
        <span id="activeCityBreadcrumb" class="text-slate-800">ঢাকা</span>
      </div>
      <div id="locationListContainer" class="flex-1 overflow-y-auto py-2 space-y-1"></div>
      <div class="pt-3 border-t border-slate-100 flex justify-between items-center text-xs">
        <button onclick="selectEverywhere()" class="text-brand-700 font-normal hover:underline"><?php echo e(__('app.ui.loc_search_all')); ?></button>
        <button onclick="closeModal('locationModal')" class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-normal rounded-xl"><?php echo e(__('app.ui.loc_cancel')); ?></button>
      </div>
    </div>
  </div>

  <!-- Post tuition modal -->
  <div id="postModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto relative">
      <button onclick="closeModal('postModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 p-1 rounded-full hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
      <div class="flex items-center gap-3 mb-4">
        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><i data-lucide="file-plus" class="w-5 h-5"></i></div>
        <div>
          <h3 class="font-normal text-base sm:text-lg text-slate-900"><?php echo e(__('app.ui.post_title')); ?></h3>
          <p class="text-xs text-slate-500"><?php echo e(__('app.ui.post_subtitle')); ?></p>
        </div>
      </div>
      <form id="postTuitionForm" onsubmit="handlePostTuitionSubmit(event)" class="space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_class_label')); ?></label>
            <input type="text" id="postClass" required placeholder="<?php echo e(__('app.ui.post_class_placeholder')); ?>" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-brand-500">
          </div>
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_medium_label')); ?></label>
            <select id="postMedium" required class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-brand-500">
              <option value="Bangla Medium"><?php echo e(__('app.ui.medium_bangla')); ?></option>
              <option value="English Version"><?php echo e(__('app.ui.medium_english_version')); ?></option>
              <option value="English Medium"><?php echo e(__('app.ui.medium_english')); ?></option>
              <option value="Madrasah"><?php echo e(__('app.ui.medium_madrasah')); ?></option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_subjects_label')); ?></label>
          <input type="text" id="postSubjects" required placeholder="<?php echo e(__('app.ui.post_subjects_placeholder')); ?>" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-brand-500">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_city_label')); ?></label>
            <select id="postCity" onchange="updateFormThanaOptions()" required class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-brand-500"></select>
          </div>
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_thana_label')); ?></label>
            <select id="postThana" required class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-brand-500"></select>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_salary_label')); ?></label>
            <input type="text" id="postSalary" required placeholder="<?php echo e(__('app.ui.post_salary_placeholder')); ?>" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
          </div>
          <div>
            <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_days_label')); ?></label>
            <input type="text" id="postDays" required placeholder="<?php echo e(__('app.ui.post_days_placeholder')); ?>" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
          </div>
        </div>
        <div>
          <label class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.post_phone_label')); ?></label>
          <input type="tel" id="postPhone" required placeholder="017XXXXXXXX" pattern="01[3-9][0-9]{8}" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
        </div>
        <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-normal py-3 rounded-xl text-xs sm:text-sm tap-effect transition flex items-center justify-center gap-2">
          <i data-lucide="check-circle" class="w-4 h-4"></i> <?php echo e(__('app.ui.post_submit')); ?>

        </button>
      </form>
    </div>
  </div>

  <!-- Unlock contact modal -->
  <div id="unlockContactModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-5 shadow-2xl border border-slate-100 text-center relative animate-fadeIn">
      <button onclick="closeModal('unlockContactModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 p-1 rounded-full"><i data-lucide="x" class="w-5 h-5"></i></button>
      <div class="w-12 h-12 bg-brand-100 text-brand-600 rounded-2xl flex items-center justify-center mx-auto mb-2"><i data-lucide="phone-call" class="w-6 h-6"></i></div>
      <h3 class="font-normal text-base text-slate-800"><?php echo e(__('app.ui.unlock_title')); ?></h3>
      <p class="text-xs text-slate-500 mb-4"><?php echo __('app.ui.unlock_desc', ['fee' => '<span id="unlockFeeText">'.$unlockFee.'</span>']); ?></p>
      <div id="unlockedPhoneBox" class="hidden mb-4 p-3 bg-brand-50 border border-brand-200 rounded-xl">
        <span class="text-xs text-brand-700 font-normal block"><?php echo e(__('app.ui.unlock_number_label')); ?></span>
        <span id="revealedPhoneNumber" class="font-normal text-lg text-slate-900">01712-XXXXXX</span>
        <a id="callDirectBtn" href="tel:017" class="mt-2 block bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-xl text-xs font-normal transition"><i data-lucide="phone" class="w-3.5 h-3.5 inline mr-1"></i> <?php echo e(__('app.ui.unlock_call_direct')); ?></a>
      </div>
      <div id="lockActionBox" class="space-y-3">
        <div class="bg-amber-50 p-2.5 rounded-xl border border-amber-200 text-xs text-amber-800 flex justify-between items-center">
          <span><?php echo e(__('app.ui.unlock_fee_label')); ?> <strong id="unlockFeeCoins"><?php echo e($unlockFee); ?> <?php echo e(__('app.ui.coins')); ?></strong></span>
          <span><?php echo e(__('app.ui.unlock_balance_label')); ?> <strong id="unlockCurrentCoins"><?php echo e($credits); ?></strong></span>
        </div>
        <button onclick="confirmUnlockContact()" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-normal py-2.5 rounded-xl text-xs tap-effect transition flex items-center justify-center gap-1.5">
          <i data-lucide="key" class="w-4 h-4 text-amber-400"></i> <span id="unlockBtnText"><?php echo e(__('app.ui.unlock_btn', ['fee' => $unlockFee])); ?></span>
        </button>
      </div>
    </div>
  </div>

  <!-- Notifications modal -->
  <div id="notificationsModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 shadow-2xl border border-slate-100 flex flex-col max-h-[80vh]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="font-normal text-base text-slate-900 flex items-center gap-2"><i data-lucide="bell-ring" class="w-5 h-5 text-brand-600"></i> <?php echo e(__('app.ui.notif_title')); ?></h3>
        <button onclick="closeModal('notificationsModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded-full"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <div class="flex-1 overflow-y-auto py-3 space-y-2 text-xs">
        <div class="p-3 bg-brand-50 border border-brand-100 rounded-xl">
          <span class="font-normal text-brand-900 block"><?php echo e(__('app.ui.notif_1_title')); ?></span>
          <p class="text-slate-600 mt-0.5"><?php echo e(__('app.ui.notif_1_text')); ?></p>
        </div>
        <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
          <span class="font-normal text-slate-800 block"><?php echo e(__('app.ui.notif_2_title')); ?></span>
          <p class="text-slate-600 mt-0.5"><?php echo e(__('app.ui.notif_2_text')); ?></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Payment modal -->
  <div id="paymentModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-5 shadow-2xl border border-slate-200 text-center relative animate-fadeIn max-h-[88vh] overflow-y-auto">
      <button onclick="closeModal('paymentModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 p-1 rounded-full"><i data-lucide="x" class="w-5 h-5"></i></button>
      <div class="w-12 h-12 bg-brand-100 text-brand-600 rounded-2xl flex items-center justify-center mx-auto mb-2"><i data-lucide="send" class="w-6 h-6"></i></div>
      <h3 class="font-normal text-base text-slate-800"><?php echo e(__('app.ui.pay_title')); ?></h3>
      <p class="text-xs text-slate-500 mb-4"><?php echo e(__('app.ui.pay_desc')); ?></p>

      <div class="text-left">
        <div class="flex items-center justify-between mb-1">
          <span class="text-xs font-normal text-slate-700"><?php echo e(__('app.ui.pay_apply_section')); ?></span>
          <span class="text-xs text-slate-500"><?php echo e(__('app.ui.apply_balance_label')); ?> <strong id="payApplyBalance"><?php echo e($applyRemaining); ?></strong></span>
        </div>
        <div class="grid grid-cols-2 gap-2 mb-4">
          <button onclick="buyApplyPack(50, 100)" class="p-3 border-2 border-brand-500 bg-brand-50/40 rounded-xl text-left">
            <div class="font-normal text-xs text-slate-800"><?php echo e(__('app.ui.apply_pack_50_label')); ?></div>
            <div class="text-xs text-brand-700 font-normal"><?php echo e(__('app.ui.apply_pack_50_price')); ?></div>
          </button>
          <button onclick="buyApplyPack(120, 240)" class="p-3 border border-slate-200 hover:border-brand-300 rounded-xl text-left">
            <div class="font-normal text-xs text-slate-800"><?php echo e(__('app.ui.apply_pack_120_label')); ?></div>
            <div class="text-xs text-slate-700 font-normal"><?php echo e(__('app.ui.apply_pack_120_price')); ?></div>
          </button>
        </div>

        <div class="flex items-center justify-between mb-1">
          <span class="text-xs font-normal text-slate-700"><?php echo e(__('app.ui.pay_coin_section')); ?></span>
          <span class="text-xs text-slate-500"><?php echo e(__('app.ui.unlock_balance_label')); ?> <strong id="payCoinBalance"><?php echo e($credits); ?></strong></span>
        </div>
        <div class="grid grid-cols-2 gap-2 mb-4">
          <button onclick="addCredits(50, 49)" class="p-3 border border-slate-200 hover:border-amber-300 rounded-xl text-left">
            <div class="font-normal text-xs text-slate-800"><?php echo e(__('app.ui.pay_50_label')); ?></div>
            <div class="text-xs text-amber-700 font-normal"><?php echo e(__('app.ui.pay_50_price')); ?></div>
          </button>
          <button onclick="addCredits(120, 99)" class="p-3 border border-slate-200 hover:border-amber-300 rounded-xl text-left">
            <div class="font-normal text-xs text-slate-800"><?php echo e(__('app.ui.pay_120_label')); ?></div>
            <div class="text-xs text-slate-700 font-normal"><?php echo e(__('app.ui.pay_120_price')); ?></div>
          </button>
        </div>
      </div>

      <div class="text-xs text-slate-400 flex items-center justify-center gap-3">
        <span><i data-lucide="shield-check" class="w-3.5 h-3.5 inline text-brand-600"></i> <?php echo e(__('app.ui.pay_gateway')); ?></span>
      </div>
    </div>
  </div>

  <!-- Audio toast -->
  <div id="audioStatusToast" class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 bg-slate-900/90 backdrop-blur text-white px-4 py-2 rounded-full text-xs hidden items-center gap-2 shadow-2xl">
    <div class="flex items-center gap-1 h-4">
      <span class="playing-bar w-1 bg-brand-400 rounded-full"></span>
      <span class="playing-bar w-1 bg-brand-400 rounded-full"></span>
      <span class="playing-bar w-1 bg-brand-400 rounded-full"></span>
      <span class="playing-bar w-1 bg-brand-400 rounded-full"></span>
    </div>
    <span id="audioPlayingName"><?php echo e(__('app.ui.audio_playing_default')); ?></span>
    <button onclick="stopVoiceIntro()" class="text-slate-400 hover:text-white ml-2">✕</button>
  </div>

  <!-- Role welcome modal -->
  <div id="roleWelcomeModal" class="fixed inset-0 z-[60] bg-slate-900/70 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 relative animate-fadeIn text-center">
      <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-700 to-brand-500 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-brand-500/20">
        <i data-lucide="graduation-cap" class="w-7 h-7"></i>
      </div>
      <h3 class="font-normal text-lg text-slate-900"><?php echo e(__('app.ui.welcome_title')); ?></h3>
      <p class="text-xs text-slate-500 mt-1 mb-4"><?php echo e(__('app.ui.welcome_subtitle')); ?></p>
      <div class="space-y-2.5">
        <button onclick="chooseRole('tutor')" class="w-full flex items-center gap-3 p-3.5 bg-brand-50 hover:bg-brand-100 border border-brand-200 rounded-2xl text-left transition tap-effect">
          <span class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center shrink-0"><i data-lucide="briefcase" class="w-5 h-5"></i></span>
          <span class="min-w-0">
            <span class="block font-normal text-sm text-slate-900"><?php echo e(__('app.ui.welcome_tutor_title')); ?></span>
            <span class="block text-xs text-slate-500"><?php echo e(__('app.ui.welcome_tutor_sub')); ?></span>
          </span>
          <i data-lucide="chevron-right" class="w-4 h-4 text-brand-600 ml-auto shrink-0"></i>
        </button>
        <button onclick="chooseRole('parent')" class="w-full flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-2xl text-left transition tap-effect">
          <span class="w-10 h-10 rounded-xl bg-slate-800 text-white flex items-center justify-center shrink-0"><i data-lucide="users" class="w-5 h-5"></i></span>
          <span class="min-w-0">
            <span class="block font-normal text-sm text-slate-900"><?php echo e(__('app.ui.welcome_parent_title')); ?></span>
            <span class="block text-xs text-slate-500"><?php echo e(__('app.ui.welcome_parent_sub')); ?></span>
          </span>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500 ml-auto shrink-0"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- Video intro modal -->
  <div id="videoIntroModal" class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-4 sm:p-5 shadow-2xl border border-slate-100 relative animate-fadeIn">
      <button onclick="closeVideoIntro()" class="absolute top-3 right-3 text-slate-400 hover:text-slate-700 p-1 rounded-full hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
      <div class="flex items-center gap-2 mb-3 pr-8">
        <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0"><i data-lucide="video" class="w-5 h-5"></i></div>
        <h3 id="videoIntroTitle" class="font-normal text-sm sm:text-base text-slate-900"><?php echo e(__('app.ui.video_intro')); ?></h3>
      </div>
      <div class="rounded-2xl overflow-hidden bg-black border border-slate-800">
        <video id="videoIntroPlayer" class="w-full aspect-video" controls playsinline preload="metadata"></video>
      </div>
      <p class="text-xs text-slate-400 mt-2 text-center"><?php echo e(__('app.ui.video_caption')); ?></p>
    </div>
  </div>

  <?php $__env->startPush('scripts'); ?>
  <script>
    window.APP_DATA = {
      jobs: <?php echo json_encode($jobs, 15, 512) ?>,
      tutors: <?php echo json_encode($tutors, 15, 512) ?>,
      locations: <?php echo json_encode($locations, 15, 512) ?>,
      credits: <?php echo e($credits); ?>,
      applyCredits: <?php echo e($applyCredits); ?>,
      freeApplies: <?php echo e($freeApplies); ?>,
      applyRemaining: <?php echo e($applyRemaining); ?>,
      applyFee: <?php echo e($applyFee); ?>,
      unlockFee: <?php echo e($unlockFee); ?>,
      appliedIds: <?php echo json_encode($appliedIds, 15, 512) ?>,
      authenticated: <?php echo e(auth()->check() ? 'true' : 'false'); ?>,
      locale: "<?php echo e(app()->getLocale()); ?>",
      translations: <?php echo json_encode(array_merge(__('app.ui'), __('app.js')), 512) ?>,
      loginUrl: "<?php echo e(route('login')); ?>",
      csrf: document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
      urls: {
        postJob: "<?php echo e(route('jobs.store')); ?>",
        apply: "<?php echo e(url('/jobs')); ?>",
        unlock: "<?php echo e(url('/jobs')); ?>",
        wallet: "<?php echo e(route('wallet.recharge')); ?>",
        buyApply: "<?php echo e(route('apply.buy')); ?>"
      }
    };
  </script>
  <script src="/js/app.js?v=13"></script>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Teacher\resources\views/public/index.blade.php ENDPATH**/ ?>