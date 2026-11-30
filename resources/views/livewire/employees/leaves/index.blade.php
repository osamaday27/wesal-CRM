<div class="lv">
    @if (session()->has('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="ri-checkbox-circle-line fs-5"></i>{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="ri-error-warning-line fs-5"></i>{{ session('error') }}</div>
    @endif

    {{-- Stat tiles (click to filter) --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['key' => '',         'tone' => 'primary',  'icon' => 'ri-stack-line',            'label' => __('leaves_trans.total'),    'value' => $stats['total']],
            ['key' => 'pending',  'tone' => 'pending',  'icon' => 'ri-time-line',             'label' => __('leaves_trans.pending'),  'value' => $stats['pending']],
            ['key' => 'approved', 'tone' => 'approved', 'icon' => 'ri-checkbox-circle-line',  'label' => __('leaves_trans.approved'), 'value' => $stats['approved']],
            ['key' => 'rejected', 'tone' => 'rejected', 'icon' => 'ri-close-circle-line',     'label' => __('leaves_trans.rejected'), 'value' => $stats['rejected']],
        ] as $tile)
            <div class="col-xl-3 col-6">
                <button type="button" class="lv-stat w-100 text-start {{ $filterStatus === $tile['key'] ? 'border-primary' : '' }}"
                        wire:click="$set('filterStatus', '{{ $tile['key'] }}')">
                    <span class="lv-icon lv-tone-{{ $tile['tone'] }}"><i class="{{ $tile['icon'] }}"></i></span>
                    <span>
                        <span class="lv-stat-value d-block">{{ $tile['value'] }}</span>
                        <span class="lv-stat-label">{{ $tile['label'] }}</span>
                    </span>
                </button>
            </div>
        @endforeach
    </div>

    <div class="card mb-0">
        {{-- Filters --}}
        <div class="card-header">
            <div class="row g-2 align-items-center">
                <div class="col-lg-5">
                    <div class="lv-input-icon">
                        <i class="ri-search-line"></i>
                        <input type="search" class="form-control" placeholder="{{ __('leaves_trans.search_ph') }}" wire:model.debounce.400ms="search">
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="lv-input-icon">
                        <i class="ri-filter-3-line"></i>
                        <select class="form-select" wire:model="filterStatus">
                            <option value="">{{ __('leaves_trans.all_statuses') }}</option>
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}">{{ __('leaves_trans.statuses.' . $s) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="lv-input-icon">
                        <i class="ri-price-tag-3-line"></i>
                        <select class="form-select" wire:model="filterType">
                            <option value="">{{ __('leaves_trans.all_types') }}</option>
                            @foreach ($types as $t)
                                <option value="{{ $t }}">{{ __('leaves_trans.types.' . $t) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-lg-1 text-end">
                    <span wire:loading class="spinner-border spinner-border-sm text-primary"></span>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>{{ __('leaves_trans.employee') }}</th>
                        <th>{{ __('leaves_trans.leave_type') }}</th>
                        <th>{{ __('leaves_trans.period') }}</th>
                        <th>{{ __('leaves_trans.reason') }}</th>
                        <th>{{ __('leaves_trans.status') }}</th>
                        <th>{{ __('leaves_trans.remaining') }}</th>
                        <th class="text-end">{{ __('leaves_trans.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($leaves as $leave)
                    @php
                        $b      = $balances[$leave->employee_id] ?? null; // pre-loaded hash map (no N+1)
                        $name   = $leave->employee?->full_name ?? '-';
                        $own    = auth()->user()->employee_id && (int) auth()->user()->employee_id === (int) $leave->employee_id;
                        $usePct = $b && $b->total_days ? min(100, round(($b->used_days / $b->total_days) * 100)) : 0;
                    @endphp
                    <tr wire:key="leave-{{ $leave->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="lv-avatar lv-tone-{{ $leave->leave_type }}">{{ mb_substr($name, 0, 1) }}</span>
                                <div>
                                    <div class="fw-bold">{{ $name }}</div>
                                    <small class="text-muted">{{ $leave->employee?->job_title }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="lv-pill lv-tone-{{ $leave->leave_type }}">
                                <i class="{{ \App\Models\Leave::TYPE_ICONS[$leave->leave_type] ?? 'ri-calendar-line' }}"></i>
                                {{ __('leaves_trans.types.' . $leave->leave_type) }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-semibold small"><i class="ri-calendar-line text-muted"></i> {{ $leave->start_date?->format('Y-m-d') }} → {{ $leave->end_date?->format('Y-m-d') }}</div>
                            <small class="text-muted">{{ $leave->days_count }} {{ $leave->days_count > 2 && $leave->days_count < 11 ? __('leaves_trans.days') : __('leaves_trans.day') }}</small>
                        </td>
                        <td class="text-muted small" style="max-width: 220px;"><span class="text-truncate-2">{{ $leave->reason ?: '—' }}</span></td>
                        <td>
                            <span class="lv-pill lv-tone-{{ $leave->status }}">
                                <i class="{{ \App\Models\Leave::STATUS_ICONS[$leave->status] ?? 'ri-question-line' }}"></i>
                                {{ __('leaves_trans.statuses.' . $leave->status) }}
                            </span>
                        </td>
                        <td style="min-width: 120px;">
                            @if ($b)
                                <div class="d-flex justify-content-between small"><strong>{{ $b->remaining_days }}</strong><span class="text-muted">/ {{ $b->total_days }}</span></div>
                                <div class="progress mt-1"><div class="progress-bar" style="width: {{ $usePct }}%"></div></div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="lv-actions">
                                @if ($leave->status === 'pending')
                                    @if ($canApprove)
                                        <button class="btn btn-soft-success" title="{{ __('leaves_trans.approve') }}" wire:click="approve({{ $leave->id }})">
                                            <i class="ri-check-line"></i>
                                        </button>
                                        <button class="btn btn-soft-danger" title="{{ __('leaves_trans.reject') }}"
                                                onclick="confirm(@js(__('leaves_trans.confirm_reject'))) || event.stopImmediatePropagation()"
                                                wire:click="reject({{ $leave->id }})">
                                            <i class="ri-close-line"></i>
                                        </button>
                                    @endif
                                    @if ($canApprove || $own)
                                        <button class="btn btn-soft-secondary" title="{{ __('leaves_trans.cancel') }}"
                                                onclick="confirm(@js(__('leaves_trans.confirm_cancel'))) || event.stopImmediatePropagation()"
                                                wire:click="cancel({{ $leave->id }})">
                                            <i class="ri-forbid-line"></i>
                                        </button>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="lv-empty"><i class="ri-calendar-close-line"></i>{{ __('leaves_trans.empty') }}</div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($leaves->hasPages())
            <div class="card-footer bg-white">{{ $leaves->links() }}</div>
        @endif
    </div>
</div>
