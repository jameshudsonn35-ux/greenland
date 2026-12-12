<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component
{
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Make it yours')" :subheading="__('Choose the look that feels right. Your preference applies across Greenland.')">
        <div class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="theme-title">
                <div class="mb-5">
                    <h2 id="theme-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Color theme') }}</h2>
                    <p class="mt-1 text-sm leading-5 text-muted">{{ __('Choose a theme or let your device decide automatically.') }}</p>
                </div>

                <flux:radio.group x-data variant="cards" x-model="$flux.appearance" class="grid w-full grid-cols-1 gap-4 md:grid-cols-3">
                    <flux:radio value="light" class="min-w-0">
                        <div class="w-full space-y-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100 p-2" aria-hidden="true">
                                <div class="flex h-24 overflow-hidden rounded-lg border border-slate-200 bg-white">
                                    <div class="w-1/4 border-r border-slate-200 bg-slate-50 p-2">
                                        <div class="mb-3 h-2 w-8 rounded-full bg-emerald-500"></div>
                                        <div class="space-y-2">
                                            <div class="h-1.5 w-full rounded-full bg-slate-200"></div>
                                            <div class="h-1.5 w-3/4 rounded-full bg-slate-200"></div>
                                            <div class="h-1.5 w-full rounded-full bg-slate-200"></div>
                                        </div>
                                    </div>
                                    <div class="flex-1 p-2.5">
                                        <div class="mb-3 h-2 w-1/3 rounded-full bg-slate-300"></div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div class="h-9 rounded-md border border-slate-100 bg-slate-50"></div>
                                            <div class="h-9 rounded-md border border-slate-100 bg-slate-50"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
                                    <flux:icon.sun class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <flux:heading class="leading-5">{{ __('Light') }}</flux:heading>
                                    <flux:text size="sm" class="mt-1">{{ __('Bright and clear, all day.') }}</flux:text>
                                </div>
                                <flux:radio.indicator />
                            </div>
                        </div>
                    </flux:radio>

                    <flux:radio value="dark" class="min-w-0">
                        <div class="w-full space-y-4">
                            <div class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 p-2" aria-hidden="true">
                                <div class="flex h-24 overflow-hidden rounded-lg border border-slate-700 bg-slate-950">
                                    <div class="w-1/4 border-r border-slate-800 bg-slate-900 p-2">
                                        <div class="mb-3 h-2 w-8 rounded-full bg-emerald-400"></div>
                                        <div class="space-y-2">
                                            <div class="h-1.5 w-full rounded-full bg-slate-700"></div>
                                            <div class="h-1.5 w-3/4 rounded-full bg-slate-700"></div>
                                            <div class="h-1.5 w-full rounded-full bg-slate-700"></div>
                                        </div>
                                    </div>
                                    <div class="flex-1 p-2.5">
                                        <div class="mb-3 h-2 w-1/3 rounded-full bg-slate-600"></div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div class="h-9 rounded-md border border-slate-800 bg-slate-900"></div>
                                            <div class="h-9 rounded-md border border-slate-800 bg-slate-900"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-100 text-indigo-700">
                                    <flux:icon.moon class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <flux:heading class="leading-5">{{ __('Dark') }}</flux:heading>
                                    <flux:text size="sm" class="mt-1">{{ __('Easy on the eyes in low light.') }}</flux:text>
                                </div>
                                <flux:radio.indicator />
                            </div>
                        </div>
                    </flux:radio>

                    <flux:radio value="system" class="min-w-0">
                        <div class="w-full space-y-4">
                            <div class="overflow-hidden rounded-xl border border-slate-300 bg-slate-100 p-2" aria-hidden="true">
                                <div class="flex h-24 overflow-hidden rounded-lg border border-slate-400">
                                    <div class="w-1/2 border-r border-slate-300 bg-white p-2">
                                        <div class="mb-3 h-2 w-7 rounded-full bg-emerald-500"></div>
                                        <div class="space-y-2">
                                            <div class="h-1.5 w-full rounded-full bg-slate-200"></div>
                                            <div class="h-1.5 w-3/4 rounded-full bg-slate-200"></div>
                                        </div>
                                    </div>
                                    <div class="w-1/2 bg-slate-950 p-2">
                                        <div class="mb-3 h-2 w-7 rounded-full bg-emerald-400"></div>
                                        <div class="space-y-2">
                                            <div class="h-1.5 w-full rounded-full bg-slate-700"></div>
                                            <div class="h-1.5 w-3/4 rounded-full bg-slate-700"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                                    <flux:icon.computer-desktop class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <flux:heading class="leading-5">{{ __('System') }}</flux:heading>
                                    <flux:text size="sm" class="mt-1">{{ __('Match your device preference.') }}</flux:text>
                                </div>
                                <flux:radio.indicator />
                            </div>
                        </div>
                    </flux:radio>
                </flux:radio.group>
            </section>

            <div class="flex items-start gap-3 rounded-2xl border border-primary/15 bg-primary-soft/40 p-4 sm:p-5">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface text-primary">
                    <flux:icon.sparkles class="size-4" />
                </span>
                <div>
                    <p class="text-sm font-bold text-txt">{{ __('Your Greenland, your way') }}</p>
                    <p class="mt-1 text-sm leading-5 text-muted">{{ __('Theme changes take effect immediately. System mode follows your device’s current appearance setting.') }}</p>
                </div>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
