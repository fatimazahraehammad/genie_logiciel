{{-- Logo + nom de l'application. Usage : <x-brand /> ou <x-brand :href="route('admin.dashboard')" /> --}}
@props(['href' => url('/')])
<a href="{{ $href }}" {{ $attributes->class(['brand']) }}>
    <span class="brand__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"/></svg>
    </span>
    <span>
        <span class="brand__name">Services Étudiants</span>
        <span class="brand__sub">ENSA Tétouan</span>
    </span>
</a>