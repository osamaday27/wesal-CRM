@extends('layouts.master')

@section('title', 'الإشعارات')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="mdi mdi-bell-outline me-1"></i> الإشعارات</h5>
        </div>
        <div class="card-body">
            @forelse ($notifications as $n)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <strong>{{ $n->data['title'] ?? 'إشعار' }}</strong>
                        <small class="text-muted d-block">{{ $n->created_at?->diffForHumans() }}</small>
                    </div>
                    @if (! empty($n->data['url']))
                        <a href="{{ $n->data['url'] }}" class="btn btn-sm btn-outline-primary">تحميل</a>
                    @endif
                </div>
            @empty
                <p class="text-muted text-center my-4">لا توجد إشعارات.</p>
            @endforelse

            <div class="mt-3">{{ $notifications->links() }}</div>
        </div>
    </div>
</div>
@endsection
