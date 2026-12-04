@extends('layouts.profile_layout')

@section('profile_content')
<div class="grid grid-cols-12 gap-5">
    @forelse ($portofolios as $karya)
        <div class="col-span-12 sm:col-span-6 lg:col-span-4 flex flex-col gap-3">
            <img src="{{ $karya->image_url }}" alt="{{ $karya->title }}" class="w-full h-56 object-cover rounded-3xl">
            <span class="font-bold wrap-break-word">{{ $karya->title }}</span>
        </div>
    @empty
        <div class="col-span-full flex flex-col w-full justify-center items-center pt-10 gap-5">
            @if ($isOwner)
                <span>Kamu belum upload portofolio apapun</span>
            @else
                <span class="text-slate-muted">Artist ini belum mengunggah portofolio.</span>
            @endif
            <img src="{{ asset('images/cry_chibi.png') }}" alt="" class="w-20">
        </div>
    @endforelse
</div>
@endsection
