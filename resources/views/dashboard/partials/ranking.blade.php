<div class="card st-ranking h-100" id="ranking-{{ $key }}" data-ranking="{{ $key }}">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h3 class="card-title mb-0">{{ $title }}</h3>
        <input type="search" class="form-control form-control-sm st-ranking-search" data-role="search" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="st-rank-col">#</th>
                        <th>{{ $label }}</th>
                        <th class="text-end st-sortable" data-sort="orders_count" role="button">{{ __('dashboard.panel.orders_count') }}</th>
                        <th class="text-end st-sortable" data-sort="quantity" role="button">{{ __('dashboard.panel.quantity') }}</th>
                        <th class="text-end st-sortable" data-sort="revenue" role="button">{{ __('dashboard.panel.revenue') }}</th>
                    </tr>
                </thead>
                <tbody data-role="rows"></tbody>
            </table>
        </div>
        <div class="text-center text-secondary py-4 d-none" data-role="status"></div>
    </div>
    <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="text-secondary small" data-role="page-info"></span>
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary" data-role="prev">{{ __('dashboard.panel.previous') }}</button>
            <button type="button" class="btn btn-outline-secondary" data-role="next">{{ __('dashboard.panel.next') }}</button>
        </div>
    </div>
</div>
