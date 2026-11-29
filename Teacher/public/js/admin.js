/* TuitionSheba - admin CRUD engine */
(function () {
  'use strict';

  const CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const L = window.ADMIN_T || {};

  function tr(key, params) {
    let str = (L[key] != null) ? L[key] : key;
    if (params) {
      Object.keys(params).forEach((k) => {
        str = String(str).replace(new RegExp(':' + k, 'g'), params[k]);
      });
    }
    return str;
  }

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function pill(text, cls) {
    return `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-normal ${cls}">${esc(text)}</span>`;
  }
  const ok = (t) => pill(t, 'bg-brand-50 text-brand-700');
  const no = (t) => pill(t, 'bg-slate-100 text-slate-500');
  const warn = (t) => pill(t, 'bg-amber-50 text-amber-700');
  const danger = (t) => pill(t, 'bg-rose-50 text-rose-700');

  function fmtDate(v) {
    if (!v) return '';
    try { return new Date(v).toLocaleDateString('en-GB'); } catch (e) { return v; }
  }

  /* ------------------ Resource configuration ------------------ */
  const RESOURCES = {
    jobs: {
      endpoint: '/admin/jobs',
      dataEndpoint: '/admin/jobs/data',
      title: 'r_jobs',
      columns: [
        { label: 'jc_title', render: (r) => `<div class="font-normal text-slate-800 max-w-[16rem] truncate">${esc(r.title)}</div><div class="text-[11px] text-slate-400 max-w-[16rem] truncate">${esc(r.subjects || '')}</div>` },
        { label: 'jc_location', render: (r) => `${esc(r.city || '-')} <span class="text-slate-300">></span> ${esc(r.thana || '-')}` },
        { label: 'jc_medium', render: (r) => pill(r.medium || '-', 'bg-blue-50 text-blue-700') },
        { label: 'jc_salary', render: (r) => `<span class="text-brand-700 font-normal">${esc(r.salary || '-')}</span>` },
        { label: 'jc_applications', render: (r) => `<span class="font-normal">${r.applications_count || 0}</span>` },
        { label: 'jc_status', render: (r) => r.is_active ? ok(tr('st_active')) : no(tr('st_inactive')) },
      ],
      fields: [
        { name: 'title', label: 'jf_title', type: 'text', required: true, col: 2 },
        { name: 'student_class', label: 'jf_class', type: 'text' },
        { name: 'medium', label: 'jf_medium', type: 'select', options: ['Bangla Medium', 'English Version', 'English Medium', 'Madrasah'] },
        { name: 'subjects', label: 'jf_subjects', type: 'text', col: 2 },
        { name: 'city', label: 'jf_city', type: 'text' },
        { name: 'thana', label: 'jf_thana', type: 'text' },
        { name: 'specific_location', label: 'jf_specific_location', type: 'text', col: 2 },
        { name: 'salary', label: 'jf_salary', type: 'text' },
        { name: 'days', label: 'jf_days', type: 'text' },
        { name: 'preferred_gender', label: 'jf_preferred_gender', type: 'text' },
        { name: 'preferred_uni', label: 'jf_preferred_uni', type: 'text' },
        { name: 'parent_name', label: 'jf_parent_name', type: 'text' },
        { name: 'parent_phone', label: 'jf_parent_phone', type: 'text' },
        { name: 'is_active', label: 'jf_is_active', type: 'checkbox', default: true, col: 2 },
      ],
    },

    tutors: {
      endpoint: '/admin/tutors',
      dataEndpoint: '/admin/tutors/data',
      title: 'r_tutors',
      columns: [
        { label: 'tc_name', render: (r) => `<div class="font-normal text-slate-800">${esc(r.name)}</div><div class="text-[11px] text-slate-400">${esc(r.university || '')}</div>` },
        { label: 'tc_location', render: (r) => `${esc(r.city || '-')} <span class="text-slate-300">></span> ${esc(r.thana || '-')}` },
        { label: 'tc_subjects', render: (r) => `<span class="max-w-[12rem] block truncate">${esc(r.subjects || '-')}</span>` },
        { label: 'tc_rating', render: (r) => `<span class="text-amber-700 font-normal">★ ${esc(r.rating)}</span>` },
        { label: 'tc_verified', render: (r) => r.verified ? ok(tr('st_verified')) : warn(tr('st_pending')) },
        { label: 'tc_status', render: (r) => r.is_active ? ok(tr('st_active')) : no(tr('st_inactive')) },
      ],
      fields: [
        { name: 'name', label: 'tf_name', type: 'text', required: true, col: 2 },
        { name: 'gender', label: 'tf_gender', type: 'select', options: [['male', tr('opt_male')], ['female', tr('opt_female')]], required: true },
        { name: 'rating', label: 'tf_rating', type: 'number', step: '0.1', min: 0, max: 5 },
        { name: 'university', label: 'tf_university', type: 'text', col: 2 },
        { name: 'department', label: 'tf_department', type: 'text', col: 2 },
        { name: 'city', label: 'tf_city', type: 'text' },
        { name: 'thana', label: 'tf_thana', type: 'text' },
        { name: 'area_details', label: 'tf_area_details', type: 'text', col: 2 },
        { name: 'medium_experience', label: 'tf_medium_experience', type: 'text', col: 2 },
        { name: 'subjects', label: 'tf_subjects', type: 'text', col: 2 },
        { name: 'classes', label: 'tf_classes', type: 'text' },
        { name: 'expected_salary', label: 'tf_expected_salary', type: 'text' },
        { name: 'photo', label: 'tf_photo', type: 'text', col: 2 },
        { name: 'voice_intro_text', label: 'tf_voice_intro_text', type: 'textarea', col: 2 },
        { name: 'video_intro_url', label: 'tf_video_intro_url', type: 'text', col: 2 },
        { name: 'verified', label: 'tf_verified', type: 'checkbox', default: true },
        { name: 'is_active', label: 'tf_is_active', type: 'checkbox', default: true },
      ],
    },

    locations: {
      endpoint: '/admin/locations',
      dataEndpoint: '/admin/locations/data',
      title: 'r_locations',
      columns: [
        { label: 'lc_city', render: (r) => `<span class="font-normal text-slate-800">${esc(r.city)}</span>` },
        { label: 'lc_thana', render: (r) => esc(r.thana) },
        { label: 'lc_sort', render: (r) => esc(r.sort_order) },
        { label: 'lc_status', render: (r) => r.is_active ? ok(tr('st_active')) : no(tr('st_inactive')) },
      ],
      fields: [
        { name: 'city', label: 'lf_city', type: 'text', required: true },
        { name: 'thana', label: 'lf_thana', type: 'text', required: true },
        { name: 'sort_order', label: 'lf_sort', type: 'number', min: 0 },
        { name: 'is_active', label: 'lf_is_active', type: 'checkbox', default: true },
      ],
    },

    applications: {
      endpoint: '/admin/applications',
      dataEndpoint: '/admin/applications/data',
      title: 'r_applications',
      needsJobs: true,
      columns: [
        { label: 'ac_applicant', render: (r) => `<div class="font-normal text-slate-800">${esc(r.applicant_name)}</div><div class="text-[11px] text-slate-400">${esc(r.applicant_phone || '')}</div>` },
        { label: 'ac_circular', render: (r) => `<span class="max-w-[14rem] block truncate">${esc(r.tuition_job ? r.tuition_job.title : '—')}</span>` },
        { label: 'ac_status', render: (r) => r.status === 'accepted' ? ok(tr('opt_accepted')) : (r.status === 'rejected' ? danger(tr('opt_rejected')) : warn(tr('opt_pending'))) },
        { label: 'ac_date', render: (r) => fmtDate(r.created_at) },
      ],
      fields: [
        { name: 'tuition_job_id', label: 'af_job', type: 'jobselect', required: true, col: 2 },
        { name: 'applicant_name', label: 'af_name', type: 'text', required: true },
        { name: 'applicant_phone', label: 'af_phone', type: 'text' },
        { name: 'message', label: 'af_message', type: 'textarea', col: 2 },
        { name: 'status', label: 'af_status', type: 'select', options: [['pending', tr('opt_pending')], ['accepted', tr('opt_accepted')], ['rejected', tr('opt_rejected')]], required: true },
      ],
    },
  };

  const Admin = {
    key: null,
    cfg: null,
    rows: [],
    filtered: [],
    editingId: null,
    jobsList: [],
    deleteId: null,
  };

  Object.assign(Admin, {
    init(key) {
      this.key = key;
      this.cfg = RESOURCES[key];
      this.buildFormModal();
      if (this.cfg.needsJobs) {
        fetch('/admin/jobs/data', { headers: { Accept: 'application/json' } })
          .then((r) => r.json())
          .then((d) => { this.jobsList = d.data || []; })
          .catch(() => {});
      }
      this.reload();
    },

    async api(method, url, body) {
      const res = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': CSRF,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: body ? JSON.stringify(body) : null,
      });
      if (res.status === 401) {
        window.location.href = '/login';
        return { status: 401, data: {} };
      }
      const data = await res.json().catch(() => ({}));
      return { status: res.status, data };
    },

    async reload() {
      const { status, data } = await this.api('GET', this.cfg.dataEndpoint);
      if (status !== 200) { this.toast(tr('admin_load_failed'), 'error'); return; }
      this.rows = data.data || [];
      this.search();
    },

    search() {
      const q = (document.getElementById('adminSearch').value || '').toLowerCase().trim();
      this.filtered = !q ? this.rows.slice() : this.rows.filter((r) => JSON.stringify(r).toLowerCase().includes(q));
      this.renderTable();
    },

    renderTable() {
      const thead = document.getElementById('adminThead');
      const tbody = document.getElementById('adminTbody');
      const empty = document.getElementById('adminEmpty');
      const count = document.getElementById('adminCount');

      thead.innerHTML = '<tr>' +
        this.cfg.columns.map((c) => `<th class="text-left font-normal px-4 py-3 whitespace-nowrap">${esc(tr(c.label))}</th>`).join('') +
        `<th class="text-right font-normal px-4 py-3">${esc(tr('admin_action'))}</th></tr>`;

      if (this.filtered.length === 0) {
        tbody.innerHTML = '';
        empty.classList.remove('hidden');
        count.innerText = tr('admin_total_zero');
        if (window.lucide) window.lucide.createIcons();
        return;
      }
      empty.classList.add('hidden');

      tbody.innerHTML = this.filtered.map((r) => {
        const cells = this.cfg.columns.map((c) => `<td class="px-4 py-3 align-middle text-slate-600">${c.render(r)}</td>`).join('');
        return `<tr class="hover:bg-slate-50/70 transition">
          ${cells}
          <td class="px-4 py-3 text-right whitespace-nowrap">
            <button onclick="Admin.openEdit(${r.id})" class="p-2 rounded-lg text-slate-500 hover:text-brand-700 hover:bg-brand-50 transition" title="${esc(tr('admin_edit'))}"><i data-lucide="pencil" class="w-4 h-4"></i></button>
            <button onclick="Admin.confirmDelete(${r.id})" class="p-2 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition" title="${esc(tr('admin_delete'))}"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
          </td></tr>`;
      }).join('');

      count.innerText = tr('admin_total', { count: this.filtered.length });
      if (window.lucide) window.lucide.createIcons();
    },

    buildFormModal() {
      if (document.getElementById('formModal')) return;
      const modal = document.createElement('div');
      modal.id = 'formModal';
      modal.className = 'fixed inset-0 z-[55] bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto';
      modal.innerHTML = `
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl animate-fadeIn my-6">
          <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 id="formModalTitle" class="font-normal text-slate-900 flex items-center gap-2"><i data-lucide="edit-3" class="w-5 h-5 text-brand-600"></i> <span></span></h3>
            <button onclick="Admin.closeForm()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
          </div>
          <form id="adminForm" onsubmit="Admin.submit(event)">
            <div id="formFields" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[68vh] overflow-y-auto"></div>
            <div class="flex gap-2 px-5 py-4 border-t border-slate-100">
              <button type="button" onclick="Admin.closeForm()" class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-normal">${esc(tr('cancel'))}</button>
              <button type="submit" id="formSubmitBtn" class="flex-1 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-normal flex items-center justify-center gap-2"><i data-lucide="save" class="w-4 h-4"></i> ${esc(tr('save_btn'))}</button>
            </div>
          </form>
        </div>`;
      document.body.appendChild(modal);
    },

    renderFields(item) {
      const wrap = document.getElementById('formFields');
      wrap.innerHTML = this.cfg.fields.map((f) => {
        const span = f.col === 2 ? 'sm:col-span-2' : '';
        const val = item ? (item[f.name] == null ? '' : item[f.name]) : (f.default !== undefined ? f.default : '');
        const req = f.required ? 'required' : '';
        const label = `<label class="block text-xs font-normal text-slate-700 mb-1">${esc(tr(f.label))}${f.required ? ' <span class="text-rose-500">*</span>' : ''}</label>`;
        const inputCls = 'w-full text-sm p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500';

        if (f.type === 'textarea') {
          return `<div class="${span}">${label}<textarea name="${f.name}" rows="2" class="${inputCls}">${esc(val)}</textarea></div>`;
        }
        if (f.type === 'select') {
          const opts = f.options.map((o) => {
            const value = Array.isArray(o) ? o[0] : o;
            const text = Array.isArray(o) ? o[1] : o;
            const selected = String(val) === String(value) ? 'selected' : '';
            return `<option value="${esc(value)}" ${selected}>${esc(text)}</option>`;
          }).join('');
          return `<div class="${span}">${label}<select name="${f.name}" ${req} class="${inputCls}">${opts}</select></div>`;
        }
        if (f.type === 'jobselect') {
          const opts = this.jobsList.map((j) => {
            const selected = String(val) === String(j.id) ? 'selected' : '';
            return `<option value="${j.id}" ${selected}>#${j.id} — ${esc(j.title)}</option>`;
          }).join('');
          return `<div class="${span}">${label}<select name="${f.name}" ${req} class="${inputCls}"><option value="">${esc(tr('admin_select'))}</option>${opts}</select></div>`;
        }
        if (f.type === 'checkbox') {
          const checked = (val === true || val === 1 || val === '1') ? 'checked' : '';
          return `<div class="${span} flex items-center gap-2 pt-1"><input type="checkbox" id="fld_${f.name}" name="${f.name}" ${checked} class="w-4 h-4 rounded text-brand-600">${label.replace(' mb-1','')}</div>`;
        }
        const extra = (f.step ? `step="${f.step}" ` : '') + (f.min !== undefined ? `min="${f.min}" ` : '') + (f.max !== undefined ? `max="${f.max}" ` : '');
        return `<div class="${span}">${label}<input type="${f.type}" name="${f.name}" value="${esc(val)}" ${extra}${req} class="${inputCls}"></div>`;
      }).join('');
      if (window.lucide) window.lucide.createIcons();
    },

    openCreate() {
      this.editingId = null;
      document.getElementById('formModalTitle').querySelector('span').innerText = tr('admin_add_title', { title: tr(this.cfg.title) });
      this.renderFields(null);
      this.showForm();
    },

    openEdit(id) {
      const item = this.rows.find((r) => Number(r.id) === Number(id));
      if (!item) return;
      this.editingId = id;
      document.getElementById('formModalTitle').querySelector('span').innerText = tr('admin_edit_title', { title: tr(this.cfg.title) });
      this.renderFields(item);
      this.showForm();
    },

    showForm() {
      const m = document.getElementById('formModal');
      m.classList.remove('hidden');
      m.classList.add('flex');
      if (window.lucide) window.lucide.createIcons();
    },

    closeForm() {
      const m = document.getElementById('formModal');
      m.classList.add('hidden');
      m.classList.remove('flex');
    },

    collect() {
      const body = {};
      this.cfg.fields.forEach((f) => {
        if (f.type === 'checkbox') {
          body[f.name] = document.getElementById('fld_' + f.name).checked ? 1 : 0;
        } else {
          const input = document.querySelector(`#adminForm [name="${f.name}"]`);
          body[f.name] = input ? input.value : '';
        }
      });
      return body;
    },

    async submit(e) {
      e.preventDefault();
      const btn = document.getElementById('formSubmitBtn');
      btn.disabled = true;
      const body = this.collect();

      const isEdit = this.editingId !== null;
      const url = isEdit ? `${this.cfg.endpoint}/${this.editingId}` : this.cfg.endpoint;
      const method = isEdit ? 'PUT' : 'POST';

      const { status, data } = await this.api(method, url, body);
      btn.disabled = false;

      if (status === 200 || status === 201) {
        this.toast(isEdit ? tr('admin_updated') : tr('admin_added'), 'success');
        this.closeForm();
        this.reload();
      } else if (status === 422) {
        const msgs = data.errors ? Object.values(data.errors).flat().join(' • ') : (data.message || tr('admin_invalid'));
        this.toast(msgs, 'error');
      } else {
        this.toast(data.message || tr('admin_save_failed'), 'error');
      }
    },

    confirmDelete(id) {
      this.deleteId = id;
      const m = document.getElementById('confirmModal');
      m.classList.remove('hidden');
      m.classList.add('flex');
      document.getElementById('confirmDeleteBtn').onclick = () => this.doDelete();
      if (window.lucide) window.lucide.createIcons();
    },

    async doDelete() {
      const id = this.deleteId;
      closeConfirm();
      const { status } = await this.api('DELETE', `${this.cfg.endpoint}/${id}`);
      if (status === 200) {
        this.toast(tr('admin_deleted'), 'success');
        this.reload();
      } else {
        this.toast(tr('admin_delete_failed'), 'error');
      }
    },

    toast(msg, type) {
      const t = document.getElementById('toast');
      const styles = {
        success: 'bg-brand-600 text-white',
        error: 'bg-rose-600 text-white',
        info: 'bg-slate-800 text-white',
      };
      t.className = 'fixed bottom-5 right-5 z-[70] flex items-center gap-2 px-4 py-3 rounded-xl shadow-2xl text-sm font-normal ' + (styles[type] || styles.info);
      t.innerHTML = `<span>${esc(msg)}</span>`;
      t.classList.remove('hidden');
      clearTimeout(this._toastTimer);
      this._toastTimer = setTimeout(() => t.classList.add('hidden'), 3200);
    },
  });

  window.Admin = Admin;

  window.toggleSidebar = function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
  };
  window.closeConfirm = function () {
    const m = document.getElementById('confirmModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
  };
  document.getElementById('sidebarOverlay').addEventListener('click', window.toggleSidebar);
  document.addEventListener('DOMContentLoaded', () => { if (window.lucide) window.lucide.createIcons(); });
})();
