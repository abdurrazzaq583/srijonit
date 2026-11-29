<?php $__env->startSection('title', 'Access Points - Hotspot Manager'); ?>

<?php $__env->startSection('content'); ?>
<div x-data="accessPointIndex()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Access Points</h1>
            <p class="text-gray-400 mt-1">Manage your WiFi access points via SSH, API, SNMP or Ping</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?php echo e(route('admin.access-points.discover')); ?>" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                Discover
            </a>
            <a href="<?php echo e(route('admin.access-points.create')); ?>" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Add Access Point
            </a>
        </div>
    </div>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/50">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Name</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Router</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">IP Address</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Owner / Zone</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">ONU</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Location</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Forward</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-right py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    <?php $__empty_1 = true; $__currentLoopData = $accessPoints; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ap): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <div>
                                        <p class="font-medium text-white"><?php echo e($ap->name); ?></p>
                                        <p class="text-xs text-gray-500">
                                            <span class="inline-flex items-center rounded-md bg-purple-500/10 px-2 py-0.5 text-[10px] font-medium text-purple-400 ring-1 ring-inset ring-purple-500/20">
                                                <?php echo e(strtoupper(str_replace('_', ' ', $ap->connection_type ?? 'ssh'))); ?>

                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-gray-300"><?php echo e($ap->router?->name ?? '—'); ?></td>
                            <td class="py-3 px-4">
                                <a href="http://<?php echo e($ap->ip_address); ?>" target="_blank" class="text-white font-mono text-xs hover:text-cyan-300 hover:underline" title="Open Web UI"><?php echo e($ap->ip_address); ?></a>
                                <?php if(($ap->connection_type ?? 'ssh') === 'ssh'): ?>
                                    <span class="ml-1 text-gray-500 font-mono text-xs">:<?php echo e($ap->ssh_port); ?></span>
                                <?php elseif(($ap->connection_type ?? 'ssh') === 'mikrotik_api'): ?>
                                    <span class="ml-1 text-gray-500 font-mono text-xs">:<?php echo e($ap->api_port); ?></span>
                                <?php elseif(($ap->connection_type ?? 'ssh') === 'snmp'): ?>
                                    <span class="ml-1 text-gray-500 font-mono text-xs">:161</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-gray-300">
                                <div class="font-medium text-white"><?php echo e($ap->reseller?->full_name ?? 'ISP Admin'); ?></div>
                                <span class="text-xs text-gray-500"><?php echo e($ap->zone ?: '—'); ?></span>
                            </td>
                            <td class="py-3 px-4 text-gray-300 font-mono text-xs">
                                <div><?php echo e($ap->onu_mac ?: '—'); ?></div>
                                <div class="text-gray-500"><?php echo e($ap->onu_power ?: ''); ?></div>
                            </td>
                            <td class="py-3 px-4 text-gray-300"><?php echo e($ap->location ?? 'N/A'); ?></td>
                            <td class="py-3 px-4 text-center">
                                <?php if($ap->port_forward): ?>
                                    <a href="<?php echo e($ap->webUrl()); ?>" target="_blank" class="inline-flex items-center rounded-md bg-blue-500/10 px-2 py-0.5 text-[10px] font-medium text-blue-300 ring-1 ring-inset ring-blue-500/20">:<?php echo e($ap->remote_port); ?> ↗</a>
                                <?php else: ?>
                                    <span class="text-xs text-gray-500">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span x-show="statuses[<?php echo e($ap->id); ?>] === 'online'" class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-0.5 text-[10px] font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Online</span>
                                <span x-show="statuses[<?php echo e($ap->id); ?>] === 'offline'" class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-0.5 text-[10px] font-medium text-red-400 ring-1 ring-inset ring-red-500/20">Offline</span>
                                <span x-show="statuses[<?php echo e($ap->id); ?>] === 'maintenance'" class="inline-flex items-center rounded-md bg-yellow-500/10 px-2 py-0.5 text-[10px] font-medium text-yellow-400 ring-1 ring-inset ring-yellow-500/20">Maintenance</span>
                                <span class="block mt-1 text-xs text-gray-400">
                                    <?php echo e($ap->last_checked_at ? $ap->last_checked_at->diffForHumans() : 'Never checked'); ?>

                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="checkConnection(<?php echo e($ap->id); ?>)" :disabled="checkingId === <?php echo e($ap->id); ?>" title="Check Status" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-cyan-500/10 px-2.5 py-2 text-sm font-medium text-cyan-400 hover:bg-cyan-500/20 transition-colors disabled:opacity-50">
                                        <svg class="h-4 w-4" :class="checkingId === <?php echo e($ap->id); ?> && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                                    </button>
                                    <button type="button" @click="reboot(<?php echo e($ap->id); ?>)" title="Reboot" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-yellow-500/10 px-2.5 py-2 text-sm font-medium text-yellow-400 hover:bg-yellow-500/20 transition-colors">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                                    </button>
                                    <a href="<?php echo e(route('admin.access-points.show', $ap->id)); ?>" title="View" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-purple-500/10 px-2.5 py-2 text-sm font-medium text-purple-400 hover:bg-purple-500/20 transition-colors">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                    </a>
                                    <a href="<?php echo e(route('admin.access-points.edit', $ap->id)); ?>" title="Edit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-500/10 px-2.5 py-2 text-sm font-medium text-blue-400 hover:bg-blue-500/20 transition-colors">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                    </a>
                                    <form action="<?php echo e(route('admin.access-points.destroy', $ap->id)); ?>" method="POST" title="Delete" onsubmit="return confirm('Delete this access point?')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-500/10 px-2.5 py-2 text-sm font-medium text-red-400 hover:bg-red-500/20 transition-colors">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z" /></svg>
                                <h3 class="mt-2 text-sm font-semibold text-white">No access points</h3>
                                <p class="mt-1 text-sm text-gray-400">Add a WiFi access point to get started.</p>
                                <div class="mt-4">
                                    <a href="<?php echo e(route('admin.access-points.create')); ?>" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                        Add Access Point
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if(session('success')): ?>
    <div class="rounded-r-xl border-l-4 border-emerald-500/50 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-400">
        <?php echo e(session('success')); ?>

    </div>
    <?php endif; ?>

    
    <div x-show="toast.show" x-transition x-cloak
        class="fixed top-6 right-6 z-50 max-w-sm px-5 py-3 rounded-xl border backdrop-blur shadow-xl flex items-center gap-3 text-sm font-medium"
        :class="toast.type === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-red-500/10 border-red-500/30 text-red-400'">
        <svg x-show="toast.type === 'success'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <svg x-show="toast.type === 'error'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        <span x-text="toast.message"></span>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
function accessPointIndex() {
    return {
        statuses: <?php echo json_encode($accessPoints->mapWithKeys(fn ($ap) => [$ap->id => $ap->status])->all(), 15, 512) ?>,
        checkingId: null,
        toast: { show: false, type: 'success', message: '' },
        showToast(type, message) {
            this.toast = { show: true, type, message };
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast.show = false; }, 4000);
        },
        async checkConnection(id) {
            this.checkingId = id;
            try {
                const url = '<?php echo e(route('admin.access-points.checkConnection', '__ID__')); ?>'.replace('__ID__', id);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                this.statuses[id] = data.success ? 'online' : 'offline';
                this.showToast(data.success ? 'success' : 'error', data.message);
            } catch (e) {
                this.statuses[id] = 'offline';
                this.showToast('error', 'Connection check failed');
            }
            this.checkingId = null;
        },
        async reboot(id) {
            if (!confirm('Reboot this access point? It will go offline temporarily.')) return;
            try {
                const url = '<?php echo e(route('admin.access-points.reboot', '__ID__')); ?>'.replace('__ID__', id);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (data.success) {
                    this.statuses[id] = 'maintenance';
                }
                this.showToast(data.success ? 'success' : 'error', data.message);
            } catch (e) {
                this.showToast('error', 'Reboot request failed');
            }
        },
    }
}
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\fullisp\resources\views/admin/access-points/index.blade.php ENDPATH**/ ?>