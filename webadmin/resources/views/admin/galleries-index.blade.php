@extends('layouts.admin')
@section('title','Gallery')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-uppercase fw-bold text-primary mb-1">Website content</div>
        <h1 class="h3 mb-1">Gallery</h1>
        <p class="text-secondary mb-0">Manage the images shown in your website gallery.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('admin.galleries.create') }}"><i class="fa-solid fa-plus me-2"></i>Add image</a>
</div>

<div class="card p-3 p-lg-4">
    <div class="table-responsive">
        <table class="table align-middle data-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Title</th>
                    @if(auth()->user()->user_type==='superadmin'&&!$clientId)<th>Company</th>@endif
                    <th>Alt text</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $gallery)
                    @php
                        $imageUrl = $gallery->image_link_type === 2
                            ? route('public-storage', ['path' => $gallery->image])
                            : $gallery->image;
                    @endphp
                    <tr>
                        <td><img src="{{ $imageUrl }}" alt="{{ $gallery->alt_text ?: $gallery->title }}" loading="lazy" style="width:76px;height:60px;object-fit:cover;border-radius:.75rem;background:#f3f6fb"></td>
                        <td class="fw-semibold">{{ $gallery->title }}</td>
                        @if(auth()->user()->user_type==='superadmin'&&!$clientId)<td>{{ $gallery->client?->name ?? '—' }}</td>@endif
                        <td>{{ $gallery->alt_text ?: '—' }}</td>
                        <td>{{ $gallery->sort_order }}</td>
                        <td><span class="badge {{ $gallery->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $gallery->is_active?'Active':'Hidden' }}</span></td>
                        <td>{{ $gallery->updated_at?->format('M j, Y') }}</td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.galleries.edit',$gallery->id) }}" aria-label="Edit {{ $gallery->title }}"><i class="fa-solid fa-pen"></i></a>
                            <form class="d-inline" method="post" action="{{ route('admin.galleries.destroy',$gallery->id) }}" onsubmit="return confirm('Delete this gallery image?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $gallery->title }}"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ auth()->user()->user_type==='superadmin'&&!$clientId?8:7 }}" class="text-center text-secondary py-5"><i class="fa-regular fa-images d-block fs-3 mb-2"></i>No gallery images yet. Add an image to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
