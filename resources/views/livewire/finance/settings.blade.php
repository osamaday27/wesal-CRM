<div>
    <h5 class="fw-bold mb-3">{{ __('settings_trans.finance_settings_group') }}</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <a href="{{ route('finance.accounts.manage') }}" class="card settings-card h-100 mb-0 text-reset">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="settings-icon soft-primary"><i class="mdi mdi-bank-outline"></i></span>
                    <div>
                        <h6 class="mb-1 fw-bold">{{ __('settings_trans.accounts') }}</h6>
                        <small class="text-muted">{{ __('settings_trans.Go_to_settings_now') }}</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('finance.items.index') }}" class="card settings-card h-100 mb-0 text-reset">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="settings-icon soft-info"><i class="mdi mdi-format-list-bulleted"></i></span>
                    <div>
                        <h6 class="mb-1 fw-bold">{{ __('settings_trans.items') }}</h6>
                        <small class="text-muted">{{ __('settings_trans.Go_to_settings_now') }}</small>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>
