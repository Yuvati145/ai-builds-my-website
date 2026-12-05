@extends('layouts.app')
@section('title', 'Building ' . $business->name)

@section('content')
<main class="mx-auto flex min-h-screen max-w-xl flex-col justify-center px-5"
      x-data="{
          status: '{{ $business->status }}', message: @js($business->progress_message ?? 'Starting…'), error: @js($business->error),
          init() { this.poll(); setInterval(() => this.poll(), 2500); },
          async poll() {
              if (this.status === 'ready') return;
              try {
                  const r = await fetch('{{ route('builder.status', $business->edit_token) }}', { headers: { Accept: 'application/json' } });
                  const d = await r.json();
                  this.status = d.status; this.message = d.message; this.error = d.error;
                  if (d.status === 'ready') window.location = '{{ route('builder.edit', $business->edit_token) }}';
              } catch (e) {}
          }
      }">
    <h1 class="display text-3xl font-bold">Building the website for {{ $business->name }}</h1>

    <div x-show="status !== 'failed'" class="mt-6">
        <div class="h-2 overflow-hidden rounded-full bg-stone-200"><div class="h-full w-1/3 animate-pulse rounded-full bg-indigo-700"></div></div>
        <p class="mt-3 text-stone-700" x-text="message" aria-live="polite"></p>
        <p class="mt-1 text-sm text-stone-500">This usually takes 30 to 90 seconds. You can leave this page open.</p>
    </div>

    <div x-show="status === 'failed'" x-cloak class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-900">
        <p class="font-semibold">The website could not be generated.</p>
        <p class="mt-1 text-sm" x-text="error"></p>
        <form method="POST" action="{{ route('builder.regenerate', $business->edit_token) }}" class="mt-4">
            @csrf
            <input type="hidden" name="refresh_research" value="1">
            <button class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Try again</button>
        </form>
    </div>
</main>
@endsection
