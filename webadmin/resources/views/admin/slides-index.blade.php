@extends('layouts.admin')
@section('title','Hero slides')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><span class="small text-uppercase text-primary fw-bold">Website content</span><h1 class="h3 mb-1">Hero slider</h1><p class="text-secondary mb-0">Manage every slide shown in the home page hero.</p></div>
    <a class="btn btn-primary" href="{{ route('admin.slides.create') }}"><i class="fa-solid fa-plus me-2"></i>Add slide</a>
</div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Slide</th><th>Content</th><th>Order</th><th>Website status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($records as $slide)
        <tr>
            <td style="width:110px">@if($slide->image)<img src="{{ $slide->image_link_type === 2 ? route('public-storage',['path'=>$slide->image]) : $slide->image }}" alt="{{ $slide->image_alt }}" class="rounded" style="width:88px;height:62px;object-fit:cover">@else<span class="text-secondary">No image</span>@endif</td>
            <td><strong>{{ $slide->title }}</strong>
                @if($slide->highlight)<div class="text-secondary">{{ $slide->highlight }}</div>@endif
                @if($slide->eyebrow)<small class="text-secondary">{{ $slide->eyebrow }}</small>@endif
            </td>
            <td>{{ $slide->sort_order }}</td>
            <td><span class="badge {{ $slide->is_active&&$slide->is_published?'text-bg-success':'text-bg-secondary' }}">{{ $slide->is_active&&$slide->is_published?'Live':'Hidden' }}</span></td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.slides.edit',$slide->id) }}">Edit</a><form class="d-inline" method="post" action="{{ route('admin.slides.destroy',$slide->id) }}" onsubmit="return confirm('Delete this slide?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td>
        </tr>
    @empty
        <tr><td colspan="5" class="py-5 text-center text-secondary">No hero slides yet. Add a slide to build the home page slider.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $records->links() }}</div>
@endsection
