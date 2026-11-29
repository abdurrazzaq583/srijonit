@php($cur = app()->getLocale())
<div class="inline-flex items-center rounded-full border border-slate-200 overflow-hidden text-[11px] font-normal shadow-sm">
  <a href="{{ route('locale.switch', 'bn') }}" class="px-2.5 py-1 {{ $cur === 'bn' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">বাং</a>
  <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 {{ $cur === 'en' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">EN</a>
</div>
