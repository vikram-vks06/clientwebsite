@php($visible=$canShowModule($item))
@if($visible)
    @if($item->children->isNotEmpty())
        @php($menuId='moduleTree'.$item->id)
        <button class="side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $menuId }}" aria-expanded="{{ request()->routeIs('admin.*')?'true':'false' }}"><i class="fa-solid {{ $item->icon ?: 'fa-cubes' }}"></i>{{ $item->name }}<i class="fa-solid fa-chevron-down chevron"></i></button>
        <div class="collapse show" id="{{ $menuId }}"><div class="subnav">
            @if($item->route_name&&\Illuminate\Support\Facades\Route::has($item->route_name))<a class="{{ request()->routeIs(str_replace('.index','.*',$item->route_name))?'active':'' }}" href="{{ route($item->route_name) }}"><i class="fa-solid {{ $item->icon ?: 'fa-cubes' }}"></i>{{ $item->name }}</a>@endif
            @foreach($item->children as $child)@include('layouts.admin-module-nav',['item'=>$child,'canShowModule'=>$canShowModule])@endforeach
        </div></div>
    @elseif($item->route_name&&\Illuminate\Support\Facades\Route::has($item->route_name))
        <a class="{{ request()->routeIs(str_replace('.index','.*',$item->route_name))?'active':'' }}" href="{{ route($item->route_name) }}"><i class="fa-solid {{ $item->icon ?: 'fa-cube' }}"></i>{{ $item->name }}</a>
    @endif
@endif
