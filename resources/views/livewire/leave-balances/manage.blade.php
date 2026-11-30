<div class="lv">
    @if (session()->has('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="ri-checkbox-circle-line fs-5"></i>{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="ri-error-warning-line fs-5"></i>{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        {{-- ================= Balance form ================= --}}
        <div class="col-xl-4">
            <form class="card mb-0" wire:submit.prevent="save">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="ri-{{ $leave_balance_id ? 'edit-2' : 'scales-3' }}-line text-primary fs-5"></i>
                    <h6 class="card-title mb-0">{{ $leave_balance_id ? __('leaves_trans.edit_balance') : __('leaves_trans.balance_form') }}</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="lb-employee">{{ __('leaves_trans.employee') }}</label>
                        <div class="lv-input-icon">
                            <i class="ri-user-search-line"></i>
                            <select id="lb-employee" class="form-select @error('employee_id') is-invalid @enderror" wire:model="employee_id" @disabled($leave_balance_id)>
                                <option value="">{{ __('leaves_trans.select_employee') }}</option>
                                @foreach ($employees as $e)
                                    <option value="{{ $e->id }}">{{ $e->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('employee_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="lb-year">{{ __('leaves_trans.year') }}</label>
                            <div class="lv-input-icon">
                                <i class="ri-calendar-line"></i>
                                <input id="lb-year" type="number" min="2000" max="2100" class="form-control @error('year') is-invalid @enderror" wire:model.defer="year">
                            </div>
                            @error('year') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="lb-shift">{{ __('leaves_trans.shift') }}</label>
                            <div class="lv-input-icon">
                                <i class="ri-time-line"></i>
                                <select id="lb-shift" class="form-select" wire:model.defer="shift_id">
                                    <option value="">—</option>
                                    @foreach ($shifts as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('shift_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="lb-total">{{ __('leaves_trans.total_days') }}</label>
                            <input id="lb-total" type="number" min="1" class="form-control @error('total_days') is-invalid @enderror" wire:model.lazy="total_days">
                            @error('total_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="lb-used">{{ __('leaves_trans.used_days') }}</label>
                            <input id="lb-used" type="number" min="0" class="form-control @error('used_days') is-invalid @enderror" wire:model.lazy="used_days">
                            @error('used_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="lb-annual"><i class="{{ \App\Models\Leave::TYPE_ICONS['annual'] }}" style="color: var(--lv-annual)"></i> {{ __('leaves_trans.annual_days') }}</label>
                            <input id="lb-annual" type="number" min="0" class="form-control @error('annual_days') is-invalid @enderror" wire:model.defer="annual_days">
                            @error('annual_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="lb-casual"><i class="{{ \App\Models\Leave::TYPE_ICONS['casual'] }}" style="color: var(--lv-casual)"></i> {{ __('leaves_trans.casual_days') }}</label>
                            <input id="lb-casual" type="number" min="0" class="form-control @error('casual_days') is-invalid @enderror" wire:model.defer="casual_days">
                            @error('casual_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="lv-summary d-flex justify-content-between align-items-center">
                        <span class="fw-semibold"><i class="ri-hourglass-line text-primary"></i> {{ __('leaves_trans.remaining_days') }}</span>
                        <span class="lv-days-big fs-3">{{ $remaining_days }}</span>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end bg-white">
                    <button type="button" class="btn btn-light" wire:click="resetForm"><i class="ri-refresh-line align-middle"></i> {{ __('leaves_trans.reset') }}</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <i class="ri-save-3-line align-middle"></i> {{ __('leaves_trans.save') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- ================= Balances table ================= --}}
        <div class="col-xl-8">
            <div class="card mb-0">
                <div class="card-header">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <h6 class="card-title mb-0"><i class="ri-team-line text-primary"></i> {{ __('leaves_trans.balances_list') }}</h6>
                        </div>
                        <div class="col-md-5 col-8">
                            <div class="lv-input-icon">
                                <i class="ri-search-line"></i>
                                <input type="search" class="form-control" placeholder="{{ __('leaves_trans.search_ph') }}" wire:model.debounce.400ms="search">
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <select class="form-select" wire:model="perPage" aria-label="{{ __('leaves_trans.per_page') }}">
                                @foreach ([10, 25, 50, 100] as $n)
                                    <option value="{{ $n }}">{{ $n }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('leaves_trans.employee') }}</th>
                                @foreach (['year' => 'year', 'total_days' => 'allowed', 'used_days' => 'used', 'remaining_days' => 'remaining'] as $field => $label)
                                    <th class="lv-sort" wire:click="sortBy('{{ $field }}')">
                                        {{ __('leaves_trans.' . $label) }}
                                        <i class="ri-arrow-{{ $sortField === $field ? ($sortDirection === 'asc' ? 'up' : 'down') : 'up-down' }}-line"></i>
                                    </th>
                                @endforeach
                                <th>{{ __('leaves_trans.usage') }}</th>
                                <th class="text-end">{{ __('leaves_trans.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($items as $item)
                            @php
                                $name = $item->employee?->full_name ?? '-';
                                $pct  = $item->total_days ? min(100, round(($item->used_days / $item->total_days) * 100)) : 0;
                            @endphp
                            <tr wire:key="bal-{{ $item->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="lv-avatar lv-tone-primary">{{ mb_substr($name, 0, 1) }}</span>
                                        <div>
                                            <div class="fw-bold">{{ $name }}</div>
                                            <small class="text-muted"><i class="ri-time-line"></i> {{ $item->employee?->shift?->name ?? '—' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->year }}</td>
                                <td>{{ $item->total_days }}</td>
                                <td>{{ $item->used_days }}</td>
                                <td>
                                    <strong>{{ $item->remaining_days }}</strong>
                                    <div class="small text-muted">
                                        <span class="lv-tone-annual" style="background:none"><i class="{{ \App\Models\Leave::TYPE_ICONS['annual'] }}"></i> {{ $item->annual_days }}</span>
                                        · <span class="lv-tone-casual" style="background:none"><i class="{{ \App\Models\Leave::TYPE_ICONS['casual'] }}"></i> {{ $item->casual_days }}</span>
                                    </div>
                                </td>
                                <td style="min-width: 110px;">
                                    <div class="small text-muted mb-1">{{ $pct }}%</div>
                                    <div class="progress"><div class="progress-bar {{ $pct >= 80 ? 'bg-danger' : ($pct >= 50 ? 'bg-warning' : '') }}" style="width: {{ $pct }}%"></div></div>
                                </td>
                                <td class="text-end">
                                    <div class="lv-actions">
                                        <button class="btn btn-soft-primary" title="{{ __('leaves_trans.edit') }}" wire:click="edit({{ $item->id }})"><i class="ri-pencil-line"></i></button>
                                        <button class="btn btn-soft-danger" title="{{ __('leaves_trans.delete') }}"
                                                onclick="confirm(@js(__('leaves_trans.confirm_delete'))) || event.stopImmediatePropagation()"
                                                wire:click="delete({{ $item->id }})"><i class="ri-delete-bin-6-line"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="lv-empty"><i class="ri-scales-3-line"></i>{{ __('leaves_trans.no_balances') }}</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($items->hasPages())
                    <div class="card-footer bg-white">{{ $items->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
