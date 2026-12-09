<x-filament-widgets::widget>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
        {{-- Card 1: Hero Card (Your Primary Teal Color #0f766e) --}}
        <a href="{{ url('/platform/tenants') }}"
           style="background: linear-gradient(135deg, #115e59 0%, #0f766e 100%); border-radius: 1rem; padding: 1.5rem; color: #ffffff; text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 12px rgba(15, 118, 110, 0.25);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 0.875rem; font-weight: 500; color: #ccfbf1;">Total Clinics</span>
                <span style="width: 2rem; height: 2rem; border-radius: 9999px; background: #ffffff; color: #115e59; display: flex; align-items: center; justify-content: center;">
                    <x-heroicon-m-arrow-up-right style="width: 1rem; height: 1rem;" />
                </span>
            </div>
            <div style="margin-top: 1rem; font-size: 2.25rem; font-weight: 800; line-height: 1;">{{ $totalClinics }}</div>
            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem; font-size: 0.75rem; color: #ccfbf1;">
                <span style="background: rgba(255,255,255,0.2); padding: 0.15rem 0.5rem; border-radius: 0.375rem; font-weight: 600;">{{ $activeClinics }} Active</span>
                <span>• {{ $trialClinics }} Trial</span>
            </div>
        </a>

        {{-- Card 2: Active Subscriptions --}}
        <a href="{{ url('/platform/tenants') }}"
           class="fi-wi-stats-overview-stat relative rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
           style="border-radius: 1rem; padding: 1.5rem; text-decoration: none; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Active Subscriptions</span>
                <span class="border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300"
                      style="width: 2rem; height: 2rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center;">
                    <x-heroicon-m-arrow-up-right style="width: 1rem; height: 1rem;" />
                </span>
            </div>
            <div class="text-gray-950 dark:text-white" style="margin-top: 1rem; font-size: 2.25rem; font-weight: 800; line-height: 1;">{{ $activeClinics }}</div>
            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; color: #14b8a6; font-weight: 500;">
                <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: #14b8a6; display: inline-block;"></span>
                <span>Converted & live clinics</span>
            </div>
        </a>

        {{-- Card 3: Clinic Staff & Admins --}}
        <div class="fi-wi-stats-overview-stat relative rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
             style="border-radius: 1rem; padding: 1.5rem; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Clinic Staff & Admins</span>
                <span class="border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300"
                      style="width: 2rem; height: 2rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center;">
                    <x-heroicon-m-users style="width: 1rem; height: 1rem;" />
                </span>
            </div>
            <div class="text-gray-950 dark:text-white" style="margin-top: 1rem; font-size: 2.25rem; font-weight: 800; line-height: 1;">{{ $activeUsers }}</div>
            <div class="text-gray-500 dark:text-gray-400" style="margin-top: 1rem; display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem;">
                <span class="bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-200" style="padding: 0.1rem 0.45rem; border-radius: 0.25rem; font-weight: 600;">{{ $activeBranches }}</span>
                <span>Active branches across platform</span>
            </div>
        </div>

        {{-- Card 4: Feature Bank --}}
        <a href="{{ url('/platform/features') }}"
           class="fi-wi-stats-overview-stat relative rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
           style="border-radius: 1rem; padding: 1.5rem; text-decoration: none; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Feature Bank</span>
                <span class="border border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300"
                      style="width: 2rem; height: 2rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center;">
                    <x-heroicon-m-arrow-up-right style="width: 1rem; height: 1rem;" />
                </span>
            </div>
            <div class="text-gray-950 dark:text-white" style="margin-top: 1rem; font-size: 2.25rem; font-weight: 800; line-height: 1;">
                {{ $activeFeatures }}<span class="text-gray-400" style="font-size: 1.25rem; font-weight: 600;">/{{ $totalFeatures }}</span>
            </div>
            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; color: #f59e0b; font-weight: 500;">
                <span>{{ $suspendedClinics }} suspended clinics</span>
            </div>
        </a>
    </div>
</x-filament-widgets::widget>
