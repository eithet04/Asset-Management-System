<x-layouts.app :title="$__env->yieldContent('breadcrumb', 'Dashboard')" section="Asset insights">
    <div class="ui-page">
        @yield('content')
    </div>
</x-layouts.app>
