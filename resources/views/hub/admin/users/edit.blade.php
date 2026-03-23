@extends('layouts.app')

@section('title', 'Edit User • Admin • '.config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.admin.users') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        ← Back to Users
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">EDIT USER</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ $user->fname }} {{ $user->lname }}</p>
    </div>

    <div class="card-y2k animate-fade-in" style="animation-delay:100ms">
        <form action="{{ route('hub.admin.users.update', $user) }}" method="POST" class="space-y-5">
            @csrf @method('PATCH')

            {{-- First Name --}}
            <div>
                <label class="block font-subheader text-y2k-violet text-sm mb-1">First Name</label>
                <input type="text" name="fname" value="{{ old('fname', $user->fname) }}" required maxlength="255"
                       class="w-full px-4 py-2.5 font-sans text-sm bg-white/70 border rounded-y2k focus:outline-none focus:border-y2k-violet/60 {{ $errors->has('fname') ? 'border-red-400' : 'border-y2k-violet/30' }}">
                @error('fname')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Last Name --}}
            <div>
                <label class="block font-subheader text-y2k-violet text-sm mb-1">Last Name</label>
                <input type="text" name="lname" value="{{ old('lname', $user->lname) }}" maxlength="255"
                       class="w-full px-4 py-2.5 font-sans text-sm bg-white/70 border rounded-y2k focus:outline-none focus:border-y2k-violet/60 {{ $errors->has('lname') ? 'border-red-400' : 'border-y2k-violet/30' }}">
                @error('lname')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label class="block font-subheader text-y2k-violet text-sm mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full px-4 py-2.5 font-sans text-sm bg-white/70 border rounded-y2k focus:outline-none focus:border-y2k-violet/60 {{ $errors->has('email') ? 'border-red-400' : 'border-y2k-violet/30' }}">
                @error('email')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Admin role --}}
            <div class="flex items-center gap-3 p-3 bg-y2k/5 border border-y2k/20 rounded-y2k">
                <input type="checkbox" name="is_admin" id="is_admin" value="1"
                       {{ old('is_admin', $user->is_admin) ? 'checked' : '' }}
                       class="w-4 h-4 rounded accent-y2k">
                <div>
                    <label for="is_admin" class="font-subheader text-y2k text-sm cursor-pointer">Admin (is_admin = 1)</label>
                    <p class="font-sans text-y2k-violet/50 text-xs">Grants access to the admin panel and all admin features</p>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('hub.admin.users') }}"
                   class="px-5 py-2.5 font-subheader text-sm text-y2k-violet/70 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">
                    Cancel
                </a>
                <button type="submit" class="btn-gradient px-6 py-2.5 text-sm">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
