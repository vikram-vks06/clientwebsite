@extends('layouts.admin')
@section('title','Client reviews')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><div class="small text-uppercase fw-bold text-primary">Website content</div><h1 class="h3 mb-1">Client reviews</h1><p class="text-secondary mb-0">Manage the testimonials displayed on each website.</p></div><a class="btn btn-primary" href="{{ route('admin.reviews.create') }}"><i class="fa-solid fa-plus me-2"></i>Add review</a></div>
@if(auth()->user()->user_type==='superadmin' && !$clientId)
<form method="get" class="card p-3 mb-3"><div class="d-flex flex-wrap gap-2 align-items-end"><div><label class="form-label" for="client_filter">Filter by client</label><select name="client_filter" id="client_filter" class="form-select"><option value="">All clients</option>@foreach($clients as $client)<option value="{{ $client->app_client_id }}" @selected($filter===$client->app_client_id)>{{ $client->name }}</option>@endforeach</select></div><button class="btn btn-outline-primary">Filter</button><a href="{{ route('admin.reviews.index') }}" class="btn btn-light">Clear</a></div></form>
@endif
<div class="card p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reviewer</th>@if(auth()->user()->user_type==='superadmin' && !$clientId)<th>Client</th>@endif<th>Review</th><th>Rating</th><th>Order</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($records as $record)
<tr><td><div class="d-flex align-items-center gap-2">@if($record->image)<img src="{{ $record->image_link_type===2 ? route('public-storage',['path'=>$record->image]) : $record->image }}" alt="" width="48" height="48" style="object-fit:cover;border-radius:50%">@else<i class="fa-solid fa-circle-user fs-3 text-secondary"></i>@endif<div><strong>{{ $record->name }}</strong><div class="small text-secondary">{{ $record->role }}</div></div></div></td>@if(auth()->user()->user_type==='superadmin' && !$clientId)<td>{{ $record->client?->name }}</td>@endif<td>{{ \Illuminate\Support\Str::limit($record->review,100) }}</td><td>{{ $record->rating }} / 5</td><td>{{ $record->sort_order }}</td><td><span class="badge {{ $record->is_active && $record->is_published ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $record->is_active && $record->is_published ? 'Published' : 'Hidden' }}</span></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reviews.edit',$record->id) }}">Edit</a><form class="d-inline" method="post" action="{{ route('admin.reviews.destroy',$record->id) }}" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
@empty
<tr><td colspan="7" class="text-center text-secondary py-4">No reviews found.</td></tr>
@endforelse
</tbody></table></div>{{ $records->links() }}</div>
@endsection
