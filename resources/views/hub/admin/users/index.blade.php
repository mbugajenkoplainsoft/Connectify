@extends('layouts.app')

@section('title', 'Manage Users • Admin • '.config('app.name'))
@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-5xl mx-auto relative z-10">

    {{-- Back --}}
    <a href="{{ route('hub.admin.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        ← Back to Admin Panel
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">MANAGE USERS</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ $users->count() }} registered users</p>
    </div>

    {{-- Flash messages --}}
    @if(session('status'))
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in">
            <p class="font-subheader text-green-700 text-sm">
                @switch(session('status'))
                    @case('user-updated')  ✅ User updated successfully. @break
                    @case('user-deleted')  🗑️ User deleted. @break
                    @case('user-restricted') 🔒 User access restricted. @break
                    @case('user-unrestricted') 🔓 Restriction removed. @break
                    @default {{ session('status') }}
                @endswitch
            </p>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50 animate-fade-in">
            @foreach($errors->all() as $error)
                <p class="font-subheader text-red-600 text-sm">⚠️ {{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- User list --}}
    <div class="space-y-3">
        @forelse($users as $user)
            <div class="card-y2k animate-fade-in" style="animation-delay: {{ $loop->index * 30 }}ms"
                 x-data="{ restrictOpen: false, days: 7 }">

                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    {{-- Avatar + info --}}
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-header text-lg shrink-0"
                             style="background: linear-gradient(135deg, #4421F5, #D625FA)">
                            {{ strtoupper(substr($user->fname, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-subheader text-y2k text-sm truncate">{{ $user->fname }} {{ $user->lname }}</p>
                                @if($user->is_admin)
                                    <span class="px-1.5 py-0.5 bg-y2k/20 border border-y2k/40 rounded-y2k-full text-xs font-subheader text-y2k">Admin</span>
                                @endif
                                @if($user->isRestricted())
                                    <span class="px-1.5 py-0.5 bg-red-100 border border-red-300 rounded-y2k-full text-xs font-subheader text-red-600">
                                        Restricted until {{ $user->restricted_until->format('M j, Y') }}
                                    </span>
                                @endif
                            </div>
                            <p class="font-sans text-y2k-violet/60 text-xs">{{ $user->email }}</p>
                            <p class="font-sans text-y2k-violet/40 text-xs">Joined {{ $user->created_at->format('M j, Y') }}</p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <a href="{{ route('hub.admin.users.edit', $user) }}"
                           class="px-3 py-1.5 text-xs font-subheader text-y2k border border-y2k/40 rounded-y2k hover:bg-y2k/10 transition">
                            ✏️ Edit
                        </a>

                        @if($user->isRestricted())
                            <form action="{{ route('hub.admin.users.unrestrict', $user) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 text-xs font-subheader text-green-600 border border-green-400/50 rounded-y2k hover:bg-green-50 transition">
                                    🔓 Unrestrict
                                </button>
                            </form>
                        @else
                            <button @click="restrictOpen = !restrictOpen"
                                    class="px-3 py-1.5 text-xs font-subheader text-amber-600 border border-amber-400/50 rounded-y2k hover:bg-amber-50 transition">
                                🔒 Restrict
                            </button>
                        @endif

                        @if($user->id !== Auth::id())
                            <form action="{{ route('hub.admin.users.delete', $user) }}" method="POST"
                                  x-data="{ confirming: false }" class="inline">
                                @csrf @method('DELETE')
                                <button type="button" x-show="!confirming" @click="confirming = true"
                                        class="px-3 py-1.5 text-xs font-subheader text-red-500 border border-red-400/40 rounded-y2k hover:bg-red-50 transition">
                                    🗑️ Delete
                                </button>
                                <div x-show="confirming" class="flex items-center gap-1">
                                    <span class="text-xs font-sans text-red-500">Sure?</span>
                                    <button type="submit"
                                            class="px-2 py-1 text-xs font-subheader text-white bg-red-500 rounded-y2k hover:bg-red-600 transition">
                                        Yes
                                    </button>
                                    <button type="button" @click="confirming = false"
                                            class="px-2 py-1 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">
                                        No
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Restrict form (collapsible) --}}
                <div x-show="restrictOpen" x-transition class="mt-4 pt-4 border-t border-y2k-violet/10">
                    <form action="{{ route('hub.admin.users.restrict', $user) }}" method="POST"
                          class="flex flex-wrap items-center gap-3">
                        @csrf
                        <label class="font-subheader text-y2k-violet/70 text-xs">Restrict for:</label>
                        <select name="days" x-model="days"
                                class="px-3 py-1.5 text-sm font-sans bg-white/70 border border-y2k-violet/30 rounded-y2k focus:outline-none focus:border-y2k-violet/60">
                            <option value="1">1 day</option>
                            <option value="3">3 days</option>
                            <option value="7" selected>1 week</option>
                            <option value="14">2 weeks</option>
                            <option value="30">1 month</option>
                        </select>
                        <button type="submit"
                                class="px-4 py-1.5 text-xs font-subheader text-white bg-amber-500 rounded-y2k hover:bg-amber-600 transition">
                            Apply Restriction
                        </button>
                        <button type="button" @click="restrictOpen = false"
                                class="px-3 py-1.5 text-xs font-subheader text-y2k-violet/60 border border-y2k-violet/20 rounded-y2k hover:bg-white/40 transition">
                            Cancel
                        </button>
                    </form>
                </div>

            </div>
        @empty
            <div class="card-y2k text-center py-12">
                <p class="font-subheader text-y2k-violet/50">No users found.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
