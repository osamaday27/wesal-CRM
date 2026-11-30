<div class="lv">
    @if (session()->has('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="ri-checkbox-circle-line fs-5"></i>{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="ri-error-warning-line fs-5"></i>{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        {{-- ================= Form ================= --}}
        <div class="col-xl-8">
            <form class="card mb-0" wire:submit.prevent="saveLeave">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="ri-{{ $leave_id ? 'edit-2' : 'calendar-check' }}-line text-primary fs-5"></i>
                    <h6 class="card-title mb-0">{{ $leave_id ? __('leaves_trans.edit_request') : __('leaves_trans.new_request') }}</h6>
                </div>
                <div class="card-body">

                    {{-- Employee & shift (HR only) --}}
                    @if ($canFileForOthers)
                        <div class="lv-section-title"><i class="ri-user-3-line"></i> {{ __('leaves_trans.employee') }}</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-7">
                                <label class="form-label" for="lv-employee">{{ __('leaves_trans.employee') }}</label>
                                <div class="lv-input-icon">
                                    <i class="ri-user-search-line"></i>
                                    <select id="lv-employee" class="form-select @error('leave_employee_id') is-invalid @enderror" wire:model="leave_employee_id">
                                        <option value="">{{ __('leaves_trans.select_employee') }}</option>
                                        @foreach ($employees as $e)
                                            <option value="{{ $e->id }}">{{ $e->full_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('leave_employee_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="lv-shift">{{ __('leaves_trans.shift') }}</label>
                                <div class="lv-input-icon">
                                    <i class="ri-time-line"></i>
                                    <select id="lv-shift" class="form-select" wire:model.defer="leave_shift_id">
                                        <option value="">{{ __('leaves_trans.select_shift') }}</option>
                                        @foreach ($shifts as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('leave_shift_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    @endif

                    {{-- Leave type --}}
                    <div class="lv-section-title"><i class="ri-list-check-2"></i> {{ __('leaves_trans.leave_type') }}</div>
                    <div class="lv-type-grid mb-4" role="radiogroup" aria-label="{{ __('leaves_trans.leave_type') }}">
                        @foreach ($types as $type)
                            <button type="button" role="radio" aria-checked="{{ $leave_type === $type ? 'true' : 'false' }}"
                                    wire:click="setType('{{ $type }}')"
                                    class="lv-type lv-tone-{{ $type }} {{ $leave_type === $type ? 'is-active' : '' }}">
                                <i class="ri-checkbox-circle-fill lv-check"></i>
                                <span class="lv-icon lv-tone-{{ $type }}"><i class="{{ \App\Models\Leave::TYPE_ICONS[$type] }}"></i></span>
                                <span class="lv-type-name">{{ __('leaves_trans.types.' . $type) }}</span>
                                <span class="lv-type-hint">{{ __('leaves_trans.type_hints.' . $type) }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('leave_type') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

                    {{-- Dates --}}
                    <div class="lv-section-title"><i class="ri-calendar-2-line"></i> {{ __('leaves_trans.period') }}</div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label" for="lv-from">{{ __('leaves_trans.from') }}</label>
                            <div class="lv-input-icon">
                                <i class="ri-calendar-event-line"></i>
                                <input id="lv-from" type="date" class="form-control @error('start_date') is-invalid @enderror" wire:model="leave_start_date">
                            </div>
                            @error('start_date') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="lv-to">{{ __('leaves_trans.to') }}</label>
                            <div class="lv-input-icon">
                                <i class="ri-calendar-check-line"></i>
                                <input id="lv-to" type="date" class="form-control @error('end_date') is-invalid @enderror" wire:model="leave_end_date"
                                       min="{{ $leave_start_date }}">
                            </div>
                            @error('end_date') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- Reason --}}
                    <div class="mb-4">
                        <label class="form-label" for="lv-reason"><i class="ri-chat-3-line text-primary"></i> {{ __('leaves_trans.reason') }}</label>
                        <textarea id="lv-reason" class="form-control" rows="3" maxlength="255" placeholder="{{ __('leaves_trans.reason_ph') }}" wire:model.defer="reason"></textarea>
                        @error('reason') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    {{-- Status (HR only) --}}
                    @if ($canApprove)
                        <div class="mb-2">
                            <label class="form-label d-block">{{ __('leaves_trans.status') }}</label>
                            <div class="btn-group" role="group">
                                @foreach (['pending', 'approved'] as $st)
                                    <input type="radio" class="btn-check" id="lv-st-{{ $st }}" value="{{ $st }}" wire:model.defer="leave_status">
                                    <label class="btn btn-outline-{{ $st === 'approved' ? 'success' : 'warning' }}" for="lv-st-{{ $st }}">
                                        <i class="{{ \App\Models\Leave::STATUS_ICONS[$st] }} align-middle"></i> {{ __('leaves_trans.statuses.' . $st) }}
                                    </label>
                                @endforeach
                            </div>
                            <div class="form-text">{{ __('leaves_trans.hr_status_hint') }}</div>
                        </div>
                    @endif
                </div>

                <div class="card-footer d-flex gap-2 justify-content-end bg-white">
                    <button type="button" class="btn btn-light" wire:click="resetForm">
                        <i class="ri-refresh-line align-middle"></i> {{ __('leaves_trans.reset') }}
                    </button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveLeave">
                        <span wire:loading.remove wire:target="saveLeave"><i class="ri-send-plane-line align-middle"></i></span>
                        <span wire:loading wire:target="saveLeave" class="spinner-border spinner-border-sm"></span>
                        {{ $leave_id ? __('leaves_trans.save') : __('leaves_trans.submit') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- ================= Live summary ================= --}}
        <div class="col-xl-4">
            <div class="card mb-0" style="position: sticky; top: 90px;">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="ri-file-chart-line text-primary fs-5"></i>
                    <h6 class="card-title mb-0">{{ __('leaves_trans.summary') }}</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div class="text-muted small fw-semibold">{{ __('leaves_trans.days_requested') }}</div>
                            <div class="lv-days-big">{{ $days ?? '—' }}</div>
                        </div>
                        <span class="lv-pill lv-tone-{{ $leave_type }}">
                            <i class="{{ \App\Models\Leave::TYPE_ICONS[$leave_type] ?? 'ri-calendar-line' }}"></i> {{ __('leaves_trans.types.' . $leave_type) }}
                        </span>
                    </div>

                    @if ($balance)
                        <div class="lv-summary">
                            <div class="text-muted small fw-bold mb-1"><i class="ri-wallet-3-line"></i> {{ __('leaves_trans.my_balance') }} ({{ $year }})</div>
                            <div class="lv-summary-row"><span>{{ __('leaves_trans.annual_left') }}</span><strong>{{ $balance->annual_days }} {{ __('leaves_trans.day') }}</strong></div>
                            <div class="lv-summary-row"><span>{{ __('leaves_trans.casual_left') }}</span><strong>{{ $balance->casual_days }} {{ __('leaves_trans.day') }}</strong></div>
                            <div class="lv-summary-row"><span>{{ __('leaves_trans.remaining') }}</span><strong>{{ $balance->remaining_days }} / {{ $balance->total_days }}</strong></div>
                            @if ($consumes && $days)
                                <div class="lv-summary-row">
                                    <span>{{ __('leaves_trans.after_request') }}</span>
                                    <strong class="{{ $afterType < 0 ? 'text-danger' : 'text-success' }}">{{ $afterType }} {{ __('leaves_trans.day') }}</strong>
                                </div>
                            @endif
                            @php $usedPct = $balance->total_days ? min(100, round(($balance->used_days / $balance->total_days) * 100)) : 0; @endphp
                            <div class="progress mt-2"><div class="progress-bar" style="width: {{ $usedPct }}%"></div></div>
                        </div>
                    @else
                        <div class="alert alert-warning d-flex gap-2 mb-0 small">
                            <i class="ri-information-line fs-5"></i> {{ __('leaves_trans.no_balance') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
